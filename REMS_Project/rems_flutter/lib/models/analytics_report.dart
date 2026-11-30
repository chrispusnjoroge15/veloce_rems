class AnalyticsSeriesPoint {
  const AnalyticsSeriesPoint({
    required this.date,
    required this.value,
  });

  final String date;
  final double value;

  factory AnalyticsSeriesPoint.fromMap(Map raw) {
    final rawVal = raw['value'];
    final numVal = rawVal is num
        ? rawVal.toDouble()
        : double.tryParse((rawVal ?? '0').toString()) ?? 0.0;
    return AnalyticsSeriesPoint(
      date: (raw['date'] ?? '').toString(),
      value: numVal,
    );
  }
}

class AnalyticsReport {
  const AnalyticsReport({
    required this.datasetLabel,
    required this.metricLabel,
    required this.interval,
    required this.startDate,
    required this.endDate,
    required this.recordCount,
    required this.totalValue,
    required this.series,
  });

  final String datasetLabel;
  final String metricLabel;
  final String interval;
  final String startDate;
  final String endDate;
  final int recordCount;
  final double totalValue;
  final List series;

  factory AnalyticsReport.fromResponseBody(Map body) {
    final data = body['data'] is Map ? (body['data'] as Map) : body;

    final rawCount = data['record_count'];
    final parsedCount = rawCount is int
        ? rawCount
        : int.tryParse((rawCount ?? '0').toString()) ?? 0;

    final rawTotal = data['total_value'];
    final parsedTotal = rawTotal is num
        ? rawTotal.toDouble()
        : double.tryParse((rawTotal ?? '0').toString()) ?? 0.0;

    final points = <AnalyticsSeriesPoint>[];
    if (data['series'] is List) {
      for (final item in (data['series'] as List)) {
        if (item is Map) {
          points.add(AnalyticsSeriesPoint.fromMap(item));
        }
      }
    }

    return AnalyticsReport(
      datasetLabel: (data['dataset_label'] ?? 'Report').toString(),
      metricLabel: (data['metric_label'] ?? 'Metric').toString(),
      interval: (data['interval'] ?? 'month').toString(),
      startDate: (data['start_date'] ?? '').toString(),
      endDate: (data['end_date'] ?? '').toString(),
      recordCount: parsedCount,
      totalValue: parsedTotal,
      series: points,
    );
  }
}