<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Schema;

class PaymentScatterChart extends ChartWidget
{
    protected static ?string $heading = 'Transaction Distribution (Scatter)';
    protected static ?int $sort = 9;

    protected function getData(): array
    {
        $points = [];
        if (class_exists(\App\Models\Payment::class) && Schema::hasTable('payments')) {
            $col = Schema::hasColumn('payments', 'amount')
                ? 'amount'
                : (Schema::hasColumn('payments', 'paid_amount') ? 'paid_amount' : null);

            if ($col) {
                $rows = \App\Models\Payment::query()->latest('id')->take(25)->pluck($col);
                foreach ($rows as $idx => $val) {
                    $points[] = ['x' => $idx + 1, 'y' => (float) $val];
                }
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Recent Payments',
                    'data' => $points,
                ],
            ],
        ];
    }

    protected function getType(): string { return 'scatter'; }
}
