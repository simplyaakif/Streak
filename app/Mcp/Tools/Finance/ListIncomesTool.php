<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Income;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List non-fee income (fines, evaluations, misc, etc.) received in a date range (default: current month), with totals per type. Fee collections are in list-recoveries.')]
class ListIncomesTool extends PortalTool
{
    public function permission(): string
    {
        return 'income_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $from = $this->date($request, 'from', CarbonImmutable::today()->startOfMonth());
        $to = $this->date($request, 'to', CarbonImmutable::today()->endOfMonth());

        $incomes = Income::query()
            ->with(['account:id,title', 'user:id,name'])
            ->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('paid_on')
            ->get();

        return Response::json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'total' => (float) $incomes->sum('amount'),
            'by_type' => $incomes->groupBy('type')->map(fn ($items, $type): array => [
                'type' => Income::Types[$type] ?? 'Uncategorized',
                'total' => (float) $items->sum('amount'),
            ])->values()->all(),
            'incomes' => $incomes->take($this->limit($request, 50, 200))->map(fn (Income $income): array => [
                'id' => $income->id,
                'type' => Income::Types[$income->type] ?? null,
                'amount' => (float) $income->amount,
                'paid_on' => $income->paid_on,
                'paid_by' => $income->paid_by,
                'account' => $income->account?->title,
                'recorded_by' => $income->user?->name,
                'remarks' => $income->remarks,
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->format('date')->description('Defaults to the start of this month.'),
            'to' => $schema->string()->format('date')->description('Defaults to the end of this month.'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum rows listed (default 50).'),
        ];
    }
}
