<?php

namespace Tests\Feature\Models;

use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_balance_includes_opening_amount_and_journal_lines(): void
    {
        $account = Account::factory()->create(['amount' => 1000]);
        $entry = JournalEntry::factory()->create();

        $entry->lines()->createMany([
            ['account_id' => $account->id, 'amount' => -200],
            ['account_id' => $account->id, 'amount' => 50],
        ]);

        $this->assertEquals(850, $account->fresh()->current_balance);
    }

    public function test_current_balance_equals_opening_amount_with_no_activity(): void
    {
        $account = Account::factory()->create(['amount' => 500]);

        $this->assertEquals(500, $account->current_balance);
    }
}
