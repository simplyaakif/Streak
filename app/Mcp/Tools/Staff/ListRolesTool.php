<?php

namespace App\Mcp\Tools\Staff;

use App\Mcp\Tools\PortalTool;
use App\Models\Role;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List roles with their permissions and how many users hold each role. Useful to explain why someone can or cannot do something.')]
class ListRolesTool extends PortalTool
{
    public function permission(): string
    {
        return 'role_access';
    }

    public function handle(Request $request): Response
    {
        $roles = Role::query()
            ->with('permissions:id,title')
            ->withCount('users')
            ->orderBy('title')
            ->get();

        return Response::json($roles->map(fn (Role $role): array => [
            'id' => $role->id,
            'title' => $role->title,
            'users' => $role->users_count,
            'permissions' => $role->permissions->pluck('title')->sort()->values()->all(),
        ])->all());
    }
}
