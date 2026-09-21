<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\AccountResource\Pages\CreateAccount;
use App\Filament\Resources\AccountResource\Pages\ListAccounts;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccountResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_can_view_accounts_list(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        $account = Account::factory()->create();

        Livewire::test(ListAccounts::class)
            ->assertCanSeeTableRecords([$account]);
    }

    public function test_super_user_can_create_an_account(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));

        Livewire::test(CreateAccount::class)
            ->fillForm([
                'title' => 'Main Bank Account',
                'type' => 'bank',
                'account_number' => '1234567890',
                'amount' => 10000,
                'oversee_by_id' => '1',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('accounts', [
            'title' => 'Main Bank Account',
            'type' => 'bank',
        ]);
    }

    public function test_non_super_user_cannot_access_accounts_list(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => false]));

        $this->get('/streak/accounts')->assertForbidden();
    }
}
