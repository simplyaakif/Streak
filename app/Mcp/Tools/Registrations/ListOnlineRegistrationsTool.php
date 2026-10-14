<?php

namespace App\Mcp\Tools\Registrations;

use App\Mcp\Tools\PortalTool;
use App\Models\OnlineRegistration;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List submissions from the public online registration form with contact details, courses, campus, mode of learning and their latest handling status. Filter by status, course, campus or date. Newest first.')]
class ListOnlineRegistrationsTool extends PortalTool
{
    public function permission(): string
    {
        return 'online_registration_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_keys(OnlineRegistration::STATUS))],
            'search' => ['nullable', 'string', 'max:100'],
            'course_id' => ['nullable', 'integer'],
            'campus_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $from = $this->date($request, 'from');
        $to = $this->date($request, 'to');
        $search = $request->get('search');

        $registrations = OnlineRegistration::query()
            ->with(['courses:id,title', 'campus:id,name'])
            ->when($search, fn ($builder) => $builder->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('pakistan_mobile', 'like', "%{$search}%")
                ->orWhere('whatsapp_mobile', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($request->get('course_id'), fn ($builder, $courseId) => $builder->whereHas('courses', fn ($courses) => $courses->where('courses.id', $courseId)))
            ->when($request->get('campus_id'), fn ($builder, $campusId) => $builder->where('campus_id', $campusId))
            ->when($from, fn ($builder) => $builder->where('created_at', '>=', $from->startOfDay()))
            ->when($to, fn ($builder) => $builder->where('created_at', '<=', $to->endOfDay()))
            ->latest()
            ->get()
            ->when($request->get('status'), fn ($items, $status) => $items->filter(
                fn (OnlineRegistration $registration): bool => ($registration->latestStatus()['status'] ?? 'Pending') === $status
            ))
            ->take($this->limit($request, 50, 200));

        return Response::json($registrations->map(fn (OnlineRegistration $registration): array => RegistrationPresenter::summary($registration))->values()->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(array_keys(OnlineRegistration::STATUS))->description('Latest status. Registrations never updated count as Pending.'),
            'search' => $schema->string()->description('Part of name, mobile, WhatsApp or email.'),
            'course_id' => $schema->integer(),
            'campus_id' => $schema->integer(),
            'from' => $schema->string()->format('date'),
            'to' => $schema->string()->format('date'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
