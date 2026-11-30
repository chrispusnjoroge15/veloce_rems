<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

class PropertyScoresRadarChart extends ChartWidget
{
    protected static ?string $heading = 'Operations Benchmark (Radar)';
    protected static ?int $sort = 7;

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Current Score',
                    'data' => [80, 75, 90, 70, 85],
                ],
            ],
            'labels' => ['Occupancy', 'Collection Rate', 'Lease Renewals', 'Maintenance SLA', 'On-Time Payments'],
        ];
    }

    protected function getType(): string { return 'radar'; }
}
