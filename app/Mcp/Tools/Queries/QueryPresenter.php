<?php

namespace App\Mcp\Tools\Queries;

use App\Models\Query;
use App\Models\Timeline;

/**
 * Shapes Query (lead) records for MCP responses.
 */
class QueryPresenter
{
    /**
     * Timeline ids that close a query: "Admission" and "Rejected".
     */
    public const CLOSED_TIMELINE_IDS = [5, 6];

    /**
     * @return array<string, mixed>
     */
    public static function summary(Query $query): array
    {
        $latest = self::latestTimeline($query);

        return [
            'id' => $query->id,
            'name' => $query->name,
            'mobile' => $query->mobile,
            'email' => $query->email,
            'created_at' => $query->created_at?->toDateTimeString(),
            'courses' => $query->courses->pluck('title')->all(),
            'contact_type' => Query::contact_type[$query->contact_type] ?? null,
            'remarks' => $query->remarks,
            'latest_status' => $latest?->title,
            'latest_status_remarks' => $latest?->pivot->remarks,
            'next_follow_up_at' => $latest?->pivot->fw_date_time,
        ];
    }

    public static function latestTimeline(Query $query): ?Timeline
    {
        return $query->timelines->sortBy(fn (Timeline $timeline) => $timeline->pivot->id ?? $timeline->pivot->created_at)->last();
    }
}
