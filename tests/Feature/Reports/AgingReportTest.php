<?php

namespace Tests\Feature\Reports;

use App\Models\BatchStudent;
use App\Models\Expense;
use App\Models\Recovery;
use App\Support\Reports\AgingReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgingReportTest extends TestCase
{
    use RefreshDatabase;

    private function makeBatchStudent(): BatchStudent
    {
        $batchStudent = new BatchStudent();
        $batchStudent->batch_id = 1;
        $batchStudent->student_id = 1;
        $batchStudent->session_start_date = now();
        $batchStudent->session_end_date = now()->addMonths(6);
        $batchStudent->batch_status = 1;
        $batchStudent->is_special = false;
        $batchStudent->save();

        return $batchStudent;
    }

    public function test_it_buckets_unpaid_recoveries_and_expenses_by_days_overdue(): void
    {
        $asOf = Carbon::parse('2026-03-01');
        $batchStudentId = $this->makeBatchStudent()->id;

        Recovery::create([
            'batch_student_id' => $batchStudentId, 'batch_id' => 1, 'student_id' => 1, 'course_id' => 1,
            'amount' => 100, 'due_date' => Carbon::parse('2026-03-10'), 'is_paid' => false,
        ]);
        Recovery::create([
            'batch_student_id' => $batchStudentId, 'batch_id' => 1, 'student_id' => 1, 'course_id' => 1,
            'amount' => 200, 'due_date' => Carbon::parse('2026-02-15'), 'is_paid' => false,
        ]);
        Recovery::create([
            'batch_student_id' => $batchStudentId, 'batch_id' => 1, 'student_id' => 1, 'course_id' => 1,
            'amount' => 300, 'due_date' => Carbon::parse('2025-11-01'), 'is_paid' => false,
        ]);
        Recovery::create([
            'batch_student_id' => $batchStudentId, 'batch_id' => 1, 'student_id' => 1, 'course_id' => 1,
            'amount' => 9999, 'due_date' => Carbon::parse('2026-02-15'), 'is_paid' => true,
        ]);

        Expense::factory()->create([
            'amount' => 50, 'due_date' => Carbon::parse('2026-01-01'), 'is_paid' => false,
        ]);

        $report = new AgingReport($asOf);

        $this->assertEquals(100, $report->receivables()['Current']['total']);
        $this->assertEquals(200, $report->receivables()['1-30 Days']['total']);
        $this->assertEquals(300, $report->receivables()['90+ Days']['total']);
        $this->assertEquals(600, $report->totalReceivables());

        $this->assertEquals(50, $report->totalPayables());
    }
}
