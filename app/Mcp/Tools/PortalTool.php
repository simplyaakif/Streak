<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

/**
 * Base class for Portal MCP tools.
 *
 * A tool is only listed to, and callable by, users whose roles grant the tool's permission.
 */
abstract class PortalTool extends Tool
{
    /**
     * The role permission title required to use this tool.
     */
    abstract public function permission(): string;

    /**
     * Tool names drop the "Tool" class suffix, e.g. SearchQueriesTool becomes "search-queries".
     */
    public function name(): string
    {
        return Str::kebab(Str::beforeLast(class_basename($this), 'Tool'));
    }

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermission($this->permission());
    }

    protected function limit(Request $request, int $default = 25, int $max = 100): int
    {
        return max(1, min($max, (int) ($request->get('limit') ?? $default)));
    }

    protected function date(Request $request, string $key, ?CarbonImmutable $default = null): ?CarbonImmutable
    {
        $value = $request->get($key);

        return $value ? CarbonImmutable::parse($value) : $default;
    }

    protected function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
