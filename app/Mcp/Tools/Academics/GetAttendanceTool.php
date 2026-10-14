<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\StudentAttendance;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Student attendance records for a batch and/or student over a date range (defaults to the last 7 days), with totals per status (Present, Absent, Late, Leave).')]
class GetAttendanceTool extends PortalTool
{
    public function permission(): string
    {
        return 'academic_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'batch_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $to = $this->date($request, 'to', CarbonImmutable::today());
        $from = $this->date($request, 'from', $to->subDays(6));

        $records = StudentAttendance::query()
            ->with(['student:id,name', 'batch:id,title', 'employee:id,name'])
            ->when($request->get('batch_id'), fn ($builder, $batchId) => $builder->where('batch_id', $batchId))
            ->when($request->get('student_id'), fn ($builder, $studentId) => $builder->where('student_id', $studentId))
            ->whereBetween('datetime', [$from->startOfDay(), $to->endOfDay()])
            ->orderByDesc('datetime')
            ->get();

        return Response::json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => $records->countBy('attendance_status')->all(),
            'records' => $records->take($this->limit($request, 100, 500))->map(fn (StudentAttendance $record): array => [
                'date' => (string) $record->datetime,
                'student_id' => $record->student_id,
                'student' => $record->student?->name,
                'batch' => $record->batch?->title,
                'status' => $record->attendance_status,
                'taken_by' => $record->employee?->name,
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'batch_id' => $schema->integer(),
            'student_id' => $schema->integer(),
            'from' => $schema->string()->format('date')->description('Start date (YYYY-MM-DD). Defaults to 6 days before "to".'),
            'to' => $schema->string()->format('date')->description('End date (YYYY-MM-DD). Defaults to today.'),
            'limit' => $schema->integer()->min(1)->max(500)->description('Maximum records listed (default 100). Totals always cover the full range.'),
        ];
    }
}
