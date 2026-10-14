<?php

namespace App\Mcp\Tools\Queries;

use App\Mcp\Tools\PortalTool;
use App\Models\Query;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get one query (admission lead) with full contact details, interested courses and its complete follow-up timeline history.')]
class GetQueryTool extends PortalTool
{
    public function permission(): string
    {
        return 'query_show';
    }

    public function handle(Request $request): Response
    {
        $request->validate(['query_id' => ['required', 'integer']]);

        $query = Query::query()->with(['courses:id,title', 'timelines'])->find($request->get('query_id'));

        if (! $query) {
            return Response::error('Query not found.');
        }

        $userNames = User::query()
            ->whereIn('id', $query->timelines->pluck('pivot.user_id')->push($query->staff_user_id)->filter()->unique())
            ->pluck('name', 'id');

        return Response::json([
            ...QueryPresenter::summary($query),
            'address' => $query->address,
            'telephone' => $query->telephone,
            'preferred_timings' => $query->p_timings,
            'reference' => $query->reference,
            'campus_id' => $query->campus_id,
            'entered_by' => $userNames[$query->staff_user_id] ?? null,
            'is_closed' => in_array(QueryPresenter::latestTimeline($query)?->id, QueryPresenter::CLOSED_TIMELINE_IDS, true),
            'timeline' => $query->timelines
                ->sortBy(fn (Timeline $timeline) => $timeline->pivot->id ?? $timeline->pivot->created_at)
                ->values()
                ->map(fn (Timeline $timeline): array => [
                    'status' => $timeline->title,
                    'remarks' => $timeline->pivot->remarks,
                    'follow_up_at' => $timeline->pivot->fw_date_time,
                    'recorded_at' => (string) $timeline->pivot->created_at,
                    'recorded_by' => $userNames[$timeline->pivot->user_id] ?? null,
                ])->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query_id' => $schema->integer()->required()->description('The query id.'),
        ];
    }
}
