<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Lesson;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Edit a lesson. Only the fields you pass are changed. Confirm the change with the user before calling.')]
class UpdateLessonTool extends PortalTool
{
    public function permission(): string
    {
        return 'lesson_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'lesson_id' => ['required', 'integer'],
            'batch_id' => ['sometimes', 'integer', 'exists:batches,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'short_description' => ['sometimes', 'string', 'max:5000'],
            'long_description' => ['sometimes', 'string', 'max:50000'],
            'date' => ['sometimes', 'date'],
            'instructor_user_id' => ['sometimes', 'integer', 'exists:users,id'],
        ]);

        $lesson = Lesson::query()->find($data['lesson_id']);

        if (! $lesson) {
            return Response::error('Lesson not found.');
        }

        $changes = collect($data)
            ->except('lesson_id')
            ->mapWithKeys(fn ($value, string $key): array => [$key === 'instructor_user_id' ? 'user_id' : $key => $value])
            ->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $lesson->update($changes);

        return Response::json([
            'message' => 'Lesson updated.',
            'lesson' => AcademicsPresenter::lesson($lesson->load(['batch:id,title', 'user:id,name'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'lesson_id' => $schema->integer()->required()->description('From list-lessons.'),
            'batch_id' => $schema->integer(),
            'title' => $schema->string(),
            'short_description' => $schema->string(),
            'long_description' => $schema->string(),
            'date' => $schema->string()->format('date'),
            'instructor_user_id' => $schema->integer(),
        ];
    }
}
