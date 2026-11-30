import 'dart:io';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';

class AnalyticsScreen extends StatefulWidget {
  const AnalyticsScreen({super.key});

  @override
  State<AnalyticsScreen> createState() => _AnalyticsScreenState();
}

class _AnalyticsScreenState extends State<AnalyticsScreen> {
  final RemsApi _api = RemsApi();
  String _dataset = 'payments';
  String _metric = 'sum:amount';
  String _interval = 'day';
  Map<String, dynamic>? _reportData;
  bool _isLoading = false;
  bool _isDownloading = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchAnalytics();
  }

  Future<void> _fetchAnalytics() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });
    try {
      final raw = await _api.getJson(
        '/api/analytics/custom',
        query: {
          'dataset': _dataset,
          'metric': _metric,
          'interval': _interval,
        },
      );
      final map = RemsApi.asMap(raw);
      if (mounted) {
        setState(() => _reportData = RemsApi.asMap(map['data'] ?? map));
      }
    } catch (e) {
      if (mounted) {
        setState(() => _errorMessage = e.toString());
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _downloadReport(String format) async {
    setState(() => _isDownloading = true);
    try {
      final bytes = await _api.getBytes(
        '/api/analytics/custom/export',
        query: {
          'dataset': _dataset,
          'metric': _metric,
          'interval': _interval,
          'format': format,
        },
      );
      final tempDir = await getTemporaryDirectory();
      final file = File('${tempDir.path}/rems_report_${DateTime.now().millisecondsSinceEpoch}.$format');
      await file.writeAsBytes(bytes);
      if (!await launchUrl(Uri.file(file.path))) {
        throw ApiException('Could not open exported file.');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Export error: $e')));
      }
    } finally {
      if (mounted) setState(() => _isDownloading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final data = _reportData;
    final series = data == null ? const [] : RemsApi.asMapList(data['series']);
    final recordCount = data == null ? 0 : RemsApi.parseInt(data['record_count']);
    final totalValue = data == null ? 0.0 : RemsApi.parseDouble(data['total_value']);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Analytics & Reports', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            if (_isDownloading)
              const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
            else
              PopupMenuButton<String>(
                icon: const Icon(Icons.download_rounded),
                tooltip: 'Download Report',
                onSelected: _downloadReport,
                itemBuilder: (_) => const [
                  PopupMenuItem(value: 'pdf', child: Text('Download PDF (.pdf)')),
                  PopupMenuItem(value: 'xlsx', child: Text('Download Excel (.xlsx)')),
                  PopupMenuItem(value: 'csv', child: Text('Download CSV (.csv)')),
                  PopupMenuItem(value: 'docx', child: Text('Download Word (.docx)')),
                ],
              ),
          ],
        ),
        const SizedBox(height: 14),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _dataset,
                    decoration: const InputDecoration(labelText: 'Dataset'),
                    items: const [
                      DropdownMenuItem(value: 'payments', child: Text('Payments')),
                      DropdownMenuItem(value: 'leases', child: Text('Leases')),
                      DropdownMenuItem(value: 'properties', child: Text('Properties')),
                    ],
                    onChanged: (val) {
                      if (val != null) {
                        setState(() => _dataset = val);
                        _fetchAnalytics();
                      }
                    },
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _metric,
                    decoration: const InputDecoration(labelText: 'Metric'),
                    items: const [
                      DropdownMenuItem(value: 'sum:amount', child: Text('Total Amount')),
                      DropdownMenuItem(value: 'count', child: Text('Record Count')),
                      DropdownMenuItem(value: 'avg:amount', child: Text('Average Amount')),
                    ],
                    onChanged: (val) {
                      if (val != null) {
                        setState(() => _metric = val);
                        _fetchAnalytics();
                      }
                    },
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _interval,
                    decoration: const InputDecoration(labelText: 'Interval'),
                    items: const [
                      DropdownMenuItem(value: 'day', child: Text('Daily')),
                      DropdownMenuItem(value: 'week', child: Text('Weekly')),
                      DropdownMenuItem(value: 'month', child: Text('Monthly')),
                    ],
                    onChanged: (val) {
                      if (val != null) {
                        setState(() => _interval = val);
                        _fetchAnalytics();
                      }
                    },
                  ),
                ),
                const SizedBox(width: 12),
                FilledButton(onPressed: _fetchAnalytics, child: const Text('RUN')),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        Expanded(
          child: _isLoading
              ? const Center(child: CircularProgressIndicator())
              : _errorMessage != null
                  ? Center(child: Text(_errorMessage!, style: TextStyle(color: palette.warningText)))
                  : data == null
                      ? const Center(child: Text('No data'))
                      : Column(
                          children: [
                            Row(
                              children: [
                                _statBox('Total Records', recordCount.toString()),
                                const SizedBox(width: 12),
                                _statBox('Total Value', 'KES ${totalValue.toStringAsFixed(2)}'),
                              ],
                            ),
                            const SizedBox(height: 16),
                            Expanded(
                              child: Card(
                                child: series.isEmpty
                                    ? const Center(child: Text('No time-series points returned.'))
                                    : ListView.separated(
                                        itemCount: series.length,
                                        separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                                        itemBuilder: (_, idx) {
                                          final point = RemsApi.asMap(series[idx]);
                                          return ListTile(
                                            title: Text((point['date'] ?? point['label'] ?? '').toString()),
                                            trailing: Text(
                                              RemsApi.parseDouble(point['value']).toStringAsFixed(2),
                                              style: const TextStyle(fontWeight: FontWeight.w700),
                                            ),
                                          );
                                        },
                                      ),
                              ),
                            ),
                          ],
                        ),
        ),
      ],
    );
  }

  Widget _statBox(String label, String val) {
    return Expanded(
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 6),
              Text(val, style: Theme.of(context).textTheme.headlineMedium),
            ],
          ),
        ),
      ),
    );
  }
}
