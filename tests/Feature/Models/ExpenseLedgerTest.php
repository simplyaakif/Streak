<?php

namespace Tests\Feature\Models;

use App\Models\Account;
use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_marking_an_expense_paid_posts_a_ledger_line_and_reduces_the_account_balance(): void
    {
        $account = Account::factory()->create(['amount' => 5000]);

        $expense = Expense::factory()->create([
            'amount' => 1200,
            'is_paid' => false,
            'account_id' => $account->id,
        ]);

        $this->assertNull($expense->journalEntry()->first());
        $this->assertEquals(5000, $account->fresh()->current_balance);

        $expense->is_paid = true;
        $expense->save();

        $this->assertNotNull($expense->journalEntry()->first());
        $this->assertEquals(3800, $account->fresh()->current_balance);
    }

    public function test_unmarking_an_expense_as_paid_reverses_the_ledger_line(): void
    {
        $account = Account::factory()->create(['amount' => 5000]);

        $expense = Expense::factory()->create([
            'amount' => 1200,
            'is_paid' => true,
            'account_id' => $account->id,
        ]);

        $this->assertEquals(3800, $account->fresh()->current_balance);

        $expense->is_paid = false;
        $expense->save();

        $this->assertNull($expense->journalEntry()->first());
        $this->assertEquals(5000, $account->fresh()->current_balance);
    }

    public function test_deleting_a_paid_expense_removes_its_ledger_line(): void
    {
        $account = Account::factory()->create(['amount' => 5000]);

        $expense = Expense::factory()->create([
            'amount' => 1200,
            'is_paid' => true,
            'account_id' => $account->id,
        ]);

        $expense->delete();

        $this->assertEquals(5000, $account->fresh()->current_balance);
    }

    public function test_an_expense_without_an_account_does_not_post_to_the_ledger(): void
    {
        $expense = Expense::factory()->create([
            'amount' => 1200,
            'is_paid' => true,
            'account_id' => null,
        ]);

        $this->assertNull($expense->journalEntry);
    }
}
