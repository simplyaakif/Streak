<?php

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Show who you are connected as, your roles, and today\'s date in the institute\'s timezone. Call this first if unsure what you can access.')]
class WhoAmITool extends PortalTool
{
    public function permission(): string
    {
        return '';
    }

    /**
     * Every user who passed the MCP access check may see their own identity.
     */
    public function shouldRegister(Request $request): bool
    {
        return $request->user() !== null;
    }

    public function handle(Request $request): Response
    {
        $user = $this->user($request);

        return Response::json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles()->pluck('title')->all(),
            'today' => now()->toDateString(),
            'timezone' => config('app.timezone'),
        ]);
    }
}
