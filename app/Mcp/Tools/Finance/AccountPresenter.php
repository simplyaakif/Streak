<?php

namespace App\Mcp\Tools\Finance;

use App\Models\Account;

/**
 * Shapes Account records for MCP responses.
 */
class AccountPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Account $account): array
    {
        return [
            'id' => $account->id,
            'title' => $account->title,
            'type' => $account->type_human,
            'account_number' => $account->account_number,
            'is_active' => (bool) $account->is_active,
            'opening_balance' => (float) $account->amount,
            'current_balance' => $account->current_balance,
        ];
    }
}
