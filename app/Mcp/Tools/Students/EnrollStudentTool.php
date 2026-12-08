<?php

namespace App\Mcp\Tools\Students;

use App\Mcp\Tools\Academics\AcademicsPresenter;
use App\Mcp\Tools\PortalTool;
use App\Models\BatchStudent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Enroll an existing student in a batch (creates an admission with status Active). Add fee installments afterwards with create-recovery. Confirm the student, batch and session dates with the user before calling.')]
class EnrollStudentTool extends PortalTool
{
    public function permission(): string
    {
        return 'student_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'session_start_date' => ['required', 'date'],
            'session_end_date' => ['required', 'date', 'after_or_equal:session_start_date'],
        ]);

        $alreadyActive = BatchStudent::query()
            ->where('student_id', $data['student_id'])
            ->where('batch_id', $data['batch_id'])
            ->where('batch_status', 1)
            ->exists();

        if ($alreadyActive) {
            return Response::error('This student already has an active admission in that batch.');
        }

        $enrollment = new BatchStudent;
        $enrollment->forceFill([
            ...$data,
            'batch_status' => 1,
        ])->save();

        return Response::json([
            'message' => 'Student enrolled.',
            'admission' => AcademicsPresenter::enrollment($enrollment->load(['student:id,name,mobile', 'batch:id,title'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'student_id' => $schema->integer()->required()->description('From search-students or create-student.'),
            'batch_id' => $schema->integer()->required()->description('From list-batches.'),
            'session_start_date' => $schema->string()->format('date')->required(),
            'session_end_date' => $schema->string()->format('date')->required(),
        ];
    }
}
