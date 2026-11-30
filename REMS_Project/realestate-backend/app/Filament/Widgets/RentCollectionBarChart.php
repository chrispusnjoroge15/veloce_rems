<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Facades\Schema;

class RentCollectionBarChart extends ChartWidget
{
    protected static ?string $heading = 'Monthly Rent Collected (Bar)';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $points = collect();
        if (class_exists(\App\Models\Payment::class) && Schema::hasTable('payments')) {
            $col = Schema::hasColumn('payments', 'amount')
                ? 'amount'
                : (Schema::hasColumn('payments', 'paid_amount') ? 'paid_amount' : null);

            if ($col) {
                $points = Trend::query(\App\Models\Payment::query())
                    ->between(start: now()->startOfYear(), end: now()->endOfYear())
                    ->perMonth()
                    ->sum($col);
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Monthly Total',
                    'data' => $points->map(fn (TrendValue $v) => (float) $v->aggregate)->toArray(),
                ],
            ],
            'labels' => $points->map(fn (TrendValue $v) => $v->date)->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
