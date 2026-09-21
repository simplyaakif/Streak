<?php

namespace App\Filament\Pages;

use App\Support\Reports\AgingReport;
use Carbon\Carbon;
use Filament\Pages\Page;

class AgingReportPage extends Page
{
    protected string $view = 'filament.pages.aging-report';

    protected static ?string $navigationLabel = 'AP / AR Aging';

    protected static ?string $title = 'AP / AR Aging';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clock';

    protected static string | \UnitEnum | null $navigationGroup = 'Reports';

    protected static ?string $slug = 'reports/aging';

    public string $asOf;

    public function mount(): void
    {
        $this->asOf = now()->toDateString();
    }

    public function getReport(): AgingReport
    {
        return new AgingReport(Carbon::parse($this->asOf)->endOfDay());
    }
}
