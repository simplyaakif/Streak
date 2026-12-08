<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\BatchStudent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List admissions (student enrollments in batches), newest first. Filter by batch, student or status (Active, Completed, Frozen, Cancelled).')]
class ListEnrollmentsTool extends PortalTool
{
    public function permission(): string
    {
        return 'batch_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'batch_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:'.implode(',', BatchStudent::STATUS)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $enrollments = BatchStudent::query()
            ->with(['student:id,name,mobile', 'batch:id,title'])
            ->when($request->get('batch_id'), fn ($builder, $batchId) => $builder->where('batch_id', $batchId))
            ->when($request->get('student_id'), fn ($builder, $studentId) => $builder->where('student_id', $studentId))
            ->when($request->get('status'), fn ($builder, $status) => $builder->where('batch_status', array_search($status, BatchStudent::STATUS, true)))
            ->latest()
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json($enrollments->map(fn (BatchStudent $enrollment): array => AcademicsPresenter::enrollment($enrollment))->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'batch_id' => $schema->integer(),
            'student_id' => $schema->integer(),
            'status' => $schema->string()->enum(array_values(BatchStudent::STATUS)),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
