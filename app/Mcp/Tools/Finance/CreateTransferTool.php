<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Account;
use App\Models\Transfer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Move money from one active account to another (e.g. cash deposited into the bank). Posts to the ledger. Confirm both accounts and the amount with the user before calling.')]
class CreateTransferTool extends PortalTool
{
    public function permission(): string
    {
        return 'finance_management_access';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'from_account_id' => ['required', 'integer', 'different:to_account_id'],
            'to_account_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transferred_on' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $activeAccountIds = Account::query()
            ->where('is_active', true)
            ->whereKey([$data['from_account_id'], $data['to_account_id']])
            ->pluck('id');

        if ($activeAccountIds->count() !== 2) {
            return Response::error('Both accounts must exist and be active. Use list-accounts to find their ids.');
        }

        $transfer = Transfer::query()->create([
            'from_account_id' => $data['from_account_id'],
            'to_account_id' => $data['to_account_id'],
            'amount' => $data['amount'],
            'transferred_on' => $data['transferred_on'] ?? today(),
            'note' => $data['note'] ?? null,
            'created_by' => $this->user($request)->id,
        ])->load(['fromAccount', 'toAccount']);

        return Response::json([
            'message' => 'Transfer recorded.',
            'transfer' => [
                'id' => $transfer->id,
                'transferred_on' => $transfer->transferred_on->toDateString(),
                'amount' => (float) $transfer->amount,
                'from_account' => $transfer->fromAccount->title,
                'from_account_balance' => $transfer->fromAccount->current_balance,
                'to_account' => $transfer->toAccount->title,
                'to_account_balance' => $transfer->toAccount->current_balance,
            ],
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'from_account_id' => $schema->integer()->required()->description('Account the money leaves, from list-accounts.'),
            'to_account_id' => $schema->integer()->required()->description('Account the money goes into.'),
            'amount' => $schema->number()->required(),
            'transferred_on' => $schema->string()->format('date')->description('Defaults to today.'),
            'note' => $schema->string(),
        ];
    }
}
