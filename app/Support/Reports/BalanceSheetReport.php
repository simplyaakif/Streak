<?php

namespace App\Support\Reports;

use App\Models\Account;
use App\Models\Expense;
use App\Models\Recovery;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class BalanceSheetReport
{
    public function __construct(
        public readonly CarbonInterface $asOf,
    ) {}

    /**
     * @return Collection<int, array{account: Account, balance: float}>
     */
    public function accountBalances(): Collection
    {
        return Account::query()
            ->get()
            ->map(fn (Account $account): array => [
                'account' => $account,
                'balance' => $account->balanceAsOf($this->asOf),
            ]);
    }

    public function totalCash(): float
    {
        return $this->accountBalances()->sum('balance');
    }

    public function accountsReceivable(): float
    {
        return (float) Recovery::query()
            ->where('is_paid', false)
            ->where('due_date', '<=', $this->asOf)
            ->sum('amount');
    }

    public function accountsPayable(): float
    {
        return (float) Expense::query()
            ->where('is_paid', false)
            ->where(function ($query) {
                $query->whereNull('due_date')->orWhere('due_date', '<=', $this->asOf);
            })
            ->sum('amount');
    }

    public function totalAssets(): float
    {
        return $this->totalCash() + $this->accountsReceivable();
    }

    public function totalLiabilities(): float
    {
        return $this->accountsPayable();
    }

    public function netPosition(): float
    {
        return $this->totalAssets() - $this->totalLiabilities();
    }
}
