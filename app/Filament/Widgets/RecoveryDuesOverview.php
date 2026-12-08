<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\RecoveryResource;
use App\Support\Reports\DashboardSummary;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RecoveryDuesOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Fee dues';

    protected ?string $description = 'Unpaid recoveries, excluding special batches.';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $summary = DashboardSummary::today();
        $dues = $summary->recoveryDues();
        $today = $summary->day->toDateString();
        $monthEnd = $summary->day->endOfMonth()->toDateString();
        $unpaid = ['is_paid' => ['value' => false]];

        return [
            Stat::make('Overdue', TodayOverview::money($dues['overdue']))
                ->color('danger')
                ->icon('heroicon-o-exclamation-triangle')
                ->url(RecoveryResource::getUrl('index', ['filters' => [...$unpaid, 'overdue' => ['isActive' => true]]])),
            Stat::make('Due today', TodayOverview::money($dues['due_today']))
                ->color('warning')
                ->url(RecoveryResource::getUrl('index', ['filters' => [...$unpaid, 'due_date' => ['from' => $today, 'until' => $today]]])),
            Stat::make('Due this month', TodayOverview::money($dues['due_this_month']))
                ->description('From today to month end')
                ->url(RecoveryResource::getUrl('index', ['filters' => [...$unpaid, 'due_date' => ['from' => $today, 'until' => $monthEnd]]])),
            Stat::make('Upcoming', TodayOverview::money($dues['upcoming']))
                ->description('After this month')
                ->color('gray'),
        ];
    }
}
