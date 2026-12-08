<?php

namespace App\Mcp\Tools\Students;

use App\Models\Student;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * Optional student profile fields shared by the create and update student tools.
 */
class StudentFields
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'father_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gender' => ['sometimes', 'nullable', 'in:'.implode(',', array_keys(Student::GENDER_SELECT))],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:255'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'cnic_passport' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'father_name' => $schema->string(),
            'gender' => $schema->string()->enum(array_keys(Student::GENDER_SELECT)),
            'nationality' => $schema->string(),
            'date_of_birth' => $schema->string()->format('date'),
            'cnic_passport' => $schema->string()->description('CNIC (e.g. 37405-1234567-1) or passport number.'),
            'email' => $schema->string()->format('email'),
        ];
    }
}
