<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Batch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Edit a batch\'s title, course, class time, seat limit, session duration or description. Only the fields you pass are changed. Confirm the change with the user before calling.')]
class UpdateBatchTool extends PortalTool
{
    /**
     * Tool argument names mapped to batch columns.
     *
     * @var array<string, string>
     */
    private const COLUMNS = [
        'title' => 'title',
        'course_id' => 'course_id',
        'class_time' => 'time',
        'seat_limit' => 'limit',
        'session_duration' => 'session_duration',
        'description' => 'description',
        'is_individual' => 'is_sale_skip',
    ];

    public function permission(): string
    {
        return 'batch_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'max:255'],
            'course_id' => ['sometimes', 'integer', 'exists:courses,id'],
            'class_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'seat_limit' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'session_duration' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'is_individual' => ['sometimes', 'boolean'],
        ]);

        $batch = Batch::query()->find($data['batch_id']);

        if (! $batch) {
            return Response::error('Batch not found.');
        }

        $changes = collect($data)
            ->only(array_keys(self::COLUMNS))
            ->mapWithKeys(fn ($value, string $key): array => [self::COLUMNS[$key] => $value])
            ->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $batch->forceFill($changes)->save();

        return Response::json([
            'message' => 'Batch updated.',
            'batch' => AcademicsPresenter::batch($batch->load('course:id,title')),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'batch_id' => $schema->integer()->required()->description('From list-batches.'),
            'title' => $schema->string(),
            'course_id' => $schema->integer(),
            'class_time' => $schema->string()->description('24-hour time, e.g. "16:00".'),
            'seat_limit' => $schema->integer(),
            'session_duration' => $schema->string(),
            'description' => $schema->string(),
            'is_individual' => $schema->boolean(),
        ];
    }
}
