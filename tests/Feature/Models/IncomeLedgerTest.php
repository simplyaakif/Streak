<?php

namespace Tests\Feature\Models;

use App\Models\Account;
use App\Models\Income;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncomeLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_an_income_posts_a_ledger_line_and_increases_the_account_balance(): void
    {
        $account = Account::factory()->create(['amount' => 1000]);

        $income = Income::factory()->create([
            'amount' => 500,
            'account_id' => $account->id,
        ]);

        $this->assertNotNull($income->journalEntry);
        $this->assertEquals(1500, $account->fresh()->current_balance);
    }

    public function test_editing_the_amount_resyncs_the_ledger_line(): void
    {
        $account = Account::factory()->create(['amount' => 1000]);

        $income = Income::factory()->create([
            'amount' => 500,
            'account_id' => $account->id,
        ]);

        $income->amount = 800;
        $income->save();

        $this->assertEquals(1800, $account->fresh()->current_balance);
        $this->assertCount(1, $income->journalEntry->lines);
    }

    public function test_an_income_without_an_account_does_not_post_to_the_ledger(): void
    {
        $income = Income::factory()->create([
            'amount' => 500,
            'account_id' => null,
        ]);

        $this->assertNull($income->journalEntry);
    }
}
