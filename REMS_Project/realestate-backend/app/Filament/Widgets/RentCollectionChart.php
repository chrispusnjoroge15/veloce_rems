<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Facades\Schema;

class RentCollectionChart extends ChartWidget
{
    protected static ?string $heading = 'Rent Collection Trend (Line)';

    protected static ?int $sort = 2;

    public ?string $filter = 'year';

    protected function getFilters(): ?array
    {
        return [
            '30d' => 'Last 30 Days',
            '6m' => 'Last 6 Months',
            'year' => 'This Year',
        ];
    }

    protected function getData(): array
    {
        $start = match ($this->filter) {
            '30d' => now()->subDays(29)->startOfDay(),
            '6m' => now()->subMonths(5)->startOfMonth(),
            default => now()->startOfYear(),
        };
        $end = now()->endOfDay();

        $points = collect();
        if (class_exists(\App\Models\Payment::class) && Schema::hasTable('payments')) {
            $col = Schema::hasColumn('payments', 'amount')
                ? 'amount'
                : (Schema::hasColumn('payments', 'paid_amount') ? 'paid_amount' : null);

            if ($col) {
                $query = Trend::query(\App\Models\Payment::query())->between(start: $start, end: $end);
                $points = $this->filter === '30d' ? $query->perDay()->sum($col) : $query->perMonth()->sum($col);
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Rent Collected',
                    'data' => $points->map(fn (TrendValue $v) => (float) $v->aggregate)->toArray(),
                ],
            ],
            'labels' => $points->map(fn (TrendValue $v) => $v->date)->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
