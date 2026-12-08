<?php

namespace App\Mcp\Tools\Students;

use App\Mcp\Tools\PortalTool;
use App\Models\Student;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Edit a student\'s profile (name, father name, contact details, CNIC, date of birth...). Only the fields you pass are changed. Confirm the change with the user before calling.')]
class UpdateStudentTool extends PortalTool
{
    public function permission(): string
    {
        return 'student_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'name' => ['sometimes', 'string', 'max:255'],
            'mobile' => ['sometimes', 'string', 'max:255'],
            ...StudentFields::rules(),
        ]);

        $student = Student::query()->find($data['student_id']);

        if (! $student) {
            return Response::error('Student not found.');
        }

        $changes = collect($data)->except('student_id')->all();

        if ($changes === []) {
            return Response::error('Pass at least one field to change.');
        }

        $student->update($changes);

        return Response::json([
            'message' => 'Student updated.',
            'student' => StudentPresenter::profile($student),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'student_id' => $schema->integer()->required()->description('From search-students.'),
            'name' => $schema->string(),
            'mobile' => $schema->string(),
            ...StudentFields::schema($schema),
        ];
    }
}
