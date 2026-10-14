<?php

namespace App\Mcp\Tools\Staff;

use App\Mcp\Tools\PortalTool;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List internal staff tasks with status, assignee and due date. By default only tasks assigned to the caller.')]
class ListTasksTool extends PortalTool
{
    public function permission(): string
    {
        return 'task_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'mine_only' => ['nullable', 'boolean'],
            'status_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $tasks = Task::query()
            ->with(['status:id,name', 'assignedTo:id,name'])
            ->when(filter_var($request->get('mine_only', true), FILTER_VALIDATE_BOOLEAN), fn ($builder) => $builder->where('assigned_to_id', $this->user($request)->id))
            ->when($request->get('status_id'), fn ($builder, $statusId) => $builder->where('status_id', $statusId))
            ->orderBy('due_date')
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json($tasks->map(fn (Task $task): array => [
            'id' => $task->id,
            'name' => $task->name,
            'description' => $task->description,
            'due_date' => $task->due_date,
            'status' => $task->status?->name,
            'assigned_to' => $task->assignedTo?->name,
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'mine_only' => $schema->boolean()->description('Only tasks assigned to me. Defaults to true.'),
            'status_id' => $schema->integer(),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
