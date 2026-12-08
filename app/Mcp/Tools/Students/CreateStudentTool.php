<?php

namespace App\Mcp\Tools\Students;

use App\Mcp\Tools\PortalTool;
use App\Models\Student;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a student profile. It is not enrolled anywhere yet; use enroll-student next. Search first with search-students to avoid duplicates, and confirm the details with the user before calling.')]
class CreateStudentTool extends PortalTool
{
    public function permission(): string
    {
        return 'student_create';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:255'],
            ...StudentFields::rules(),
        ]);

        $student = Student::query()->create($data);

        return Response::json([
            'message' => 'Student created.',
            'student' => StudentPresenter::profile($student),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...StudentFields::schema($schema),
            'name' => $schema->string()->required(),
            'mobile' => $schema->string()->required(),
        ];
    }
}
