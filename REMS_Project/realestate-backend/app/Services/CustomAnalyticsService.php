<?php

namespace App\Services;

use Carbon\Carbon;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class CustomAnalyticsService
{
    public const DATASETS = [
        'payments' => [
            'label' => 'Rent & Payments',
            'model' => \App\Models\Payment::class,
            'table' => 'payments',
            'numeric_columns' => ['amount', 'paid_amount', 'balance'],
            'property_columns' => ['property_id', 'unit_id', 'lease_id'],
            'status_columns' => ['status', 'payment_status'],
        ],
        'leases' => [
            'label' => 'Leases',
            'model' => \App\Models\Lease::class,
            'table' => 'leases',
            'numeric_columns' => ['rent_amount', 'deposit_amount', 'amount'],
            'property_columns' => ['property_id', 'unit_id'],
            'status_columns' => ['status', 'lease_status'],
        ],
        'properties' => [
            'label' => 'Properties / Units',
            'model' => \App\Models\Property::class,
            'table' => 'properties',
            'numeric_columns' => ['rent_amount', 'price', 'units_count'],
            'property_columns' => ['id', 'parent_id'],
            'status_columns' => ['status', 'occupancy_status'],
        ],
    ];

    public function getPropertyOptions(string $datasetKey = 'payments'): array
    {
        $options = ['all' => 'All Properties'];

        if (class_exists(\App\Models\Property::class) && Schema::hasTable('properties')) {
            $labelCol = Schema::hasColumn('properties', 'name')
                ? 'name'
                : (Schema::hasColumn('properties', 'title') ? 'title' : null);

            if ($labelCol) {
                $props = \App\Models\Property::query()->orderBy($labelCol)->pluck($labelCol, 'id');
                foreach ($props as $id => $name) {
                    $options[(string) $id] = (string) $name;
                }
            }
        }

        return $options;
    }

    public function getStatusOptions(string $datasetKey = 'payments'): array
    {
        $options = ['all' => 'All Statuses'];
        $cfg = self::DATASETS[$datasetKey] ?? self::DATASETS['payments'];

        if (class_exists($cfg['model']) && Schema::hasTable($cfg['table'])) {
            $statusCol = $this->resolveColumn($cfg['table'], $cfg['status_columns']);
            if ($statusCol) {
                $statuses = ($cfg['model'])::query()
                    ->whereNotNull($statusCol)
                    ->where($statusCol, '!=', '')
                    ->distinct()
                    ->pluck($statusCol);

                foreach ($statuses as $st) {
                    $options[(string) $st] = ucfirst(str_replace('_', ' ', (string) $st));
                }
            }
        }

        return $options;
    }

    public function getAllowedMetrics(string $datasetKey): array
    {
        $cfg = self::DATASETS[$datasetKey] ?? null;
        if (! $cfg || ! class_exists($cfg['model']) || ! Schema::hasTable($cfg['table'])) {
            return ['count' => 'Record Count'];
        }

        $metrics = ['count' => 'Record Count'];
        foreach ($cfg['numeric_columns'] as $col) {
            if (Schema::hasColumn($cfg['table'], $col)) {
                $label = str_replace('_', ' ', ucfirst($col));
                $metrics["sum:{$col}"] = "Sum of {$label}";
                $metrics["avg:{$col}"] = "Average of {$label}";
            }
        }

        return $metrics;
    }

    public function runReport(array $params): array
    {
        $datasetKey = array_key_exists($params['dataset'] ?? '', self::DATASETS)
            ? $params['dataset']
            : 'payments';

        $cfg = self::DATASETS[$datasetKey];
        $allowedMetrics = $this->getAllowedMetrics($datasetKey);
        $metricKey = array_key_exists($params['metric'] ?? '', $allowedMetrics)
            ? $params['metric']
            : 'count';

        $start = Carbon::parse($params['start_date'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $end = Carbon::parse($params['end_date'] ?? now()->endOfDay()->toDateString())->endOfDay();
        $interval = in_array($params['interval'] ?? 'day', ['day', 'month'], true)
            ? $params['interval']
            : 'day';

        $propertyFilter = (string) ($params['property_id'] ?? 'all');
        $statusFilter = (string) ($params['status'] ?? 'all');

        $propertyOptions = $this->getPropertyOptions($datasetKey);
        $statusOptions = $this->getStatusOptions($datasetKey);

        $series = collect();
        $totalValue = 0.0;
        $recordCount = 0;

        if (class_exists($cfg['model']) && Schema::hasTable($cfg['table'])) {
            // OPTIMIZED: Removed Schema::hasColumn checks from inside the closure loop
            $applyFilters = function (Builder $query) use ($cfg, $start, $end, $propertyFilter, $statusFilter): Builder {
                $query->whereBetween($cfg['table'] . '.created_at', [$start, $end]);

                if ($propertyFilter !== '' && $propertyFilter !== 'all') {
                    $propCol = $this->resolveColumn($cfg['table'], $cfg['property_columns']);
                    if ($propCol) {
                        $query->where($cfg['table'] . '.' . $propCol, $propertyFilter);
                    }
                }

                if ($statusFilter !== '' && $statusFilter !== 'all') {
                    $statusCol = $this->resolveColumn($cfg['table'], $cfg['status_columns']);
                    if ($statusCol) {
                        $query->where($cfg['table'] . '.' . $statusCol, $statusFilter);
                    }
                }

                return $query;
            };

            $filteredQuery = $applyFilters(($cfg['model'])::query());
            $recordCount = (clone $filteredQuery)->count();

            $trend = Trend::query($applyFilters(($cfg['model'])::query()))
                ->between(start: $start, end: $end);
            $trend = $interval === 'month' ? $trend->perMonth() : $trend->perDay();

            if ($metricKey === 'count') {
                $points = $trend->count();
            } else {
                [$agg, $col] = explode(':', $metricKey, 2);
                $points = $agg === 'avg' ? $trend->average($col) : $trend->sum($col);
            }

            $series = $points->map(fn (TrendValue $v) => [
                'date' => $v->date,
                'value' => (float) $v->aggregate,
            ]);

            $totalValue = $metricKey === 'count'
                ? (float) $recordCount
                : (float) $series->sum('value');
        }

        return [
            'dataset_key' => $datasetKey,
            'dataset_label' => $cfg['label'],
            'metric_key' => $metricKey,
            'metric_label' => $allowedMetrics[$metricKey] ?? $metricKey,
            'property_id' => $propertyFilter,
            'property_label' => $propertyOptions[$propertyFilter] ?? 'All Properties',
            'status' => $statusFilter,
            'status_label' => $statusOptions[$statusFilter] ?? 'All Statuses',
            'interval' => $interval,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'record_count' => $recordCount,
            'total_value' => $totalValue,
            'series' => $series,
        ];
    }

    private function resolveColumn(string $table, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (Schema::hasColumn($table, $col)) {
                return $col;
            }
        }

        return null;
    }
}
