<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantMixPieChart extends ChartWidget
{
    protected static ?string $heading = 'Tenant Distribution (Pie)';
    protected static ?int $sort = 5;

    protected function getData(): array
    {
        $labels = ['Residential', 'Commercial'];
        $counts = [0, 0];

        if (class_exists(\App\Models\Property::class) && Schema::hasTable('properties') && Schema::hasColumn('properties', 'type')) {
            $rows = \App\Models\Property::query()
                ->select('type', DB::raw('count(*) as total'))
                ->groupBy('type')
                ->pluck('total', 'type');

            $labels = $rows->keys()->map(fn ($k) => (string) ($k ?: 'General'))->toArray();
            $counts = $rows->values()->map(fn ($v) => (int) $v)->toArray();
        }

        return [
            'datasets' => [['label' => 'Properties', 'data' => $counts]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string { return 'pie'; }
}
