<?php

namespace Tests\Feature\Mcp;

use App\Models\McpAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class McpEndpointTest extends TestCase
{
    use CreatesMcpUsers;
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function listToolsPayload(): array
    {
        return ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => []];
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->postJson('/mcp', $this->listToolsPayload())->assertUnauthorized();
    }

    public function test_authenticated_user_without_mcp_access_is_forbidden(): void
    {
        Passport::actingAs($this->mcpUser(['query_access'], withAccess: false), ['mcp:use']);

        $this->postJson('/mcp', $this->listToolsPayload())
            ->assertForbidden()
            ->assertJson(['error' => 'mcp_access_denied']);
    }

    public function test_user_with_disabled_mcp_access_is_forbidden(): void
    {
        $user = $this->mcpUser(['query_access']);
        $user->mcpAccess->update(['is_enabled' => false]);

        Passport::actingAs($user, ['mcp:use']);

        $this->postJson('/mcp', $this->listToolsPayload())->assertForbidden();
    }

    public function test_tool_list_only_contains_tools_the_users_roles_permit(): void
    {
        $user = $this->mcpUser(['query_access', 'query_follow']);

        Passport::actingAs($user, ['mcp:use']);

        $names = collect($this->postJson('/mcp', $this->listToolsPayload())->assertOk()->json('result.tools'))->pluck('name');

        $this->assertContains('who-am-i', $names);
        $this->assertContains('search-queries', $names);
        $this->assertContains('list-query-follow-ups', $names);
        $this->assertNotContains('create-query', $names);
        $this->assertNotContains('list-recoveries', $names);
        $this->assertNotContains('get-financial-report', $names);
    }

    public function test_calling_a_tool_outside_the_users_permissions_fails(): void
    {
        Passport::actingAs($this->mcpUser(['query_access']), ['mcp:use']);

        $this->postJson('/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/call',
            'params' => ['name' => 'list-accounts', 'arguments' => []],
        ])->assertJsonPath('error.message', 'Tool [list-accounts] not found.');
    }

    public function test_successful_request_records_last_used_time(): void
    {
        $user = $this->mcpUser(['query_access']);

        Passport::actingAs($user, ['mcp:use']);

        $this->postJson('/mcp', $this->listToolsPayload())->assertOk();

        $this->assertNotNull(McpAccess::query()->where('user_id', $user->id)->value('last_used_at'));
    }

    public function test_oauth_discovery_metadata_is_published(): void
    {
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJsonPath('scopes_supported', ['mcp:use'])
            ->assertJsonPath('code_challenge_methods_supported', ['S256']);

        $this->getJson('/.well-known/oauth-protected-resource/mcp')
            ->assertOk()
            ->assertJsonPath('resource', url('/mcp'));
    }

    public function test_claude_can_register_and_reach_the_consent_screen(): void
    {
        $clientId = $this->postJson('/oauth/register', [
            'client_name' => 'Claude',
            'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
        ])->assertOk()->json('client_id');

        $this->actingAs($this->mcpUser())
            ->get('/oauth/authorize?'.http_build_query([
                'client_id' => $clientId,
                'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
                'response_type' => 'code',
                'scope' => 'mcp:use',
                'state' => 'xyz',
                'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('a', 64), true)), '+/', '-_'), '='),
                'code_challenge_method' => 'S256',
            ]))
            ->assertOk()
            ->assertSee('Claude');
    }

    public function test_clients_with_unlisted_redirect_domains_cannot_register(): void
    {
        $this->postJson('/oauth/register', [
            'client_name' => 'Unknown',
            'redirect_uris' => ['https://evil.example.com/callback'],
        ])->assertUnprocessable();
    }
}
