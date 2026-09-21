<?php

namespace App\Support\Reports;

use App\Models\Expense;
use App\Models\Recovery;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AgingReport
{
    public const BUCKETS = ['Current', '1-30 Days', '31-60 Days', '61-90 Days', '90+ Days'];

    public function __construct(
        public readonly CarbonInterface $asOf,
    ) {}

    /**
     * @return Collection<string, array{label: string, total: float, count: int}>
     */
    public function receivables(): Collection
    {
        return $this->bucket(
            Recovery::query()->where('is_paid', false)->get(['amount', 'due_date'])
        );
    }

    /**
     * @return Collection<string, array{label: string, total: float, count: int}>
     */
    public function payables(): Collection
    {
        return $this->bucket(
            Expense::query()->where('is_paid', false)->whereNotNull('due_date')->get(['amount', 'due_date'])
        );
    }

    public function totalReceivables(): float
    {
        return $this->receivables()->sum('total');
    }

    public function totalPayables(): float
    {
        return $this->payables()->sum('total');
    }

    /**
     * @param  Collection<int, \Illuminate\Database\Eloquent\Model>  $records
     * @return Collection<string, array{label: string, total: float, count: int}>
     */
    private function bucket(Collection $records): Collection
    {
        $buckets = [];

        foreach (self::BUCKETS as $label) {
            $buckets[$label] = ['label' => $label, 'total' => 0.0, 'count' => 0];
        }

        foreach ($records as $record) {
            $label = $this->bucketLabel($record->due_date);
            $buckets[$label]['total'] += (float) $record->amount;
            $buckets[$label]['count']++;
        }

        return collect($buckets);
    }

    private function bucketLabel(string $dueDate): string
    {
        $asOf = $this->asOf->copy()->startOfDay()->timestamp;
        $due = Carbon::parse($dueDate)->startOfDay()->timestamp;
        $daysOverdue = (int) floor(($asOf - $due) / 86400);

        return match (true) {
            $daysOverdue <= 0 => 'Current',
            $daysOverdue <= 30 => '1-30 Days',
            $daysOverdue <= 60 => '31-60 Days',
            $daysOverdue <= 90 => '61-90 Days',
            default => '90+ Days',
        };
    }
}
