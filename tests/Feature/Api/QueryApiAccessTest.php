<?php

namespace Tests\Feature\Api;

use App\Models\Query;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Mcp\CreatesMcpUsers;
use Tests\TestCase;

class QueryApiAccessTest extends TestCase
{
    use CreatesMcpUsers;
    use RefreshDatabase;

    public function test_visitors_cannot_read_or_delete_leads(): void
    {
        User::factory()->create();
        $query = Query::factory()->create();

        foreach (['/api/v1/queries', '/api/qr'] as $path) {
            $this->getJson($path)->assertForbidden();
            $this->getJson("{$path}/{$query->id}")->assertForbidden();
            $this->deleteJson("{$path}/{$query->id}")->assertForbidden();
        }

        $this->assertModelExists($query);
    }

    public function test_staff_with_permission_can_still_read_leads(): void
    {
        $user = $this->mcpUser(['query_access', 'query_show']);
        $query = Query::factory()->create();

        $this->actingAs($user);

        $this->getJson('/api/v1/queries')->assertOk();
        $this->getJson("/api/v1/queries/{$query->id}")->assertOk();
    }

    public function test_the_website_can_still_send_in_a_lead(): void
    {
        $this->postJson('/api/v1/queries', ['name' => 'Ayesha Khan', 'mobile' => '03001234567', 'email' => 'ayesha@example.com'])
            ->assertCreated();

        $this->assertDatabaseHas('queries', ['name' => 'Ayesha Khan', 'mobile' => '03001234567']);
    }
}
