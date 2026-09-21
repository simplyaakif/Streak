<?php

namespace App\Filament\Pages;

use App\Support\Reports\ProfitAndLossReport;
use Carbon\Carbon;
use Filament\Pages\Page;

class ProfitAndLossReportPage extends Page
{
    protected string $view = 'filament.pages.profit-and-loss-report';

    protected static ?string $navigationLabel = 'Profit & Loss';

    protected static ?string $title = 'Profit & Loss';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static string | \UnitEnum | null $navigationGroup = 'Reports';

    protected static ?string $slug = 'reports/profit-and-loss';

    public string $from;

    public string $to;

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->endOfMonth()->toDateString();
    }

    public function getReport(): ProfitAndLossReport
    {
        return new ProfitAndLossReport(
            Carbon::parse($this->from)->startOfDay(),
            Carbon::parse($this->to)->endOfDay(),
        );
    }
}
