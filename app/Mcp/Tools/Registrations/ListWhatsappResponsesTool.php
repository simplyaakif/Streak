<?php

namespace App\Mcp\Tools\Registrations;

use App\Mcp\Tools\PortalTool;
use App\Models\WhatsappResponse;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List the automatic WhatsApp replies sent to people who register online, with their messages and the courses or batches they apply to.')]
class ListWhatsappResponsesTool extends PortalTool
{
    public function permission(): string
    {
        return 'course_access';
    }

    public function handle(Request $request): Response
    {
        $responses = WhatsappResponse::query()
            ->with(['courses:id,title', 'batches:id,title'])
            ->latest()
            ->get();

        return Response::json($responses->map(fn (WhatsappResponse $response): array => WhatsappResponsePresenter::summary($response))->all());
    }
}
