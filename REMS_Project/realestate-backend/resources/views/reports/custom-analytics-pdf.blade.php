<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; }
        .summary-box { border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; background: #f9f9f9; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { border: 1px solid #999; padding: 8px; text-align: left; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $report['dataset_label'] }} Report</h1>
        <p>Period: {{ $report['start_date'] }} to {{ $report['end_date'] }}</p>
    </div>

    <div class="summary-box">
        <h3>Summary</h3>
        <p><strong>Metric:</strong> {{ $report['metric_label'] }}</p>
        <p><strong>Property Filter:</strong> {{ $report['property_label'] }}</p>
        <p><strong>Total Records:</strong> {{ $report['record_count'] }}</p>
        <p><strong>Total Value:</strong> {{ number_format($report['total_value'], 2) }}</p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th class="text-right">{{ $report['metric_label'] }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['series'] as $point)
                <tr>
                    <td>{{ $point['date'] }}</td>
                    <td class="text-right">{{ number_format($point['value'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
