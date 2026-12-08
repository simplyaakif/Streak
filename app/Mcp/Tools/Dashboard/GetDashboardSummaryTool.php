<?php

namespace App\Mcp\Tools\Dashboard;

use App\Mcp\Tools\PortalTool;
use App\Models\Task;
use App\Support\Reports\DashboardSummary;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Key institute numbers for a day and its month: new queries, new admissions, fee collections (split into admission fees and later installments, and Ace vs individual batches), expenses, plus the caller\'s open tasks.')]
class GetDashboardSummaryTool extends PortalTool
{
    public function permission(): string
    {
        return 'dashboard_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate(['date' => ['nullable', 'date']]);

        $summary = new DashboardSummary($this->date($request, 'date', CarbonImmutable::today()));

        $tasks = Task::query()
            ->with('status:id,name')
            ->where('assigned_to_id', $this->user($request)->id)
            ->where('status_id', '!=', 2)
            ->get(['id', 'name', 'due_date', 'status_id']);

        return Response::json([
            'date' => $summary->day->toDateString(),
            'day' => $summary->forDay(),
            'month' => $summary->forMonth(),
            'my_open_tasks' => $tasks->map(fn (Task $task): array => [
                'id' => $task->id,
                'name' => $task->name,
                'due_date' => $task->due_date,
                'status' => $task->status?->name,
            ])->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'date' => $schema->string()->format('date')->description('Day to report on (YYYY-MM-DD). Defaults to today.'),
        ];
    }
}
