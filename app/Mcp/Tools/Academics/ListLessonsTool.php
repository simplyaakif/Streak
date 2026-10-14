<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Lesson;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List planned/taught lessons from the lesson planner, filtered by batch and date range (defaults to the last 30 days).')]
class ListLessonsTool extends PortalTool
{
    public function permission(): string
    {
        return 'lesson_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'batch_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $to = $this->date($request, 'to', CarbonImmutable::today()->addDays(30));
        $from = $this->date($request, 'from', CarbonImmutable::today()->subDays(30));

        $lessons = Lesson::query()
            ->with(['batch:id,title', 'user:id,name'])
            ->when($request->get('batch_id'), fn ($builder, $batchId) => $builder->where('batch_id', $batchId))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('date')
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json($lessons->map(fn (Lesson $lesson): array => [
            'id' => $lesson->id,
            'date' => (string) $lesson->date,
            'batch' => $lesson->batch?->title,
            'instructor' => $lesson->user?->name,
            'title' => $lesson->title,
            'summary' => $lesson->short_description,
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'batch_id' => $schema->integer(),
            'from' => $schema->string()->format('date')->description('Defaults to 30 days ago.'),
            'to' => $schema->string()->format('date')->description('Defaults to 30 days from today.'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
