<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Account;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List cash, bank and mobile-wallet accounts with their current ledger balance. Use the ids when recording payments, expenses or income.')]
class ListAccountsTool extends PortalTool
{
    public function permission(): string
    {
        return 'finance_access';
    }

    public function handle(Request $request): Response
    {
        $accounts = Account::query()->orderBy('title')->get();

        return Response::json([
            'total_balance' => (float) $accounts->sum(fn (Account $account): float => $account->current_balance),
            'accounts' => $accounts->map(fn (Account $account): array => [
                'id' => $account->id,
                'title' => $account->title,
                'type' => $account->type_human,
                'account_number' => $account->account_number,
                'is_active' => (bool) $account->is_active,
                'current_balance' => $account->current_balance,
            ])->all(),
        ]);
    }
}
