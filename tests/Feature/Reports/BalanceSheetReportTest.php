<?php

namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Models\BatchStudent;
use App\Models\Expense;
use App\Models\Recovery;
use App\Support\Reports\BalanceSheetReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BalanceSheetReportTest extends TestCase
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

    public function test_it_computes_assets_liabilities_and_net_position(): void
    {
        $bank = Account::factory()->create(['amount' => 10000]);
        $cash = Account::factory()->create(['amount' => 2000]);

        Recovery::create([
            'batch_student_id' => $this->makeBatchStudent()->id,
            'batch_id' => 1,
            'student_id' => 1,
            'course_id' => 1,
            'amount' => 1500,
            'due_date' => Carbon::parse('2026-01-01'),
            'is_paid' => false,
        ]);

        Expense::factory()->create([
            'amount' => 700,
            'is_paid' => false,
            'due_date' => Carbon::parse('2026-01-05'),
        ]);

        $report = new BalanceSheetReport(Carbon::parse('2026-02-01'));

        $this->assertEquals(12000, $report->totalCash());
        $this->assertEquals(1500, $report->accountsReceivable());
        $this->assertEquals(700, $report->accountsPayable());
        $this->assertEquals(13500, $report->totalAssets());
        $this->assertEquals(700, $report->totalLiabilities());
        $this->assertEquals(12800, $report->netPosition());
    }
}
