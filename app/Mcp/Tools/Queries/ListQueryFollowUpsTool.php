<?php

namespace App\Mcp\Tools\Queries;

use App\Mcp\Tools\PortalTool;
use App\Models\Query;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List open queries (leads from the last 3 months that are not yet admitted or rejected) that need a follow-up, sorted by follow-up date. Filter by bucket: overdue, today, tomorrow, upcoming or all. Same logic as the admin "Follow Ups" screen.')]
class ListQueryFollowUpsTool extends PortalTool
{
    private const BUCKETS = ['all', 'overdue', 'today', 'tomorrow', 'upcoming'];

    public function permission(): string
    {
        return 'query_follow';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'bucket' => ['nullable', 'in:'.implode(',', self::BUCKETS)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $bucket = $request->get('bucket') ?? 'all';
        $today = CarbonImmutable::today();

        $followUps = Query::query()
            ->with(['courses:id,title', 'timelines'])
            ->where('created_at', '>=', now()->subMonths(3))
            ->get()
            ->map(function (Query $query): ?array {
                $latest = QueryPresenter::latestTimeline($query);

                if ($latest === null || in_array($latest->id, QueryPresenter::CLOSED_TIMELINE_IDS, true) || ! $latest->pivot->fw_date_time) {
                    return null;
                }

                return ['date' => CarbonImmutable::parse($latest->pivot->fw_date_time), 'query' => $query];
            })
            ->filter()
            ->sortBy('date')
            ->values();

        $bucketOf = fn (CarbonImmutable $date): string => match (true) {
            $date->lt($today) => 'overdue',
            $date->isSameDay($today) => 'today',
            $date->isSameDay($today->addDay()) => 'tomorrow',
            default => 'upcoming',
        };

        $counts = collect(self::BUCKETS)->except(0)->mapWithKeys(fn (string $name): array => [
            $name => $followUps->filter(fn (array $item): bool => $bucketOf($item['date']) === $name)->count(),
        ]);

        $selected = $followUps
            ->when($bucket !== 'all', fn ($items) => $items->filter(fn (array $item): bool => $bucketOf($item['date']) === $bucket))
            ->take($this->limit($request, 50, 200));

        return Response::json([
            'counts' => $counts->all(),
            'bucket' => $bucket,
            'follow_ups' => $selected->map(fn (array $item): array => [
                'bucket' => $bucketOf($item['date']),
                ...QueryPresenter::summary($item['query']),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'bucket' => $schema->string()->enum(self::BUCKETS)->description('Which follow-ups to return. Defaults to all.'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
