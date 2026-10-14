<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Expense;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Record an expense. If is_paid is true it must have an account and payment date, and it is posted to the ledger. If false it is saved as an unpaid bill with a due date. Confirm the amount and account with the user before calling.')]
class CreateExpenseTool extends PortalTool
{
    public function permission(): string
    {
        return 'expense_create';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(Expense::types))],
            'amount' => ['required', 'numeric', 'gt:0'],
            'is_paid' => ['required', 'boolean'],
            'account_id' => ['required_if:is_paid,true', 'nullable', 'integer', 'exists:accounts,id'],
            'paid_on' => ['required_if:is_paid,true', 'nullable', 'date'],
            'due_date' => ['required_if:is_paid,false', 'nullable', 'date'],
            'paid_to' => ['nullable', 'string', 'max:255'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'paid_by_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
        ]);

        $expense = Expense::query()->create([
            'type' => $data['type'],
            'amount' => $data['amount'],
            'is_paid' => $data['is_paid'],
            'account_id' => $data['account_id'] ?? null,
            'paid_on' => $data['paid_on'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'paid_to' => $data['paid_to'] ?? null,
            'vendor_id' => $data['vendor_id'] ?? null,
            'paid_by' => $data['paid_by_employee_id'] ?? null,
        ]);

        return Response::json([
            'message' => 'Expense recorded.',
            'expense' => [
                'id' => $expense->id,
                'type' => Expense::types[$expense->type] ?? null,
                'amount' => (float) $expense->amount,
                'is_paid' => $expense->is_paid,
                'paid_on' => $expense->paid_on,
                'due_date' => $expense->due_date,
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
            'type' => $schema->string()->enum(array_map('strval', array_keys(Expense::types)))->required()->description(collect(Expense::types)->map(fn ($label, $key) => "{$key}={$label}")->implode(', ')),
            'amount' => $schema->number()->required(),
            'is_paid' => $schema->boolean()->required(),
            'account_id' => $schema->integer()->description('Paying account (required when paid), from list-accounts.'),
            'paid_on' => $schema->string()->format('date')->description('Required when paid.'),
            'due_date' => $schema->string()->format('date')->description('Required when unpaid.'),
            'paid_to' => $schema->string()->description('Who received the money.'),
            'vendor_id' => $schema->integer(),
            'paid_by_employee_id' => $schema->integer()->description('Employee who paid it.'),
        ];
    }
}
