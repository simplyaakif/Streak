<?php

namespace App\Mcp\Tools\Academics;

use App\Mcp\Tools\PortalTool;
use App\Models\BatchStudent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Certificate status for completed admissions: not_generated, generated (not yet delivered) or delivered. Filter by status or batch. Includes counts.')]
class ListCertificatesTool extends PortalTool
{
    private const STATES = ['all', 'not_generated', 'generated', 'delivered'];

    public function permission(): string
    {
        return 'certificate_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'state' => ['nullable', 'in:'.implode(',', self::STATES)],
            'batch_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $admissions = BatchStudent::query()
            ->with(['student:id,name,mobile', 'batch:id,title', 'certificate'])
            ->where('batch_status', 2)
            ->when($request->get('batch_id'), fn ($builder, $batchId) => $builder->where('batch_id', $batchId))
            ->latest('id')
            ->get();

        $stateOf = fn (BatchStudent $admission): string => match (true) {
            $admission->certificate === null => 'not_generated',
            $admission->certificate->delivered_at === null => 'generated',
            default => 'delivered',
        };

        $state = $request->get('state') ?? 'all';

        return Response::json([
            'counts' => $admissions->countBy($stateOf)->all(),
            'state' => $state,
            'admissions' => $admissions
                ->when($state !== 'all', fn ($items) => $items->filter(fn (BatchStudent $admission): bool => $stateOf($admission) === $state))
                ->take($this->limit($request, 50, 200))
                ->map(fn (BatchStudent $admission): array => [
                    'admission_id' => $admission->id,
                    'student_id' => $admission->student_id,
                    'student' => $admission->student?->name,
                    'mobile' => $admission->student?->mobile,
                    'batch' => $admission->batch?->title,
                    'state' => $stateOf($admission),
                    'certificate_number' => $admission->certificate?->certificate_number,
                    'grade' => $admission->certificate?->grade,
                    'delivered_at' => $admission->certificate?->delivered_at,
                ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'state' => $schema->string()->enum(self::STATES)->description('Defaults to all.'),
            'batch_id' => $schema->integer(),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
