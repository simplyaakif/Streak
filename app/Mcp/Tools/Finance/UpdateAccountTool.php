<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Account;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Rename an account, change its number or overseeing employee, or activate/deactivate it. Only the fields you pass are changed; the opening balance cannot be edited.')]
class UpdateAccountTool extends PortalTool
{
    public function permission(): string
    {
        return 'finance_management_access';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'max:255'],
            'account_number' => ['sometimes', 'string', 'max:255'],
            'overseen_by_employee_id' => ['sometimes', 'integer', 'exists:employees,id'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $account = Account::query()->find($data['account_id']);

        if (! $account) {
            return Response::error('Account not found.');
        }

        $changes = collect($data)
            ->except('account_id')
            ->mapWithKeys(fn ($value, string $key): array => [$key === 'overseen_by_employee_id' ? 'oversee_by_id' : $key => $value])
            ->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $account->update($changes);

        return Response::json([
            'message' => 'Account updated.',
            'account' => AccountPresenter::summary($account),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->integer()->required()->description('From list-accounts.'),
            'title' => $schema->string(),
            'account_number' => $schema->string(),
            'overseen_by_employee_id' => $schema->integer(),
            'is_active' => $schema->boolean(),
        ];
    }
}
