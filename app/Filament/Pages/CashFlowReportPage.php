<?php

namespace App\Filament\Pages;

use App\Support\Reports\CashFlowReport;
use Carbon\Carbon;
use Filament\Pages\Page;

class CashFlowReportPage extends Page
{
    protected string $view = 'filament.pages.cash-flow-report';

    protected static ?string $navigationLabel = 'Cash Flow';

    protected static ?string $title = 'Cash Flow';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static string | \UnitEnum | null $navigationGroup = 'Reports';

    protected static ?string $slug = 'reports/cash-flow';

    public string $from;

    public string $to;

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->endOfMonth()->toDateString();
    }

    public function getReport(): CashFlowReport
    {
        return new CashFlowReport(
            Carbon::parse($this->from)->startOfDay(),
            Carbon::parse($this->to)->endOfDay(),
        );
    }
}
