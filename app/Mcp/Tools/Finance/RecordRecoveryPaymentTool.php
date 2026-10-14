<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Recovery;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Mark an unpaid fee installment (recovery) as paid into an account, with payment date and slip/transaction number. Posts to the ledger automatically. Confirm the student, amount and account with the user before calling.')]
class RecordRecoveryPaymentTool extends PortalTool
{
    public function permission(): string
    {
        return 'recovery_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'recovery_id' => ['required', 'integer'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'slip_number' => ['nullable', 'string', 'max:100'],
        ]);

        $recovery = Recovery::query()->find($data['recovery_id']);

        if (! $recovery) {
            return Response::error('Recovery not found.');
        }

        if ($recovery->is_paid) {
            return Response::error('This installment is already marked as paid.');
        }

        $recovery->update([
            'is_paid' => 1,
            'account_id' => $data['account_id'],
            'paid_on' => $data['paid_on'],
            'slip_number' => $data['slip_number'] ?? null,
        ]);

        return Response::json([
            'message' => 'Payment recorded.',
            'recovery' => RecoveryPresenter::summary($recovery->load(['student:id,name,father_name,mobile', 'batch:id,title', 'account:id,title'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'recovery_id' => $schema->integer()->required()->description('Installment id from list-recoveries or get-student.'),
            'account_id' => $schema->integer()->required()->description('Receiving account id from list-accounts.'),
            'paid_on' => $schema->string()->format('date')->required()->description('Payment date (YYYY-MM-DD).'),
            'slip_number' => $schema->string()->description('Bank slip or transaction id.'),
        ];
    }
}
