<?php

namespace App\Mcp\Tools\Staff;

use App\Mcp\Tools\PortalTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List Portal user accounts with their roles and last login. By default only staff accounts; set include_students to see student logins too.')]
class ListUsersTool extends PortalTool
{
    public function permission(): string
    {
        return 'user_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'max:100'],
            'include_students' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $users = User::query()
            ->with('roles:id,title')
            ->unless($request->get('include_students'), fn ($builder) => $builder->where('is_staff', 1))
            ->when($request->get('search'), fn ($builder, $search) => $builder->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($request->get('role'), fn ($builder, $role) => $builder->whereRelation('roles', 'title', $role))
            ->orderBy('name')
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json($users->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles->pluck('title')->all(),
            'is_staff' => (bool) $user->is_staff,
            'is_super_admin' => (bool) $user->is_super,
            'last_login_at' => $user->last_login_at,
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of the name or email.'),
            'role' => $schema->string()->description('Exact role title, e.g. "Admin" (see list-roles).'),
            'include_students' => $schema->boolean(),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
