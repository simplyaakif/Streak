<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Course;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a course with its fee and duration. Confirm the details with the user before calling.')]
class CreateCourseTool extends PortalTool
{
    public function permission(): string
    {
        return 'course_create';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'allow_installments' => ['sometimes', 'boolean'],
            'allow_discount' => ['sometimes', 'boolean'],
        ]);

        $course = Course::query()->forceCreate($data);

        return Response::json([
            'message' => 'Course created.',
            'course' => AcademicsPresenter::course($course),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'price' => $schema->number()->required()->description('Course fee in Rs.'),
            'duration' => $schema->string()->required()->description('e.g. "3 Months".'),
            'description' => $schema->string(),
            'allow_installments' => $schema->boolean()->description('Whether the fee may be split into several installments. Defaults to true.'),
            'allow_discount' => $schema->boolean()->description('Whether staff may change the course fee on an admission. Defaults to true.'),
        ];
    }
}
