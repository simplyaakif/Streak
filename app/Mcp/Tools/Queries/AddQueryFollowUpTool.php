<?php

namespace App\Mcp\Tools\Queries;

use App\Mcp\Tools\PortalTool;
use App\Models\Query;
use App\Models\Timeline;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Add a timeline entry to a query: record what happened (status + remarks) and optionally schedule the next follow-up. Use status "Admission" (id 5) or "Rejected" (id 6) to close the query. Get status ids from list-query-statuses.')]
class AddQueryFollowUpTool extends PortalTool
{
    public function permission(): string
    {
        return 'query_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'query_id' => ['required', 'integer'],
            'timeline_id' => ['required', 'integer', 'exists:timelines,id'],
            'remarks' => ['required', 'string', 'max:2000'],
            'follow_up_at' => ['nullable', 'date'],
        ]);

        $query = Query::query()->find($data['query_id']);

        if (! $query) {
            return Response::error('Query not found.');
        }

        $query->timelines()->attach($data['timeline_id'], [
            'remarks' => $data['remarks'],
            'fw_date_time' => $data['follow_up_at'] ?? null,
            'user_id' => $this->user($request)->id,
        ]);

        return Response::json([
            'message' => 'Follow-up recorded as "'.Timeline::query()->find($data['timeline_id'])->title.'".',
            'query' => QueryPresenter::summary($query->load(['courses:id,title', 'timelines'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query_id' => $schema->integer()->required(),
            'timeline_id' => $schema->integer()->required()->description('Status id from list-query-statuses.'),
            'remarks' => $schema->string()->required()->description('What happened in this contact.'),
            'follow_up_at' => $schema->string()->format('date-time')->description('Next follow-up date/time (YYYY-MM-DD HH:MM). Leave empty when closing.'),
        ];
    }
}
