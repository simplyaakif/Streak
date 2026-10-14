<?php

namespace App\Mcp\Tools\Students;

use App\Models\BatchStudent;
use App\Models\Student;

/**
 * Shapes Student records for MCP responses.
 */
class StudentPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Student $student): array
    {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'father_name' => $student->father_name,
            'mobile' => $student->mobile,
            'email' => $student->email,
            'admitted_at' => $student->created_at?->toDateString(),
            'admissions' => $student->admissions->map(fn (BatchStudent $admission): array => [
                'admission_id' => $admission->id,
                'batch_id' => $admission->batch_id,
                'batch' => $admission->batch?->title,
                'status' => $admission->status,
                'session_start_date' => $admission->session_start_date,
                'session_end_date' => $admission->session_end_date,
            ])->all(),
        ];
    }
}
