<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\AgingReportPage;
use App\Filament\Pages\BalanceSheetReportPage;
use App\Filament\Pages\CashFlowReportPage;
use App\Filament\Pages\ProfitAndLossReportPage;
use App\Models\Account;
use App\Models\Expense;
use App\Models\Income;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_super' => true]));
    }

    public function test_profit_and_loss_report_renders_with_data(): void
    {
        $account = Account::factory()->create();

        Income::factory()->create(['amount' => 1000, 'account_id' => $account->id, 'paid_on' => now()]);
        Expense::factory()->create(['amount' => 400, 'is_paid' => true, 'account_id' => $account->id, 'paid_on' => now()]);

        Livewire::test(ProfitAndLossReportPage::class)
            ->assertOk()
            ->assertSee('Net Profit');
    }

    public function test_balance_sheet_report_renders_with_data(): void
    {
        Account::factory()->create(['amount' => 5000]);

        Livewire::test(BalanceSheetReportPage::class)
            ->assertOk()
            ->assertSee('Total Assets');
    }

    public function test_cash_flow_report_renders_with_data(): void
    {
        Account::factory()->create(['amount' => 5000]);

        Livewire::test(CashFlowReportPage::class)
            ->assertOk()
            ->assertSee('Cash In');
    }

    public function test_aging_report_renders_with_data(): void
    {
        Expense::factory()->create(['is_paid' => false, 'due_date' => now()->subDays(45)]);

        Livewire::test(AgingReportPage::class)
            ->assertOk()
            ->assertSee('Accounts Payable');
    }

    public function test_profit_and_loss_report_updates_when_the_date_range_changes(): void
    {
        $account = Account::factory()->create();

        Income::factory()->create(['amount' => 1000, 'account_id' => $account->id, 'paid_on' => '2026-01-15']);
        Income::factory()->create(['amount' => 250, 'account_id' => $account->id, 'paid_on' => '2026-05-15']);

        Livewire::test(ProfitAndLossReportPage::class)
            ->set('from', '2026-01-01')
            ->set('to', '2026-01-31')
            ->assertSee('1,000.00')
            ->assertDontSee('250.00')
            ->set('from', '2026-05-01')
            ->set('to', '2026-05-31')
            ->assertSee('250.00')
            ->assertDontSee('1,000.00');
    }
}
