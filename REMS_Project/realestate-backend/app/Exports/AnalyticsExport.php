<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AnalyticsExport implements FromArray, WithHeadings
{
    protected $report;

    public function __construct(array $report)
    {
        $this->report = $report;
    }

    public function headings(): array
    {
        return [
            ['Dataset', $this->report['dataset_label']],
            ['Metric', $this->report['metric_label']],
            ['Period', $this->report['start_date'] . ' to ' . $this->report['end_date']],
            ['Total Records', $this->report['record_count']],
            ['Total Value', $this->report['total_value']],
            [], // Empty row for spacing
            ['Date', 'Value'] // Header for the series data
        ];
    }

    public function array(): array
    {
        $data = [];
        foreach ($this->report['series'] as $point) {
            $data[] = [$point['date'], $point['value']];
        }
        return $data;
    }
}
