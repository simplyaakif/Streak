<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\BatchStudent;
use App\Models\Recovery;
use App\Support\Admissions\CourseFeePolicy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Add an unpaid fee installment (recovery) to a student admission. Use record-recovery-payment afterwards to mark it paid. Courses that do not allow installments accept only one installment per admission, and courses that do not allow a discount require the installments to add up to the course fee. Confirm the amount and due date with the user before calling.')]
class CreateRecoveryTool extends PortalTool
{
    public function permission(): string
    {
        return 'recovery_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'admission_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
            'due_date' => ['required', 'date'],
            'installment_number' => ['nullable', 'integer', 'min:1'],
        ]);

        $admission = BatchStudent::query()->with('batch:id,course_id', 'batch.course')->find($data['admission_id']);

        if (! $admission) {
            return Response::error('Admission not found. Use get-student or list-enrollments to find the admission id.');
        }

        $existingRecoveries = Recovery::query()->withoutGlobalScopes()->where('batch_student_id', $admission->id);
        $existingCount = (clone $existingRecoveries)->count();
        $course = $admission->batch?->course;

        if ($course) {
            $violations = CourseFeePolicy::violations(
                $course,
                [$data['amount']],
                CourseFeePolicy::coursePrice($course) - (float) (clone $existingRecoveries)->sum('amount'),
                $existingCount,
            );

            if ($violations !== []) {
                return Response::error(implode(' ', $violations));
            }
        }

        $installmentNumber = $data['installment_number'] ?? $existingCount + 1;

        $recovery = Recovery::query()->create([
            'batch_student_id' => $admission->id,
            'batch_id' => $admission->batch_id,
            'student_id' => $admission->student_id,
            'course_id' => $admission->batch?->course_id,
            'amount' => $data['amount'],
            'due_date' => $data['due_date'],
            'is_paid' => 0,
            'meta' => ['installment_number' => $installmentNumber],
        ]);

        return Response::json([
            'message' => 'Installment added.',
            'recovery' => RecoveryPresenter::summary($recovery->load(['student:id,name,father_name,mobile', 'batch:id,title'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'admission_id' => $schema->integer()->required()->description('Admission (enrollment) id from get-student or list-enrollments.'),
            'amount' => $schema->integer()->required()->description('Amount in Rs.'),
            'due_date' => $schema->string()->format('date')->required(),
            'installment_number' => $schema->integer()->description('1 = admission fee. Defaults to the next number for this admission.'),
        ];
    }
}
