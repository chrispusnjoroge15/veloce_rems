<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Facades\Schema;

class ReqsOverviewStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalCollected = 0;
        $sparkline = [0, 0, 0, 0, 0, 0];

        if (class_exists(\App\Models\Payment::class) && Schema::hasTable('payments')) {
            $amountCol = Schema::hasColumn('payments', 'amount')
                ? 'amount'
                : (Schema::hasColumn('payments', 'paid_amount') ? 'paid_amount' : null);

            if ($amountCol) {
                $totalCollected = (float) \App\Models\Payment::query()->sum($amountCol);
                $trend = Trend::query(\App\Models\Payment::query())
                    ->between(start: now()->subMonths(5)->startOfMonth(), end: now()->endOfMonth())
                    ->perMonth()
                    ->sum($amountCol);

                $sparkline = $trend->map(fn (TrendValue $v) => (float) $v->aggregate)->toArray();
            }
        }

        $propertiesCount = (class_exists(\App\Models\Property::class) && Schema::hasTable('properties'))
            ? \App\Models\Property::query()->count()
            : 0;

        $activeLeasesCount = (class_exists(\App\Models\Lease::class) && Schema::hasTable('leases'))
            ? \App\Models\Lease::query()->count()
            : 0;

        $tenantsCount = (class_exists(\App\Models\Tenant::class) && Schema::hasTable('tenants'))
            ? \App\Models\Tenant::query()->count()
            : 0;

        return [
            Stat::make('Total Rent Collected', number_format($totalCollected, 2))
                ->description('Last 6 months trend')
                ->chart($sparkline)
                ->color('success'),
            Stat::make('Properties', number_format($propertiesCount))
                ->description('Portfolio inventory')
                ->color('primary'),
            Stat::make('Active Leases', number_format($activeLeasesCount))
                ->description('Agreements on record')
                ->color('info'),
            Stat::make('Tenants', number_format($tenantsCount))
                ->description('Registered occupants')
                ->color('warning'),
        ];
    }
}
