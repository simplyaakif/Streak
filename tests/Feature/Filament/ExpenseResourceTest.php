<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_paid_expense_without_an_account_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'type' => '0',
                'amount' => 500,
                'is_paid' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['account_id']);

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_creating_a_paid_expense_with_an_account_posts_to_the_ledger(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        $account = Account::factory()->create(['amount' => 5000]);

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'type' => '0',
                'amount' => 500,
                'is_paid' => true,
                'account_id' => $account->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(4500, $account->fresh()->current_balance);
    }
}
