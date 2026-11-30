<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OccupancyDoughnutChart extends ChartWidget
{
    protected static ?string $heading = 'Unit / Property Status (Doughnut)';
    protected static ?int $sort = 4;

    protected function getData(): array
    {
        $labels = ['Occupied', 'Vacant', 'Maintenance'];
        $counts = [0, 0, 0];

        if (class_exists(\App\Models\Property::class) && Schema::hasTable('properties') && Schema::hasColumn('properties', 'status')) {
            $rows = \App\Models\Property::query()
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status');

            $labels = $rows->keys()->map(fn ($k) => (string) ($k ?: 'Unspecified'))->toArray();
            $counts = $rows->values()->map(fn ($v) => (int) $v)->toArray();
        }

        return [
            'datasets' => [['label' => 'Units', 'data' => $counts]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string { return 'doughnut'; }
}
