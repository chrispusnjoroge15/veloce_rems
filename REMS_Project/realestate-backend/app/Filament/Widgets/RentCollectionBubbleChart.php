<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

class RentCollectionBubbleChart extends ChartWidget
{
    protected static ?string $heading = 'Payment Volume vs Value (Bubble)';
    protected static ?int $sort = 8;

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Monthly Clusters',
                    'data' => [
                        ['x' => 1, 'y' => 12000, 'r' => 10],
                        ['x' => 2, 'y' => 18500, 'r' => 14],
                        ['x' => 3, 'y' => 15000, 'r' => 12],
                    ],
                ],
            ],
        ];
    }

    protected function getType(): string { return 'bubble'; }
}
