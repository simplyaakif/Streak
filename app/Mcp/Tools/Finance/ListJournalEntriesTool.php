<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List ledger (journal) entries with the account movements each one made. Entries come from fee payments, expenses, income, transfers and opening balances. Filter by account and/or date range.')]
class ListJournalEntriesTool extends PortalTool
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

        $entries = JournalEntry::query()
            ->with('lines.account:id,title')
            ->when($request->get('account_id'), fn ($builder, $accountId) => $builder->whereHas('lines', fn ($lines) => $lines->where('account_id', $accountId)))
            ->when($this->date($request, 'from'), fn ($builder, $from) => $builder->whereDate('entry_date', '>=', $from))
            ->when($this->date($request, 'to'), fn ($builder, $to) => $builder->whereDate('entry_date', '<=', $to))
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->limit($this->limit($request, 50, 200))
            ->get();

        return Response::json($entries->map(fn (JournalEntry $entry): array => [
            'id' => $entry->id,
            'entry_date' => $entry->entry_date?->toDateString(),
            'description' => $entry->description,
            'source' => $entry->sourceable_type ? class_basename($entry->sourceable_type) : 'Manual',
            'source_id' => $entry->sourceable_id,
            'movements' => $entry->lines->map(fn (JournalLine $line): array => [
                'account' => $line->account?->title,
                'amount' => (float) $line->amount,
            ])->all(),
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'account_id' => $schema->integer()->description('Only entries that moved this account.'),
            'from' => $schema->string()->format('date')->description('Start date (YYYY-MM-DD).'),
            'to' => $schema->string()->format('date')->description('End date (YYYY-MM-DD).'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Maximum results (default 50).'),
        ];
    }
}
