<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Income;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Edit an income record. Only the fields you pass are changed; the ledger is updated automatically. Confirm the change with the user before calling.')]
class UpdateIncomeTool extends PortalTool
{
    public function permission(): string
    {
        return 'income_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'income_id' => ['required', 'integer'],
            'type' => ['sometimes', 'in:'.implode(',', array_keys(Income::Types))],
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'paid_on' => ['sometimes', 'date', 'before_or_equal:today'],
            'paid_by' => ['sometimes', 'string', 'max:255'],
            'account_id' => ['sometimes', 'integer', 'exists:accounts,id'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $income = Income::query()->find($data['income_id']);

        if (! $income) {
            return Response::error('Income not found.');
        }

        $changes = collect($data)->except('income_id')->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $income->update($changes);

        if ($income->wasChanged('paid_on') && ! $income->wasChanged($income->ledgerWatchedAttributes())) {
            $income->syncLedgerEntry();
        }

        return Response::json([
            'message' => 'Income updated.',
            'income' => [
                'id' => $income->id,
                'type' => Income::Types[$income->type] ?? null,
                'amount' => (float) $income->amount,
                'paid_on' => $income->paid_on,
                'received_from' => $income->paid_by,
                'account' => $income->account?->title,
                'remarks' => $income->remarks,
            ],
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'income_id' => $schema->integer()->required()->description('From list-incomes.'),
            'type' => $schema->string()->enum(array_map('strval', array_keys(Income::Types)))->description(collect(Income::Types)->map(fn ($label, $key) => "{$key}={$label}")->implode(', ')),
            'amount' => $schema->number(),
            'paid_on' => $schema->string()->format('date'),
            'paid_by' => $schema->string()->description('Who the money was received from.'),
            'account_id' => $schema->integer()->description('Receiving account, from list-accounts.'),
            'remarks' => $schema->string(),
        ];
    }
}
