<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Income;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Record non-fee income (fine, evaluation, misc, etc.) received into an account. Posts to the ledger. Do not use for student fees; use record-recovery-payment for those. Confirm the amount and account with the user before calling.')]
class CreateIncomeTool extends PortalTool
{
    public function permission(): string
    {
        return 'income_create';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(Income::Types))],
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_on' => ['required', 'date'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'paid_by' => ['required', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $income = Income::query()->create([
            ...$data,
            'user_id' => $this->user($request)->id,
        ]);

        return Response::json([
            'message' => 'Income recorded.',
            'income' => [
                'id' => $income->id,
                'type' => Income::Types[$income->type] ?? null,
                'amount' => (float) $income->amount,
                'paid_on' => $income->paid_on,
                'account' => $income->account?->title,
            ],
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(array_map('strval', array_keys(Income::Types)))->required()->description(collect(Income::Types)->map(fn ($label, $key) => "{$key}={$label}")->implode(', ')),
            'amount' => $schema->number()->required(),
            'paid_on' => $schema->string()->format('date')->required(),
            'account_id' => $schema->integer()->required()->description('Receiving account id from list-accounts.'),
            'paid_by' => $schema->string()->required()->description('Who paid.'),
            'remarks' => $schema->string(),
        ];
    }
}
