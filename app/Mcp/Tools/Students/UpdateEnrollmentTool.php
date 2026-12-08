<?php

namespace App\Mcp\Tools\Students;

use App\Mcp\Tools\Academics\AcademicsPresenter;
use App\Mcp\Tools\PortalTool;
use App\Models\BatchStudent;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Change an admission: its status (Active, Completed, Frozen, Cancelled) with a comment, its session dates, or move it to another batch. Only the fields you pass are changed. Confirm the change with the user before calling.')]
class UpdateEnrollmentTool extends PortalTool
{
    public function permission(): string
    {
        return 'student_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'admission_id' => ['required', 'integer'],
            'status' => ['sometimes', 'in:'.implode(',', BatchStudent::STATUS)],
            'status_comments' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'batch_id' => ['sometimes', 'integer', 'exists:batches,id'],
            'session_start_date' => ['sometimes', 'date'],
            'session_end_date' => ['sometimes', 'date'],
        ]);

        $enrollment = BatchStudent::query()->find($data['admission_id']);

        if (! $enrollment) {
            return Response::error('Admission not found.');
        }

        $changes = collect($data)
            ->except(['admission_id', 'status'])
            ->when(array_key_exists('status', $data), fn ($collection) => $collection->put('batch_status', array_search($data['status'], BatchStudent::STATUS, true)))
            ->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $enrollment->forceFill($changes);

        if (CarbonImmutable::parse($enrollment->session_end_date)->lt(CarbonImmutable::parse($enrollment->session_start_date))) {
            return Response::error('The session end date cannot be before the start date.');
        }

        $enrollment->save();

        return Response::json([
            'message' => 'Admission updated.',
            'admission' => AcademicsPresenter::enrollment($enrollment->load(['student:id,name,mobile', 'batch:id,title'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'admission_id' => $schema->integer()->required()->description('From get-student or list-enrollments.'),
            'status' => $schema->string()->enum(array_values(BatchStudent::STATUS)),
            'status_comments' => $schema->string()->description('Reason for the status change.'),
            'batch_id' => $schema->integer()->description('Move the admission to this batch.'),
            'session_start_date' => $schema->string()->format('date'),
            'session_end_date' => $schema->string()->format('date'),
        ];
    }
}
