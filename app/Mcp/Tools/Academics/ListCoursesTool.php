<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\Course;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List courses offered by the institute with price, duration and number of batches. Use the ids with other tools.')]
class ListCoursesTool extends PortalTool
{
    public function permission(): string
    {
        return 'course_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $courses = Course::query()
            ->withCount('batches')
            ->when($request->get('search'), fn ($builder, $search) => $builder->where('title', 'like', "%{$search}%"))
            ->orderBy('title')
            ->get(['id', 'title', 'price', 'duration']);

        return Response::json($courses->map(fn (Course $course): array => [
            'id' => $course->id,
            'title' => $course->title,
            'price' => $course->price,
            'duration' => $course->duration,
            'batches' => $course->batches_count,
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of the course title.'),
        ];
    }
}
