<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\PortalTool;
use App\Models\Recovery;
use App\Support\Reports\AgingReport;
use App\Support\Reports\BalanceSheetReport;
use App\Support\Reports\CashFlowReport;
use App\Support\Reports\ProfitAndLossReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Run a financial report from the ledger. profit_and_loss and cash_flow use from/to (default: current month). balance_sheet and aging use as_of (default: today). collections shows fee collected per account and per batch for from/to.')]
class GetFinancialReportTool extends PortalTool
{
    private const REPORTS = ['profit_and_loss', 'balance_sheet', 'cash_flow', 'aging', 'collections'];

    public function permission(): string
    {
        return 'finance_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'report' => ['required', 'in:'.implode(',', self::REPORTS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'as_of' => ['nullable', 'date'],
        ]);

        $from = $this->date($request, 'from', CarbonImmutable::today()->startOfMonth())->startOfDay();
        $to = $this->date($request, 'to', CarbonImmutable::today()->endOfMonth())->endOfDay();
        $asOf = $this->date($request, 'as_of', CarbonImmutable::today());

        $data = match ($request->get('report')) {
            'profit_and_loss' => $this->profitAndLoss(new ProfitAndLossReport($from, $to)),
            'balance_sheet' => $this->balanceSheet(new BalanceSheetReport($asOf)),
            'cash_flow' => $this->cashFlow(new CashFlowReport($from, $to)),
            'aging' => $this->aging(new AgingReport($asOf)),
            'collections' => $this->collections($from, $to),
        };

        return Response::json(['report' => $request->get('report'), ...$data]);
    }

    /**
     * @return array<string, mixed>
     */
    private function profitAndLoss(ProfitAndLossReport $report): array
    {
        return [
            'from' => $report->from->toDateString(),
            'to' => $report->to->toDateString(),
            'income' => $report->incomeByType()->all(),
            'expenses' => $report->expenseByType()->values()->all(),
            'total_income' => $report->totalIncome(),
            'total_expense' => $report->totalExpense(),
            'net_profit' => $report->netProfit(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function balanceSheet(BalanceSheetReport $report): array
    {
        return [
            'as_of' => $report->asOf->toDateString(),
            'accounts' => $report->accountBalances()->map(fn (array $row): array => [
                'account' => $row['account']->title,
                'balance' => $row['balance'],
            ])->all(),
            'total_cash' => $report->totalCash(),
            'accounts_receivable' => $report->accountsReceivable(),
            'accounts_payable' => $report->accountsPayable(),
            'total_assets' => $report->totalAssets(),
            'total_liabilities' => $report->totalLiabilities(),
            'net_position' => $report->netPosition(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cashFlow(CashFlowReport $report): array
    {
        return [
            'from' => $report->from->toDateString(),
            'to' => $report->to->toDateString(),
            'accounts' => $report->rows()->map(fn (array $row): array => [
                'account' => $row['account']->title,
                'opening' => $row['opening'],
                'in' => $row['in'],
                'out' => $row['out'],
                'closing' => $row['closing'],
            ])->all(),
            'total_opening' => $report->totalOpening(),
            'total_in' => $report->totalIn(),
            'total_out' => $report->totalOut(),
            'total_closing' => $report->totalClosing(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function aging(AgingReport $report): array
    {
        return [
            'as_of' => $report->asOf->toDateString(),
            'receivables_unpaid_fees' => $report->receivables()->values()->all(),
            'payables_unpaid_expenses' => $report->payables()->values()->all(),
            'total_receivables' => $report->totalReceivables(),
            'total_payables' => $report->totalPayables(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function collections(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $recoveries = Recovery::query()
            ->with(['account:id,title', 'batch:id,title'])
            ->where('is_paid', 1)
            ->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])
            ->get(['id', 'amount', 'account_id', 'batch_id']);

        $group = fn (string $relation) => $recoveries
            ->groupBy(fn (Recovery $recovery): string => $recovery->{$relation}?->title ?? 'Unassigned')
            ->map(fn ($items, string $title): array => ['title' => $title, 'total' => (float) $items->sum('amount'), 'count' => $items->count()])
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'total' => (float) $recoveries->sum('amount'),
            'by_account' => $group('account'),
            'by_batch' => $group('batch'),
        ];
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'report' => $schema->string()->enum(self::REPORTS)->required(),
            'from' => $schema->string()->format('date')->description('Period start (YYYY-MM-DD).'),
            'to' => $schema->string()->format('date')->description('Period end (YYYY-MM-DD).'),
            'as_of' => $schema->string()->format('date')->description('Snapshot date for balance_sheet and aging (YYYY-MM-DD).'),
        ];
    }
}
