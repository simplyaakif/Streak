<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\McpPage;
use App\Models\McpAccess;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Token;
use Livewire\Livewire;
use Tests\TestCase;

class McpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_user_sees_the_server_url_access_list_and_tools(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));
        $access = McpAccess::factory()->create();

        $this->get('/streak/mcp')
            ->assertOk()
            ->assertSee(url('/mcp'))
            ->assertSee('search-queries')
            ->assertSee('record-recovery-payment');

        Livewire::test(McpPage::class)->assertCanSeeTableRecords([$access]);
    }

    public function test_non_super_user_cannot_open_the_mcp_page(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => false]));

        $this->get('/streak/mcp')->assertForbidden();
    }

    public function test_granting_access_to_a_staff_user(): void
    {
        $admin = User::factory()->create(['is_super' => true]);
        $staff = User::factory()->create(['is_staff' => 1]);
        $this->actingAs($admin);

        Livewire::test(McpPage::class)
            ->callAction(TestAction::make('grantAccess')->table(), [
                'user_id' => $staff->id,
                'notes' => 'Front desk',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mcp_accesses', [
            'user_id' => $staff->id,
            'is_enabled' => true,
            'granted_by' => $admin->id,
            'notes' => 'Front desk',
        ]);
    }

    public function test_access_can_be_disabled_with_the_toggle(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));
        $access = McpAccess::factory()->create();

        Livewire::test(McpPage::class)
            ->call('updateTableColumnState', 'is_enabled', (string) $access->getKey(), false);

        $this->assertFalse($access->fresh()->is_enabled);
    }

    public function test_removing_access_revokes_the_users_tokens(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));
        $access = McpAccess::factory()->create();
        $token = $this->issueToken($access->user);

        Livewire::test(McpPage::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($access));

        $this->assertDatabaseMissing('mcp_accesses', ['id' => $access->id]);
        $this->assertTrue((bool) $token->fresh()->revoked);
    }

    public function test_signing_out_clients_revokes_tokens_but_keeps_access(): void
    {
        $this->actingAs(User::factory()->create(['is_super' => true]));
        $access = McpAccess::factory()->create();
        $token = $this->issueToken($access->user);

        Livewire::test(McpPage::class)
            ->callAction(TestAction::make('signOutClients')->table($access));

        $this->assertTrue((bool) $token->fresh()->revoked);
        $this->assertTrue($access->fresh()->is_enabled);
    }

    private function issueToken(User $user): Token
    {
        return Token::query()->forceCreate([
            'id' => fake()->uuid(),
            'user_id' => $user->id,
            'client_id' => fake()->uuid(),
            'name' => 'Claude',
            'scopes' => ['mcp:use'],
            'revoked' => false,
            'expires_at' => now()->addDay(),
        ]);
    }
}
