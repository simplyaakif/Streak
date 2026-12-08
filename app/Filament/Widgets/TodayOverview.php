<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ExpenseResource;
use App\Filament\Resources\QueryResource;
use App\Filament\Resources\RecoveryResource;
use App\Filament\Resources\StudentResource;
use App\Support\Reports\DashboardSummary;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Today';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $summary = DashboardSummary::today();
        $day = $summary->forDay();
        $today = $summary->day->toDateString();
        $todayRange = ['from' => $today, 'until' => $today];

        return [
            Stat::make('New queries', number_format($day['new_queries']))
                ->icon('heroicon-o-user-plus')
                ->url(QueryResource::getUrl('index', ['filters' => ['created_at' => $todayRange]])),
            Stat::make('New admissions', number_format($day['new_admissions']))
                ->icon('heroicon-o-academic-cap')
                ->url(StudentResource::getUrl('index', ['filters' => ['created_at' => $todayRange]])),
            Stat::make('Fee collected', self::money($day['collections']['total']))
                ->description('Admission '.self::money($day['collections']['admission_fees']).' · Installments '.self::money($day['collections']['installments']))
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->url(RecoveryResource::getUrl('index', ['filters' => ['is_paid' => ['value' => true], 'paid_on' => $todayRange]])),
            Stat::make('Expenses', self::money($day['expenses']))
                ->icon('heroicon-o-receipt-percent')
                ->color('danger')
                ->url(ExpenseResource::getUrl('index')),
        ];
    }

    public static function money(float $amount): string
    {
        return 'Rs '.number_format($amount);
    }
}
