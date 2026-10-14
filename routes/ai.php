<?php

use App\Http\Middleware\EnsureMcpAccess;
use App\Mcp\Servers\PortalServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();

Mcp::web('/mcp', PortalServer::class)
    ->middleware(['auth:api', EnsureMcpAccess::class, 'throttle:120,1'])
    ->name('mcp.portal');
