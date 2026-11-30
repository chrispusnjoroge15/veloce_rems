<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Schema;

class PortfolioPolarChart extends ChartWidget
{
    protected static ?string $heading = 'Portfolio Breakdown (Polar Area)';
    protected static ?int $sort = 6;

    protected function getData(): array
    {
        $properties = (class_exists(\App\Models\Property::class) && Schema::hasTable('properties')) ? \App\Models\Property::query()->count() : 0;
        $leases = (class_exists(\App\Models\Lease::class) && Schema::hasTable('leases')) ? \App\Models\Lease::query()->count() : 0;
        $tenants = (class_exists(\App\Models\Tenant::class) && Schema::hasTable('tenants')) ? \App\Models\Tenant::query()->count() : 0;
        $payments = (class_exists(\App\Models\Payment::class) && Schema::hasTable('payments')) ? \App\Models\Payment::query()->count() : 0;

        return [
            'datasets' => [['label' => 'Records', 'data' => [$properties, $leases, $tenants, $payments]]],
            'labels' => ['Properties', 'Leases', 'Tenants', 'Payments'],
        ];
    }

    protected function getType(): string { return 'polarArea'; }
}
