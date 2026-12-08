<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Course;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Edit a course\'s title, fee, duration or description. Only the fields you pass are changed. Confirm the change with the user before calling.')]
class UpdateCourseTool extends PortalTool
{
    public function permission(): string
    {
        return 'course_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'duration' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'allow_installments' => ['sometimes', 'boolean'],
            'allow_discount' => ['sometimes', 'boolean'],
        ]);

        $course = Course::query()->find($data['course_id']);

        if (! $course) {
            return Response::error('Course not found.');
        }

        $changes = collect($data)->except('course_id')->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $course->forceFill($changes)->save();

        return Response::json([
            'message' => 'Course updated.',
            'course' => AcademicsPresenter::course($course),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'course_id' => $schema->integer()->required()->description('From list-courses.'),
            'title' => $schema->string(),
            'price' => $schema->number()->description('Course fee in Rs.'),
            'duration' => $schema->string(),
            'description' => $schema->string(),
            'allow_installments' => $schema->boolean()->description('Whether the fee may be split into several installments. Defaults to true.'),
            'allow_discount' => $schema->boolean()->description('Whether staff may change the course fee on an admission. Defaults to true.'),
        ];
    }
}
