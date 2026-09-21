<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\TransferResource\Pages\CreateTransfer;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransferResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_can_transfer_money_between_accounts(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        $bank = Account::factory()->create(['amount' => 5000]);
        $cash = Account::factory()->create(['amount' => 1000]);

        Livewire::test(CreateTransfer::class)
            ->fillForm([
                'from_account_id' => $bank->id,
                'to_account_id' => $cash->id,
                'amount' => 750,
                'transferred_on' => now()->toDateString(),
                'note' => 'Weekly petty cash top-up',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('transfers', [
            'from_account_id' => $bank->id,
            'to_account_id' => $cash->id,
            'amount' => 750,
        ]);

        $this->assertEquals(4250, $bank->fresh()->current_balance);
        $this->assertEquals(1750, $cash->fresh()->current_balance);
    }

    public function test_cannot_transfer_to_the_same_account(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        $account = Account::factory()->create(['amount' => 1000]);

        Livewire::test(CreateTransfer::class)
            ->fillForm([
                'from_account_id' => $account->id,
                'to_account_id' => $account->id,
                'amount' => 100,
                'transferred_on' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasFormErrors(['from_account_id']);

        $this->assertDatabaseCount('transfers', 0);
    }
}
