<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMcpAccess
{
    /**
     * Only users with an enabled MCP access grant may use the MCP server.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasMcpAccess()) {
            return response()->json([
                'error' => 'mcp_access_denied',
                'message' => 'Your account has not been granted MCP access. Ask an administrator to enable it on the MCP page.',
            ], Response::HTTP_FORBIDDEN);
        }

        $user->mcpAccess->touchLastUsed();

        return $next($request);
    }
}
