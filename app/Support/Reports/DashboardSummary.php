<?php

namespace App\Support\Reports;

use App\Models\Expense;
use App\Models\Query;
use App\Models\Recovery;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Key institute numbers for a day and its month, shared by the MCP dashboard tool and the Streak dashboard.
 *
 * Recoveries use the model's default scope, so special-batch fees are left out, matching the admin dashboard.
 */
class DashboardSummary
{
    public function __construct(public readonly CarbonImmutable $day) {}

    public static function today(): self
    {
        return new self(CarbonImmutable::today());
    }

    /**
     * @return array{new_queries: int, new_admissions: int, collections: array{total: float, admission_fees: float, installments: float, ace_batches: float, individual_batches: float}, expenses: float}
     */
    public function forDay(): array
    {
        return [
            'new_queries' => Query::query()->whereDate('created_at', $this->day)->count(),
            'new_admissions' => Student::query()->whereDate('created_at', $this->day)->count(),
            'collections' => self::collectionBreakdown(
                Recovery::query()->with('batch:id,is_sale_skip')->where('is_paid', 1)->whereDate('paid_on', $this->day)->get()
            ),
            'expenses' => (float) Expense::query()->whereDate('created_at', $this->day)->sum('amount'),
        ];
    }

    /**
     * @return array{from: string, to: string, new_queries: int, new_admissions: int, collections: array{total: float, admission_fees: float, installments: float, ace_batches: float, individual_batches: float}, expenses: float}
     */
    public function forMonth(): array
    {
        $start = $this->day->startOfMonth();
        $end = $this->day->endOfMonth();

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'new_queries' => Query::query()->whereBetween('created_at', [$start, $end])->count(),
            'new_admissions' => Student::query()->whereBetween('created_at', [$start, $end])->count(),
            'collections' => self::collectionBreakdown(
                Recovery::query()->with('batch:id,is_sale_skip')->where('is_paid', 1)->whereBetween('paid_on', [$start->toDateString(), $end->toDateString()])->get()
            ),
            'expenses' => (float) Expense::query()->whereBetween('created_at', [$start, $end])->sum('amount'),
        ];
    }

    /**
     * Unpaid fee amounts, bucketed by due date relative to the day.
     *
     * @return array{overdue: float, due_today: float, due_this_month: float, upcoming: float}
     */
    public function recoveryDues(): array
    {
        $unpaid = fn () => Recovery::query()->where('is_paid', 0);
        $today = $this->day->toDateString();

        return [
            'overdue' => (float) $unpaid()->whereDate('due_date', '<', $today)->sum('amount'),
            'due_today' => (float) $unpaid()->whereDate('due_date', $today)->sum('amount'),
            'due_this_month' => (float) $unpaid()->whereBetween('due_date', [$today, $this->day->endOfMonth()->toDateString()])->sum('amount'),
            'upcoming' => (float) $unpaid()->whereDate('due_date', '>', $this->day->endOfMonth()->toDateString())->sum('amount'),
        ];
    }

    /**
     * Daily totals for the days of the month up to the day.
     *
     * @return array{labels: array<int, string>, collections: array<int, float>, admissions: array<int, int>, queries: array<int, int>}
     */
    public function dailyTrend(): array
    {
        $start = $this->day->startOfMonth();
        $days = collect(range(0, $start->diffInDays($this->day)))->map(fn (int $offset): string => $start->addDays($offset)->toDateString());

        $collections = Recovery::query()->where('is_paid', 1)->whereBetween('paid_on', [$start->toDateString(), $this->day->toDateString()])->get(['paid_on', 'amount'])
            ->groupBy(fn (Recovery $recovery): string => CarbonImmutable::parse($recovery->paid_on)->toDateString())
            ->map(fn (Collection $recoveries): float => (float) $recoveries->sum('amount'));
        $admissions = $this->countByDay(Student::query()->whereBetween('created_at', [$start, $this->day->endOfDay()])->pluck('created_at'));
        $queries = $this->countByDay(Query::query()->whereBetween('created_at', [$start, $this->day->endOfDay()])->pluck('created_at'));

        return [
            'labels' => $days->map(fn (string $date): string => CarbonImmutable::parse($date)->format('d M'))->all(),
            'collections' => $days->map(fn (string $date): float => $collections[$date] ?? 0.0)->all(),
            'admissions' => $days->map(fn (string $date): int => $admissions[$date] ?? 0)->all(),
            'queries' => $days->map(fn (string $date): int => $queries[$date] ?? 0)->all(),
        ];
    }

    /**
     * @param  Collection<int, Recovery>  $recoveries
     * @return array{total: float, admission_fees: float, installments: float, ace_batches: float, individual_batches: float}
     */
    public static function collectionBreakdown(Collection $recoveries): array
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
     * @param  Collection<int, mixed>  $timestamps
     * @return Collection<string, int>
     */
    private function countByDay(Collection $timestamps): Collection
    {
        return $timestamps->countBy(fn ($timestamp): string => CarbonImmutable::parse($timestamp)->toDateString());
    }
}
