<?php

namespace App\Mcp\Tools\Students;

use App\Mcp\Tools\PortalTool;
use App\Models\BatchStudent;
use App\Models\Student;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Search admitted students by name, father name, mobile, email or CNIC/passport, optionally limited to a batch, admission status or admission date range. Returns each student with their batch admissions. Newest first.')]
class SearchStudentsTool extends PortalTool
{
    public function permission(): string
    {
        return 'student_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'batch_id' => ['nullable', 'integer'],
            'admission_status' => ['nullable', 'in:'.implode(',', BatchStudent::STATUS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $search = $request->get('search');
        $from = $this->date($request, 'from');
        $to = $this->date($request, 'to');
        $statusId = array_search($request->get('admission_status'), BatchStudent::STATUS, true) ?: null;

        $query = Student::query()
            ->with('admissions.batch:id,title')
            ->when($search, fn ($builder) => $builder->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('father_name', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('cnic_passport', 'like', "%{$search}%")))
            ->when($request->get('batch_id') || $statusId, fn ($builder) => $builder->whereHas('admissions', fn ($admissions) => $admissions
                ->when($request->get('batch_id'), fn ($inner, $batchId) => $inner->where('batch_id', $batchId))
                ->when($statusId, fn ($inner) => $inner->where('batch_status', $statusId))))
            ->when($from, fn ($builder) => $builder->where('created_at', '>=', $from->startOfDay()))
            ->when($to, fn ($builder) => $builder->where('created_at', '<=', $to->endOfDay()));

        $total = (clone $query)->count();
        $students = $query->latest()->limit($this->limit($request))->get();

        return Response::json([
            'total_matching' => $total,
            'returned' => $students->count(),
            'students' => $students->map(fn (Student $student): array => StudentPresenter::summary($student))->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of name, father name, mobile, email or CNIC/passport.'),
            'batch_id' => $schema->integer()->description('Only students admitted to this batch.'),
            'admission_status' => $schema->string()->enum(array_values(BatchStudent::STATUS))->description('Only students with an admission in this status.'),
            'from' => $schema->string()->format('date')->description('Admitted on or after (YYYY-MM-DD).'),
            'to' => $schema->string()->format('date')->description('Admitted on or before (YYYY-MM-DD).'),
            'limit' => $schema->integer()->min(1)->max(100)->description('Maximum results (default 25).'),
        ];
    }
}
