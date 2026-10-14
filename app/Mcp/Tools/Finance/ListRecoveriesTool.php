<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Recovery;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List student fee installments (recoveries). State "overdue" = unpaid and past due, "due" = unpaid and not yet due, "unpaid" = both, "paid" = collected. Date range applies to due date for unpaid states and to payment date for "paid". Includes totals for the whole match.')]
class ListRecoveriesTool extends PortalTool
{
    private const STATES = ['overdue', 'due', 'unpaid', 'paid', 'all'];

    public function permission(): string
    {
        return 'recovery_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'state' => ['nullable', 'in:'.implode(',', self::STATES)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'batch_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'account_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $state = $request->get('state') ?? 'overdue';
        $from = $this->date($request, 'from');
        $to = $this->date($request, 'to');
        $today = CarbonImmutable::today()->toDateString();
        $dateColumn = $state === 'paid' ? 'paid_on' : 'due_date';

        $query = Recovery::query()
            ->with(['student:id,name,father_name,mobile', 'batch:id,title', 'account:id,title'])
            ->when($state === 'paid', fn ($builder) => $builder->where('is_paid', 1))
            ->when(in_array($state, ['overdue', 'due', 'unpaid'], true), fn ($builder) => $builder->where('is_paid', 0))
            ->when($state === 'overdue', fn ($builder) => $builder->where('due_date', '<', $today))
            ->when($state === 'due', fn ($builder) => $builder->where('due_date', '>=', $today))
            ->when($from, fn ($builder) => $builder->where($dateColumn, '>=', $from->toDateString()))
            ->when($to, fn ($builder) => $builder->where($dateColumn, '<=', $to->toDateString()))
            ->when($request->get('batch_id'), fn ($builder, $batchId) => $builder->where('batch_id', $batchId))
            ->when($request->get('student_id'), fn ($builder, $studentId) => $builder->where('student_id', $studentId))
            ->when($request->get('account_id'), fn ($builder, $accountId) => $builder->where('account_id', $accountId));

        $count = (clone $query)->count();
        $total = (float) (clone $query)->sum('amount');

        $recoveries = $query
            ->orderBy($dateColumn, $state === 'paid' ? 'desc' : 'asc')
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json([
            'state' => $state,
            'matching_count' => $count,
            'matching_total_amount' => $total,
            'returned' => $recoveries->count(),
            'recoveries' => $recoveries->map(fn (Recovery $recovery): array => RecoveryPresenter::summary($recovery))->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'state' => $schema->string()->enum(self::STATES)->description('Defaults to overdue.'),
            'from' => $schema->string()->format('date')->description('Range start (YYYY-MM-DD).'),
            'to' => $schema->string()->format('date')->description('Range end (YYYY-MM-DD).'),
            'batch_id' => $schema->integer(),
            'student_id' => $schema->integer(),
            'account_id' => $schema->integer()->description('Payment account (only meaningful for paid).'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum rows listed (default 50). Totals always cover every match.'),
        ];
    }
}
