<?php

namespace App\Mcp\Tools\Queries;

use App\Mcp\Tools\PortalTool;
use App\Models\Query;
use App\Notifications\NewQueryNotification;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a new query (admission lead) with its interested course and an initial "Entry as New Query" timeline entry. Optionally schedule the first follow-up. The welcome SMS/email to the lead is only sent when send_welcome_message is true.')]
class CreateQueryTool extends PortalTool
{
    public function permission(): string
    {
        return 'query_create';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'mobile' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email:rfc'],
            'address' => ['nullable', 'string', 'max:500'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'contact_type' => ['nullable', 'integer', 'in:'.implode(',', array_keys(Query::contact_type))],
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'follow_up_at' => ['nullable', 'date'],
            'send_welcome_message' => ['nullable', 'boolean'],
        ]);

        $userId = $this->user($request)->id;

        $query = DB::transaction(function () use ($data, $userId): Query {
            $query = Query::query()->create([
                'name' => $data['name'],
                'mobile' => $data['mobile'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'contact_type' => $data['contact_type'] ?? null,
                'campus_id' => $data['campus_id'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'staff_user_id' => $userId,
            ]);

            $query->courses()->attach($data['course_id']);

            $query->timelines()->attach(1, [
                'remarks' => $data['remarks'] ?? 'Created via MCP',
                'fw_date_time' => $data['follow_up_at'] ?? null,
                'user_id' => $userId,
            ]);

            return $query;
        });

        if ($data['send_welcome_message'] ?? false) {
            $query->notify(new NewQueryNotification());
        }

        return Response::json([
            'message' => 'Query created.',
            'query' => QueryPresenter::summary($query->load(['courses:id,title', 'timelines'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required()->description('Lead\'s full name.'),
            'mobile' => $schema->string()->required()->description('Mobile number.'),
            'email' => $schema->string()->format('email'),
            'address' => $schema->string(),
            'course_id' => $schema->integer()->required()->description('Interested course id (see list-courses).'),
            'contact_type' => $schema->integer()->enum(array_keys(Query::contact_type))->description('How they contacted: '.collect(Query::contact_type)->map(fn ($label, $key) => "{$key}={$label}")->implode(', ')),
            'campus_id' => $schema->integer(),
            'remarks' => $schema->string(),
            'follow_up_at' => $schema->string()->format('date-time')->description('When to follow up next (YYYY-MM-DD HH:MM).'),
            'send_welcome_message' => $schema->boolean()->description('Send the standard new-query SMS/email to the lead. Defaults to false.'),
        ];
    }
}
