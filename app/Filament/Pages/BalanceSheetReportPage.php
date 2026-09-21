<?php

namespace App\Filament\Pages;

use App\Support\Reports\BalanceSheetReport;
use Carbon\Carbon;
use Filament\Pages\Page;

class BalanceSheetReportPage extends Page
{
    protected string $view = 'filament.pages.balance-sheet-report';

    protected static ?string $navigationLabel = 'Balance Sheet';

    protected static ?string $title = 'Balance Sheet';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-scale';

    protected static string | \UnitEnum | null $navigationGroup = 'Reports';

    protected static ?string $slug = 'reports/balance-sheet';

    public string $asOf;

    public function mount(): void
    {
        $this->asOf = now()->toDateString();
    }

    public function getReport(): BalanceSheetReport
    {
        return new BalanceSheetReport(Carbon::parse($this->asOf)->endOfDay());
    }
}
