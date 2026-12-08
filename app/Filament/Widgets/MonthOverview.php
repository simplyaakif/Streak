<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ExpenseResource;
use App\Filament\Resources\QueryResource;
use App\Filament\Resources\RecoveryResource;
use App\Filament\Resources\StudentResource;
use App\Support\Reports\DashboardSummary;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MonthOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $summary = DashboardSummary::today();
        $month = $summary->forMonth();
        $trend = $summary->dailyTrend();
        $range = ['from' => $month['from'], 'until' => $month['to']];

        return [
            Stat::make('Queries this month', number_format($month['new_queries']))
                ->chart($trend['queries'])
                ->url(QueryResource::getUrl('index', ['filters' => ['created_at' => $range]])),
            Stat::make('Admissions this month', number_format($month['new_admissions']))
                ->chart($trend['admissions'])
                ->color('info')
                ->url(StudentResource::getUrl('index', ['filters' => ['created_at' => $range]])),
            Stat::make('Fee collected this month', TodayOverview::money($month['collections']['total']))
                ->description('Ace '.TodayOverview::money($month['collections']['ace_batches']).' · Individual '.TodayOverview::money($month['collections']['individual_batches']))
                ->chart($trend['collections'])
                ->color('success')
                ->url(RecoveryResource::getUrl('index', ['filters' => ['is_paid' => ['value' => true], 'paid_on' => $range]])),
            Stat::make('Expenses this month', TodayOverview::money($month['expenses']))
                ->color('danger')
                ->url(ExpenseResource::getUrl('index')),
        ];
    }

    protected function getHeading(): ?string
    {
        return now()->format('F Y');
    }
}
