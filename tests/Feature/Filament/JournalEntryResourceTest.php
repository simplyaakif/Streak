<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\JournalEntryResource\Pages\ListJournalEntries;
use App\Models\Account;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JournalEntryResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_can_view_the_ledger(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        $bank = Account::factory()->create();
        $cash = Account::factory()->create();

        $transfer = Transfer::create([
            'from_account_id' => $bank->id,
            'to_account_id' => $cash->id,
            'amount' => 300,
            'transferred_on' => now(),
            'note' => 'Test transfer',
        ]);

        Livewire::test(ListJournalEntries::class)
            ->assertCanSeeTableRecords([$transfer->journalEntry])
            ->assertSee('Test transfer');
    }
}
