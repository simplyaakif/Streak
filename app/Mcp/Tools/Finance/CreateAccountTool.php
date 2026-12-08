<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Account;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a cash, bank or mobile-wallet account with its opening balance. The opening balance cannot be changed later. Confirm the details with the user before calling.')]
class CreateAccountTool extends PortalTool
{
    public function permission(): string
    {
        return 'finance_management_access';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:'.implode(',', array_keys(Account::TYPES))],
            'account_number' => ['required', 'string', 'max:255'],
            'opening_balance' => ['required', 'numeric'],
            'overseen_by_employee_id' => ['required', 'integer', 'exists:employees,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $account = Account::query()->create([
            'title' => $data['title'],
            'type' => $data['type'],
            'account_number' => $data['account_number'],
            'amount' => $data['opening_balance'],
            'oversee_by_id' => $data['overseen_by_employee_id'],
            'is_active' => $data['is_active'] ?? true,
        ]);

        return Response::json([
            'message' => 'Account created.',
            'account' => AccountPresenter::summary($account),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'type' => $schema->string()->enum(array_keys(Account::TYPES))->required(),
            'account_number' => $schema->string()->required()->description('Bank account / wallet number, or a label for cash.'),
            'opening_balance' => $schema->number()->required()->description('Balance before any activity is recorded here.'),
            'overseen_by_employee_id' => $schema->integer()->required()->description('Responsible employee, from list-employees.'),
            'is_active' => $schema->boolean()->description('Defaults to true.'),
        ];
    }
}
