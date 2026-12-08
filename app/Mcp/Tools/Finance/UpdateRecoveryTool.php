<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Recovery;
use App\Support\Admissions\CourseFeePolicy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Change a fee installment\'s amount, due date, slip number or installment number. To record a payment use record-recovery-payment instead. Changing the amount of a paid installment updates the ledger. The amount cannot be changed when the course does not allow a discount. Confirm the change with the user before calling.')]
class UpdateRecoveryTool extends PortalTool
{
    public function permission(): string
    {
        return 'recovery_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'recovery_id' => ['required', 'integer'],
            'amount' => ['sometimes', 'integer', 'min:1'],
            'due_date' => ['sometimes', 'date'],
            'slip_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'installment_number' => ['sometimes', 'integer', 'min:1'],
        ]);

        $recovery = Recovery::query()->find($data['recovery_id']);

        if (! $recovery) {
            return Response::error('Recovery not found.');
        }

        $course = $recovery->course;

        if ($course && array_key_exists('amount', $data)) {
            $violations = CourseFeePolicy::violations($course, [$data['amount']], (float) $recovery->amount);

            if ($violations !== []) {
                return Response::error(implode(' ', $violations));
            }
        }

        $changes = collect($data)->except(['recovery_id', 'installment_number'])->all();

        if (array_key_exists('installment_number', $data)) {
            $changes['meta'] = [...($recovery->meta ?? []), 'installment_number' => $data['installment_number']];
        }

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $recovery->update($changes);

        return Response::json([
            'message' => 'Installment updated.',
            'recovery' => RecoveryPresenter::summary($recovery->load(['student:id,name,father_name,mobile', 'batch:id,title', 'account:id,title'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'recovery_id' => $schema->integer()->required()->description('From list-recoveries or get-student.'),
            'amount' => $schema->integer()->description('Amount in Rs.'),
            'due_date' => $schema->string()->format('date'),
            'slip_number' => $schema->string(),
            'installment_number' => $schema->integer()->description('1 = admission fee.'),
        ];
    }
}
