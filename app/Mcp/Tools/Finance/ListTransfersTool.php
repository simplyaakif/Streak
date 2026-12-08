<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Transfer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List money transfers between accounts (newest first), optionally for one account and/or a date range.')]
class ListTransfersTool extends PortalTool
{
    public function permission(): string
    {
        return 'finance_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'account_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $transfers = Transfer::query()
            ->with(['fromAccount:id,title', 'toAccount:id,title', 'createdBy:id,name'])
            ->when($request->get('account_id'), fn ($builder, $accountId) => $builder->where(fn ($inner) => $inner
                ->where('from_account_id', $accountId)
                ->orWhere('to_account_id', $accountId)))
            ->when($this->date($request, 'from'), fn ($builder, $from) => $builder->whereDate('transferred_on', '>=', $from))
            ->when($this->date($request, 'to'), fn ($builder, $to) => $builder->whereDate('transferred_on', '<=', $to))
            ->orderByDesc('transferred_on')
            ->orderByDesc('id')
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json($transfers->map(fn (Transfer $transfer): array => [
            'id' => $transfer->id,
            'transferred_on' => $transfer->transferred_on?->toDateString(),
            'from_account' => $transfer->fromAccount?->title,
            'to_account' => $transfer->toAccount?->title,
            'amount' => (float) $transfer->amount,
            'note' => $transfer->note,
            'recorded_by' => $transfer->createdBy?->name,
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->integer()->description('Only transfers into or out of this account.'),
            'from' => $schema->string()->format('date')->description('Start date (YYYY-MM-DD).'),
            'to' => $schema->string()->format('date')->description('End date (YYYY-MM-DD).'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
