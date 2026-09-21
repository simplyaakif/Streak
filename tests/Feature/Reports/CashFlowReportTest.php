<?php

namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Models\Expense;
use App\Models\Income;
use App\Support\Reports\CashFlowReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CashFlowReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reports_opening_movements_and_closing_balance_per_account(): void
    {
        $account = Account::factory()->create(['amount' => 1000]);

        Income::factory()->create([
            'amount' => 500,
            'paid_on' => Carbon::parse('2026-01-10'),
            'account_id' => $account->id,
        ]);

        Expense::factory()->create([
            'amount' => 200,
            'is_paid' => true,
            'paid_on' => Carbon::parse('2026-01-15'),
            'account_id' => $account->id,
        ]);

        // Outside the reporting window - should only affect opening balance.
        Income::factory()->create([
            'amount' => 300,
            'paid_on' => Carbon::parse('2025-12-01'),
            'account_id' => $account->id,
        ]);

        $report = new CashFlowReport(Carbon::parse('2026-01-01'), Carbon::parse('2026-01-31'));
        $row = $report->rows()->firstWhere('account.id', $account->id);

        $this->assertEquals(1300, $row['opening']);
        $this->assertEquals(500, $row['in']);
        $this->assertEquals(-200, $row['out']);
        $this->assertEquals(1600, $row['closing']);
    }
}
