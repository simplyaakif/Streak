<?php

namespace App\Mcp\Tools\Queries;

use App\Mcp\Tools\PortalTool;
use App\Models\Timeline;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List the query timeline statuses (e.g. Entry as New Query, Follow Up, Call for Demo, Admission, Rejected) with their ids, for use with add-query-follow-up.')]
class ListQueryStatusesTool extends PortalTool
{
    public function permission(): string
    {
        return 'query_access';
    }

    public function handle(Request $request): Response
    {
        return Response::json(Timeline::query()->orderBy('title')->get(['id', 'title'])->map(fn (Timeline $timeline): array => [
            'id' => $timeline->id,
            'title' => $timeline->title,
            'closes_query' => in_array($timeline->id, QueryPresenter::CLOSED_TIMELINE_IDS, true),
        ])->all());
    }
}
