<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List expenses with type, vendor, account and paid status. Paid expenses are filtered by payment date, unpaid ones by due date (default range: current month). Includes totals per type.')]
class ListExpensesTool extends PortalTool
{
    public function permission(): string
    {
        return 'expense_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'paid' => ['nullable', 'boolean'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'type' => ['nullable', 'in:'.implode(',', array_keys(Expense::types))],
            'vendor_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $paid = $request->get('paid') === null ? true : filter_var($request->get('paid'), FILTER_VALIDATE_BOOLEAN);
        $dateColumn = $paid ? 'paid_on' : 'due_date';
        $from = $this->date($request, 'from', CarbonImmutable::today()->startOfMonth());
        $to = $this->date($request, 'to', CarbonImmutable::today()->endOfMonth());

        $query = Expense::query()
            ->with(['vendor:id,name', 'account:id,title', 'employee:id,name'])
            ->where('is_paid', $paid)
            ->whereBetween($dateColumn, [$from->toDateString(), $to->toDateString()])
            ->when($request->get('type') !== null, fn ($builder) => $builder->where('type', $request->get('type')))
            ->when($request->get('vendor_id'), fn ($builder, $vendorId) => $builder->where('vendor_id', $vendorId));

        $all = (clone $query)->get(['type', 'amount']);
        $expenses = $query->orderByDesc($dateColumn)->limit($this->limit($request, 50, 200))->get();

        return Response::json([
            'paid' => $paid,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'total' => (float) $all->sum('amount'),
            'by_type' => $all->groupBy('type')->map(fn ($items, $type): array => [
                'type' => Expense::types[$type] ?? 'Uncategorized',
                'total' => (float) $items->sum('amount'),
            ])->values()->all(),
            'expenses' => $expenses->map(fn (Expense $expense): array => [
                'id' => $expense->id,
                'type' => Expense::types[$expense->type] ?? null,
                'amount' => (float) $expense->amount,
                'paid_on' => $expense->paid_on,
                'due_date' => $expense->due_date,
                'paid_to' => $expense->paid_to,
                'vendor' => $expense->vendor?->name,
                'paid_by' => $expense->employee?->name,
                'account' => $expense->account?->title,
            ])->all(),
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'paid' => $schema->boolean()->description('true = paid expenses (default), false = unpaid bills.'),
            'from' => $schema->string()->format('date')->description('Defaults to the start of this month.'),
            'to' => $schema->string()->format('date')->description('Defaults to the end of this month.'),
            'type' => $schema->string()->enum(array_map('strval', array_keys(Expense::types)))->description(collect(Expense::types)->map(fn ($label, $key) => "{$key}={$label}")->implode(', ')),
            'vendor_id' => $schema->integer(),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum rows listed (default 50).'),
        ];
    }
}
