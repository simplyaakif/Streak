<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Batch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a batch (class group) for a course. Confirm the details with the user before calling.')]
class CreateBatchTool extends PortalTool
{
    public function permission(): string
    {
        return 'batch_create';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'class_time' => ['nullable', 'date_format:H:i'],
            'seat_limit' => ['nullable', 'integer', 'min:1'],
            'session_duration' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_individual' => ['nullable', 'boolean'],
        ]);

        $batch = Batch::query()->forceCreate([
            'title' => $data['title'],
            'course_id' => $data['course_id'],
            'time' => $data['class_time'] ?? null,
            'limit' => $data['seat_limit'] ?? null,
            'session_duration' => $data['session_duration'] ?? null,
            'description' => $data['description'] ?? null,
            'is_sale_skip' => $data['is_individual'] ?? false,
        ]);

        return Response::json([
            'message' => 'Batch created.',
            'batch' => AcademicsPresenter::batch($batch->load('course:id,title')),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'course_id' => $schema->integer()->required()->description('From list-courses.'),
            'class_time' => $schema->string()->description('24-hour time, e.g. "16:00".'),
            'seat_limit' => $schema->integer(),
            'session_duration' => $schema->string()->description('e.g. "2 Hours".'),
            'description' => $schema->string(),
            'is_individual' => $schema->boolean()->description('One-to-one batch (excluded from sales counts).'),
        ];
    }
}
