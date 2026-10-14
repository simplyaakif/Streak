<?php

namespace App\Mcp\Tools\Queries;

use App\Mcp\Tools\PortalTool;
use App\Models\Query;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Search queries (admission leads/enquiries) by name, mobile or email, created date range, course or campus. Returns each query with its interested courses and latest follow-up status. Newest first.')]
class SearchQueriesTool extends PortalTool
{
    public function permission(): string
    {
        return 'query_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'course_id' => ['nullable', 'integer'],
            'campus_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $search = $request->get('search');
        $from = $this->date($request, 'from');
        $to = $this->date($request, 'to');

        $query = Query::query()
            ->with(['courses:id,title', 'timelines'])
            ->when($search, fn ($builder) => $builder->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($from, fn ($builder) => $builder->where('created_at', '>=', $from->startOfDay()))
            ->when($to, fn ($builder) => $builder->where('created_at', '<=', $to->endOfDay()))
            ->when($request->get('course_id'), fn ($builder, $courseId) => $builder->whereHas('courses', fn ($courses) => $courses->where('courses.id', $courseId)))
            ->when($request->get('campus_id'), fn ($builder, $campusId) => $builder->where('campus_id', $campusId));

        $total = (clone $query)->count();
        $queries = $query->latest()->limit($this->limit($request))->get();

        return Response::json([
            'total_matching' => $total,
            'returned' => $queries->count(),
            'queries' => $queries->map(fn (Query $item): array => QueryPresenter::summary($item))->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of a name, mobile number or email.'),
            'from' => $schema->string()->format('date')->description('Created on or after (YYYY-MM-DD).'),
            'to' => $schema->string()->format('date')->description('Created on or before (YYYY-MM-DD).'),
            'course_id' => $schema->integer()->description('Only queries interested in this course (see list-courses).'),
            'campus_id' => $schema->integer()->description('Only queries for this campus.'),
            'limit' => $schema->integer()->min(1)->max(100)->description('Maximum results (default 25).'),
        ];
    }
}
