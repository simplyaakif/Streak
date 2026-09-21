<?php

namespace App\Support\Reports;

use App\Models\Expense;
use App\Models\Income;
use App\Models\Recovery;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ProfitAndLossReport
{
    public function __construct(
        public readonly CarbonInterface $from,
        public readonly CarbonInterface $to,
    ) {}

    /**
     * @return Collection<int, array{label: string, total: float}>
     */
    public function incomeByType(): Collection
    {
        $rows = Income::query()
            ->whereBetween('paid_on', [$this->from, $this->to])
            ->selectRaw('type, sum(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($total): float => (float) $total);

        $lines = $rows->map(fn (float $total, $type): array => [
            'label' => Income::Types[$type] ?? ($type === null || $type === '' ? 'Uncategorized' : "Type {$type}"),
            'total' => $total,
        ])->values();

        $feeIncome = $this->feeIncomeTotal();

        if ($feeIncome > 0) {
            $lines->push(['label' => 'Fee Recovery', 'total' => $feeIncome]);
        }

        return $lines;
    }

    public function feeIncomeTotal(): float
    {
        return (float) Recovery::query()
            ->where('is_paid', true)
            ->whereBetween('paid_on', [$this->from, $this->to])
            ->sum('amount');
    }

    /**
     * @return Collection<int, array{label: string, total: float}>
     */
    public function expenseByType(): Collection
    {
        return Expense::query()
            ->where('is_paid', true)
            ->whereBetween('paid_on', [$this->from, $this->to])
            ->selectRaw('type, sum(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($total): float => (float) $total)
            ->map(fn (float $total, $type): array => [
                'label' => Expense::types[$type] ?? ($type === null || $type === '' ? 'Uncategorized' : "Type {$type}"),
                'total' => $total,
            ])
            ->values();
    }

    public function totalIncome(): float
    {
        return $this->incomeByType()->sum('total');
    }

    public function totalExpense(): float
    {
        return $this->expenseByType()->sum('total');
    }

    public function netProfit(): float
    {
        return $this->totalIncome() - $this->totalExpense();
    }
}
