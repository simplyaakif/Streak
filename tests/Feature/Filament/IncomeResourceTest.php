<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\IncomeResource\Pages\CreateIncome;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IncomeResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_can_record_an_income_and_the_account_balance_increases(): void
    {
        $recorder = User::factory()->create(['is_super' => true]);
        $this->actingAs($recorder);

        $account = Account::factory()->create(['amount' => 1000]);

        Livewire::test(CreateIncome::class)
            ->fillForm([
                'type' => '0',
                'amount' => 250,
                'paid_on' => now()->toDateString(),
                'paid_by' => 'Jane Student',
                'account_id' => $account->id,
                'user_id' => $recorder->id,
                'remarks' => 'Late fee fine',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('incomes', [
            'amount' => 250,
            'account_id' => $account->id,
        ]);

        $this->assertEquals(1250, $account->fresh()->current_balance);
    }
}
