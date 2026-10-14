<?php

namespace Tests\Feature\Mcp;

use App\Models\McpAccess;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

trait CreatesMcpUsers
{
    /**
     * Create a staff user with MCP access whose single role grants the given permissions.
     *
     * @param  array<int, string>  $permissions
     */
    protected function mcpUser(array $permissions = [], bool $withAccess = true): User
    {
        $user = User::factory()->create(['is_staff' => 1]);

        $role = Role::query()->create(['title' => 'Role '.$user->id]);
        $role->permissions()->sync(collect($permissions)->map(
            fn (string $title): int => Permission::query()->firstOrCreate(['title' => $title])->id
        ));
        $user->roles()->attach($role);

        if ($withAccess) {
            McpAccess::factory()->for($user)->create();
        }

        return $user;
    }
}
