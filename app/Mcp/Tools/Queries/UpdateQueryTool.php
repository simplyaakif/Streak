<?php

namespace App\Mcp\Tools\Queries;

use App\Mcp\Tools\PortalTool;
use App\Models\Query;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Edit a query\'s (lead\'s) contact details, remarks or interested courses. Only the fields you pass are changed. To log a contact or change its status use add-query-follow-up instead. Confirm the change with the user before calling.')]
class UpdateQueryTool extends PortalTool
{
    public function permission(): string
    {
        return 'query_edit';
    }

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'query_id' => ['required', 'integer'],
            'name' => ['sometimes', 'string', 'min:3', 'max:255'],
            'mobile' => ['sometimes', 'string', 'max:30'],
            'telephone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email:rfc'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'contact_type' => ['sometimes', 'nullable', 'integer', 'in:'.implode(',', array_keys(Query::contact_type))],
            'campus_id' => ['sometimes', 'nullable', 'integer', 'exists:campuses,id'],
            'course_ids' => ['sometimes', 'array', 'min:1'],
            'course_ids.*' => ['integer', 'exists:courses,id'],
        ]);

        $query = Query::query()->find($data['query_id']);

        if (! $query) {
            return Response::error('Query not found.');
        }

        $changes = collect($data)->except(['query_id', 'course_ids'])->all();

        if ($changes === [] && ! array_key_exists('course_ids', $data)) {
            return Response::error('Pass at least one field to change.');
        }

        $query->forceFill($changes)->save();

        if (array_key_exists('course_ids', $data)) {
            $query->courses()->sync($data['course_ids']);
        }

        return Response::json([
            'message' => 'Query updated.',
            'query' => QueryPresenter::summary($query->load(['courses:id,title', 'timelines'])),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query_id' => $schema->integer()->required()->description('From search-queries.'),
            'name' => $schema->string(),
            'mobile' => $schema->string(),
            'telephone' => $schema->string(),
            'email' => $schema->string()->format('email'),
            'address' => $schema->string(),
            'remarks' => $schema->string(),
            'contact_type' => $schema->integer()->enum(array_keys(Query::contact_type))->description(collect(Query::contact_type)->map(fn ($label, $key) => "{$key}={$label}")->implode(', ')),
            'campus_id' => $schema->integer(),
            'course_ids' => $schema->array()->items($schema->integer())->description('Replaces the interested courses (see list-courses).'),
        ];
    }
}
