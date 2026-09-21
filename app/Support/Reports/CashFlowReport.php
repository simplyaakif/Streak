<?php

namespace App\Support\Reports;

use App\Models\Account;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class CashFlowReport
{
    public function __construct(
        public readonly CarbonInterface $from,
        public readonly CarbonInterface $to,
    ) {}

    /**
     * @return Collection<int, array{account: Account, opening: float, in: float, out: float, closing: float}>
     */
    public function rows(): Collection
    {
        return Account::query()->get()->map(function (Account $account): array {
            $opening = $account->balanceAsOf($this->from->copy()->subDay());

            $movements = $account->journalLines()
                ->whereHas('journalEntry', fn ($query) => $query->whereBetween('entry_date', [$this->from, $this->to]))
                ->get();

            $in = (float) $movements->where('amount', '>', 0)->sum('amount');
            $out = (float) $movements->where('amount', '<', 0)->sum('amount');

            return [
                'account' => $account,
                'opening' => $opening,
                'in' => $in,
                'out' => $out,
                'closing' => $opening + $in + $out,
            ];
        });
    }

    public function totalOpening(): float
    {
        return $this->rows()->sum('opening');
    }

    public function totalIn(): float
    {
        return $this->rows()->sum('in');
    }

    public function totalOut(): float
    {
        return $this->rows()->sum('out');
    }

    public function totalClosing(): float
    {
        return $this->rows()->sum('closing');
    }
}
