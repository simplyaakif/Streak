<?php

namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Models\BatchStudent;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Recovery;
use App\Support\Reports\ProfitAndLossReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProfitAndLossReportTest extends TestCase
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

    public function test_it_totals_income_expense_and_fees_within_the_period(): void
    {
        $account = Account::factory()->create(['amount' => 0]);

        Income::factory()->create([
            'type' => 0,
            'amount' => 1000,
            'paid_on' => Carbon::parse('2026-01-10'),
            'account_id' => $account->id,
        ]);

        Income::factory()->create([
            'type' => 0,
            'amount' => 500,
            'paid_on' => Carbon::parse('2026-02-10'),
            'account_id' => $account->id,
        ]);

        Expense::factory()->create([
            'type' => 0,
            'amount' => 300,
            'is_paid' => true,
            'paid_on' => Carbon::parse('2026-01-15'),
            'account_id' => $account->id,
        ]);

        Expense::factory()->create([
            'type' => 0,
            'amount' => 9999,
            'is_paid' => false,
            'paid_on' => Carbon::parse('2026-01-15'),
            'account_id' => $account->id,
        ]);

        Recovery::create([
            'batch_student_id' => $this->makeBatchStudent()->id,
            'batch_id' => 1,
            'student_id' => 1,
            'course_id' => 1,
            'amount' => 2000,
            'due_date' => Carbon::parse('2026-01-01'),
            'is_paid' => true,
            'paid_on' => Carbon::parse('2026-01-20'),
            'account_id' => $account->id,
        ]);

        $report = new ProfitAndLossReport(Carbon::parse('2026-01-01'), Carbon::parse('2026-01-31'));

        $this->assertEquals(3000, $report->totalIncome());
        $this->assertEquals(300, $report->totalExpense());
        $this->assertEquals(2700, $report->netProfit());
    }

    public function test_expenses_and_income_without_a_type_are_labelled_uncategorized(): void
    {
        Expense::factory()->create([
            'type' => null,
            'amount' => 150,
            'is_paid' => true,
            'paid_on' => Carbon::parse('2026-01-15'),
        ]);

        $report = new ProfitAndLossReport(Carbon::parse('2026-01-01'), Carbon::parse('2026-01-31'));

        $this->assertEquals('Uncategorized', $report->expenseByType()->first()['label']);
    }
}
