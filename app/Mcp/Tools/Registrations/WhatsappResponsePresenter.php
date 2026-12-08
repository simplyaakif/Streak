<?php

namespace App\Mcp\Tools\Registrations;

use App\Models\WhatsappResponse;

/**
 * Shapes WhatsApp auto-response records for MCP responses.
 */
class WhatsappResponsePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(WhatsappResponse $response): array
    {
        return [
            'id' => $response->id,
            'type' => $response->type,
            'messages' => collect($response->content ?? [])->map(fn (array $block): array => $block['type'] === 'text'
                ? ['kind' => 'text', 'message' => $block['data']['message'] ?? null]
                : ['kind' => 'media', 'caption' => $block['data']['caption'] ?? null])->all(),
            'courses' => $response->courses->pluck('title')->all(),
            'batches' => $response->batches->pluck('title')->all(),
        ];
    }
}
