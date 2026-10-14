<?php

namespace App\Mcp\Tools\Students;

use App\Mcp\Tools\Finance\RecoveryPresenter;
use App\Mcp\Tools\PortalTool;
use App\Models\Recovery;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get one student\'s full profile: personal details, batch admissions, fee installments (paid, due and overdue with totals) and attendance summary per batch.')]
class GetStudentTool extends PortalTool
{
    public function permission(): string
    {
        return 'student_show';
    }

    public function handle(Request $request): Response
    {
        $request->validate(['student_id' => ['required', 'integer']]);

        $student = Student::query()
            ->with(['admissions.batch:id,title', 'recoveries.batch:id,title', 'recoveries.account:id,title'])
            ->find($request->get('student_id'));

        if (! $student) {
            return Response::error('Student not found.');
        }

        $attendance = StudentAttendance::query()
            ->with('batch:id,title')
            ->where('student_id', $student->id)
            ->get()
            ->groupBy('batch_id')
            ->map(fn ($records): array => [
                'batch' => $records->first()->batch?->title,
                'total' => $records->count(),
                'by_status' => $records->countBy('attendance_status')->all(),
                'last_marked_at' => (string) $records->max('datetime'),
            ])->values();

        $recoveries = $student->recoveries->sortBy('due_date')->values();

        return Response::json([
            ...StudentPresenter::summary($student),
            'gender' => $student->gender,
            'nationality' => $student->nationality,
            'date_of_birth' => $student->date_of_birth,
            'cnic_passport' => $student->cnic_passport,
            'campus_id' => $student->campus_id,
            'fees' => [
                'total_paid' => (float) $recoveries->where('is_paid', 1)->sum('amount'),
                'total_unpaid' => (float) $recoveries->where('is_paid', 0)->sum('amount'),
                'total_overdue' => (float) $recoveries->filter(fn (Recovery $recovery): bool => RecoveryPresenter::state($recovery) === 'overdue')->sum('amount'),
                'installments' => $recoveries->map(fn (Recovery $recovery): array => RecoveryPresenter::summary($recovery, withStudent: false))->all(),
            ],
            'attendance' => $attendance->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'student_id' => $schema->integer()->required()->description('The student id (from search-students).'),
        ];
    }
}
