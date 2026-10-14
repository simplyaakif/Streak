<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Batch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List batches (class groups) with their course, class time, seat limit and number of active students. Optionally filter by course or title.')]
class ListBatchesTool extends PortalTool
{
    public function permission(): string
    {
        return 'batch_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'course_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $batches = Batch::query()
            ->with('course:id,title')
            ->withCount(['activeStudents', 'students'])
            ->when($request->get('course_id'), fn ($builder, $courseId) => $builder->where('course_id', $courseId))
            ->when($request->get('search'), fn ($builder, $search) => $builder->where('title', 'like', "%{$search}%"))
            ->latest()
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json($batches->map(fn (Batch $batch): array => [
            'id' => $batch->id,
            'title' => $batch->title,
            'course' => $batch->course?->title,
            'class_time' => $batch->time,
            'seat_limit' => $batch->limit,
            'active_students' => $batch->active_students_count,
            'all_time_students' => $batch->students_count,
            'is_individual' => (bool) $batch->is_sale_skip,
            'created_at' => $batch->created_at?->toDateString(),
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'course_id' => $schema->integer()->description('Only batches of this course.'),
            'search' => $schema->string()->description('Part of the batch title.'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
