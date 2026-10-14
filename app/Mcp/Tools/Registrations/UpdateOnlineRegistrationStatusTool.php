<?php

namespace App\Mcp\Tools\Registrations;

use App\Mcp\Tools\PortalTool;
use App\Models\OnlineRegistration;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Append a status update to an online registration (e.g. Contacted, Silent, Enrolled, Cancelled, Rejected) with an optional note. Earlier statuses are kept as history.')]
class UpdateOnlineRegistrationStatusTool extends PortalTool
{
    public function permission(): string
    {
        return 'online_registration_access';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'registration_id' => ['required', 'integer'],
            'status' => ['required', 'in:'.implode(',', array_keys(OnlineRegistration::STATUS))],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $registration = OnlineRegistration::query()->find($data['registration_id']);

        if (! $registration) {
            return Response::error('Registration not found.');
        }

        $history = empty($registration->status) ? [] : (isset($registration->status[0]) ? $registration->status : [$registration->status]);

        $registration->status = [...$history, [
            'status' => $data['status'],
            'date' => now()->toDateString(),
            'message' => $data['message'] ?? null,
            'updated_by' => $this->user($request)->id,
        ]];
        $registration->save();

        return Response::json([
            'message' => 'Status updated.',
            'registration' => RegistrationPresenter::summary($registration->load(['courses:id,title', 'campus:id,name'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'registration_id' => $schema->integer()->required(),
            'status' => $schema->string()->enum(array_keys(OnlineRegistration::STATUS))->required()->description(collect(OnlineRegistration::STATUS)->map(fn ($label, $key) => "{$key}: {$label}")->implode('; ')),
            'message' => $schema->string()->description('Note about this update.'),
        ];
    }
}
