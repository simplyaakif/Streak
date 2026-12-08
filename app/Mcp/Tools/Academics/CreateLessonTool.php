<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Lesson;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Record a lesson (what was taught in a class) for a batch. The instructor defaults to you. Confirm the details with the user before calling.')]
class CreateLessonTool extends PortalTool
{
    public function permission(): string
    {
        return 'lesson_create';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'title' => ['required', 'string', 'max:255'],
            'short_description' => ['required', 'string', 'max:5000'],
            'long_description' => ['required', 'string', 'max:50000'],
            'date' => ['nullable', 'date'],
            'instructor_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $lesson = Lesson::query()->create([
            'batch_id' => $data['batch_id'],
            'title' => $data['title'],
            'short_description' => $data['short_description'],
            'long_description' => $data['long_description'],
            'date' => $data['date'] ?? today()->toDateString(),
            'user_id' => $data['instructor_user_id'] ?? $this->user($request)->id,
        ]);

        return Response::json([
            'message' => 'Lesson recorded.',
            'lesson' => AcademicsPresenter::lesson($lesson->load(['batch:id,title', 'user:id,name'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'batch_id' => $schema->integer()->required()->description('From list-batches.'),
            'title' => $schema->string()->required(),
            'short_description' => $schema->string()->required()->description('One or two line summary.'),
            'long_description' => $schema->string()->required()->description('Full lesson notes.'),
            'date' => $schema->string()->format('date')->description('Defaults to today.'),
            'instructor_user_id' => $schema->integer()->description('Instructor\'s user id. Defaults to you.'),
        ];
    }
}
