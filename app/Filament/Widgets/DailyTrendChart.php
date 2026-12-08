<?php

namespace App\Filament\Widgets;

use App\Support\Reports\DashboardSummary;
use Filament\Widgets\ChartWidget;

class DailyTrendChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Daily fee collection this month';

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $trend = DashboardSummary::today()->dailyTrend();

        return [
            'datasets' => [
                [
                    'label' => 'Fee collected (Rs)',
                    'data' => $trend['collections'],
                ],
            ],
            'labels' => $trend['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
