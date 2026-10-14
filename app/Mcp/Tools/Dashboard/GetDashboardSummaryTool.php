<?php

namespace App\Mcp\Tools\Dashboard;

use App\Mcp\Tools\PortalTool;
use App\Models\Expense;
use App\Models\Query;
use App\Models\Recovery;
use App\Models\Student;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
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

        $day = $this->date($request, 'date', CarbonImmutable::today());
        $monthStart = $day->startOfMonth();
        $monthEnd = $day->endOfMonth();

        $dailyCollections = Recovery::query()->with('batch:id,is_sale_skip')->where('is_paid', 1)->whereDate('paid_on', $day)->get();
        $monthlyCollections = Recovery::query()->with('batch:id,is_sale_skip')->where('is_paid', 1)->whereBetween('paid_on', [$monthStart->toDateString(), $monthEnd->toDateString()])->get();

        $tasks = Task::query()
            ->with('status:id,name')
            ->where('assigned_to_id', $this->user($request)->id)
            ->where('status_id', '!=', 2)
            ->get(['id', 'name', 'due_date', 'status_id']);

        return Response::json([
            'date' => $day->toDateString(),
            'day' => [
                'new_queries' => Query::query()->whereDate('created_at', $day)->count(),
                'new_admissions' => Student::query()->whereDate('created_at', $day)->count(),
                'collections' => $this->collectionBreakdown($dailyCollections),
                'expenses' => (float) Expense::query()->whereDate('created_at', $day)->sum('amount'),
            ],
            'month' => [
                'from' => $monthStart->toDateString(),
                'to' => $monthEnd->toDateString(),
                'new_queries' => Query::query()->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
                'new_admissions' => Student::query()->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
                'collections' => $this->collectionBreakdown($monthlyCollections),
                'expenses' => (float) Expense::query()->whereBetween('created_at', [$monthStart, $monthEnd])->sum('amount'),
            ],
            'my_open_tasks' => $tasks->map(fn (Task $task): array => [
                'id' => $task->id,
                'name' => $task->name,
                'due_date' => $task->due_date,
                'status' => $task->status?->name,
            ])->all(),
        ]);
    }

    /**
     * @param  Collection<int, Recovery>  $recoveries
     * @return array{total: float, admission_fees: float, installments: float, ace_batches: float, individual_batches: float}
     */
    private function collectionBreakdown(Collection $recoveries): array
    {
        $isAdmission = fn (Recovery $recovery): bool => ($recovery->meta['installment_number'] ?? null) == 1;
        $isIndividual = fn (Recovery $recovery): bool => (bool) $recovery->batch?->is_sale_skip;

        return [
            'total' => (float) $recoveries->sum('amount'),
            'admission_fees' => (float) $recoveries->filter($isAdmission)->sum('amount'),
            'installments' => (float) $recoveries->reject($isAdmission)->sum('amount'),
            'ace_batches' => (float) $recoveries->reject($isIndividual)->sum('amount'),
            'individual_batches' => (float) $recoveries->filter($isIndividual)->sum('amount'),
        ];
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
