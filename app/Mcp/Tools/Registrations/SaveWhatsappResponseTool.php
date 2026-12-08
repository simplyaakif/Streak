<?php

namespace App\Mcp\Tools\Registrations;

use App\Mcp\Tools\PortalTool;
use App\Models\WhatsappResponse;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create an automatic WhatsApp reply (text messages) for online registrations of given courses or batches, or edit one by passing response_id. These messages go out to real registrants automatically, so show the user the exact text and get confirmation first. Replies containing media can only have their courses/batches changed here.')]
class SaveWhatsappResponseTool extends PortalTool
{
    public function permission(): string
    {
        return 'course_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'response_id' => ['nullable', 'integer'],
            'type' => [$request->get('response_id') ? 'sometimes' : 'required', 'string', 'max:255'],
            'messages' => [$request->get('response_id') ? 'sometimes' : 'required', 'array', 'min:1', 'max:10'],
            'messages.*' => ['string', 'max:4000'],
            'course_ids' => ['sometimes', 'array', 'prohibits:batch_ids'],
            'course_ids.*' => ['integer', 'exists:courses,id'],
            'batch_ids' => ['sometimes', 'array'],
            'batch_ids.*' => ['integer', 'exists:batches,id'],
        ]);

        $response = isset($data['response_id'])
            ? WhatsappResponse::query()->find($data['response_id'])
            : new WhatsappResponse;

        if (! $response) {
            return Response::error('WhatsApp response not found.');
        }

        $hasMedia = collect($response->content ?? [])->contains('type', 'media');

        if (isset($data['messages']) && $hasMedia) {
            return Response::error('This reply contains media, so its messages can only be edited in the admin panel.');
        }

        DB::transaction(function () use ($response, $data): void {
            if (isset($data['type'])) {
                $response->type = $data['type'];
            }

            if (isset($data['messages'])) {
                $response->content = collect($data['messages'])
                    ->map(fn (string $message): array => ['type' => 'text', 'data' => ['message' => $message, 'delay' => null]])
                    ->all();
            }

            $response->save();

            if (array_key_exists('course_ids', $data)) {
                $response->batches()->detach();
                $response->courses()->sync($data['course_ids']);
            }

            if (array_key_exists('batch_ids', $data)) {
                $response->courses()->detach();
                $response->batches()->sync($data['batch_ids']);
            }
        });

        return Response::json([
            'message' => isset($data['response_id']) ? 'WhatsApp response updated.' : 'WhatsApp response created.',
            'response' => WhatsappResponsePresenter::summary($response->load(['courses:id,title', 'batches:id,title'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'response_id' => $schema->integer()->description('Edit this reply (from list-whatsapp-responses). Omit to create a new one.'),
            'type' => $schema->string()->description('Name of the reply, e.g. "Online Registration Response". Required when creating.'),
            'messages' => $schema->array()->items($schema->string())->description('Text messages sent in order. Required when creating; replaces existing messages when editing.'),
            'course_ids' => $schema->array()->items($schema->integer())->description('Send this reply for these courses. Replaces any course/batch links.'),
            'batch_ids' => $schema->array()->items($schema->integer())->description('Send this reply for these batches instead. Replaces any course/batch links.'),
        ];
    }
}
