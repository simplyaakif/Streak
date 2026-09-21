<?php

namespace Tests\Feature\Models;

use App\Models\Account;
use App\Models\Transfer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_transfer_posts_a_balanced_journal_entry(): void
    {
        $bank = Account::factory()->create(['amount' => 5000]);
        $cash = Account::factory()->create(['amount' => 1000]);

        $transfer = Transfer::create([
            'from_account_id' => $bank->id,
            'to_account_id' => $cash->id,
            'amount' => 1500,
            'transferred_on' => now(),
            'note' => 'Petty cash top-up',
        ]);

        $entry = $transfer->journalEntry;

        $this->assertNotNull($entry);
        $this->assertCount(2, $entry->lines);
        $this->assertEquals(0, $entry->lines->sum('amount'));

        $this->assertEquals(3500, $bank->fresh()->current_balance);
        $this->assertEquals(2500, $cash->fresh()->current_balance);
    }
}
