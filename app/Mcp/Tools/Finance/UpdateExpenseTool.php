<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Expense;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Edit an expense or mark an unpaid bill as paid. Only the fields you pass are changed. A paid expense needs an account and payment date; the ledger is updated automatically. Confirm the change with the user before calling.')]
class UpdateExpenseTool extends PortalTool
{
    public function permission(): string
    {
        return 'expense_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'expense_id' => ['required', 'integer'],
            'type' => ['sometimes', 'in:'.implode(',', array_keys(Expense::types))],
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'is_paid' => ['sometimes', 'boolean'],
            'account_id' => ['sometimes', 'nullable', 'integer', 'exists:accounts,id'],
            'paid_on' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'paid_to' => ['sometimes', 'nullable', 'string', 'max:255'],
            'vendor_id' => ['sometimes', 'nullable', 'integer', 'exists:vendors,id'],
            'paid_by_employee_id' => ['sometimes', 'nullable', 'integer', 'exists:employees,id'],
        ]);

        $expense = Expense::query()->find($data['expense_id']);

        if (! $expense) {
            return Response::error('Expense not found.');
        }

        $changes = collect($data)
            ->except('expense_id')
            ->mapWithKeys(fn ($value, string $key): array => [$key === 'paid_by_employee_id' ? 'paid_by' : $key => $value])
            ->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $expense->fill($changes);

        if ($expense->is_paid && (! $expense->account_id || ! $expense->paid_on)) {
            return Response::error('A paid expense needs both account_id and paid_on.');
        }

        $expense->save();

        if ($expense->wasChanged('paid_on') && ! $expense->wasChanged($expense->ledgerWatchedAttributes())) {
            $expense->syncLedgerEntry();
        }

        return Response::json([
            'message' => 'Expense updated.',
            'expense' => [
                'id' => $expense->id,
                'type' => Expense::types[$expense->type] ?? null,
                'amount' => (float) $expense->amount,
                'is_paid' => (bool) $expense->is_paid,
                'paid_on' => $expense->paid_on,
                'due_date' => $expense->due_date,
                'paid_to' => $expense->paid_to,
                'account' => $expense->account?->title,
            ],
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'expense_id' => $schema->integer()->required()->description('From list-expenses.'),
            'type' => $schema->string()->enum(array_map('strval', array_keys(Expense::types)))->description(collect(Expense::types)->map(fn ($label, $key) => "{$key}={$label}")->implode(', ')),
            'amount' => $schema->number(),
            'is_paid' => $schema->boolean(),
            'account_id' => $schema->integer()->description('Paying account, from list-accounts.'),
            'paid_on' => $schema->string()->format('date'),
            'due_date' => $schema->string()->format('date'),
            'paid_to' => $schema->string(),
            'vendor_id' => $schema->integer(),
            'paid_by_employee_id' => $schema->integer(),
        ];
    }
}
