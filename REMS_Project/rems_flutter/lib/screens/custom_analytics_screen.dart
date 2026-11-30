import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import '../models/analytics_report.dart';
import '../services/rems_analytics_api.dart';
import '../services/sanctum_auth_service.dart';
import 'sanctum_login_screen.dart';

class CustomAnalyticsScreen extends StatefulWidget {
  const CustomAnalyticsScreen({
    super.key,
    required this.api,
    this.authService,
  });

  final RemsAnalyticsApi api;
  final SanctumAuthService? authService;

  @override
  State<CustomAnalyticsScreen> createState() => _CustomAnalyticsScreenState();
}

class _CustomAnalyticsScreenState extends State<CustomAnalyticsScreen> {
  String _dataset = 'payments';
  String _metric = 'count';
  String _interval = 'month';
  DateTime _startDate = DateTime(DateTime.now().year, DateTime.now().month, 1);
  DateTime _endDate = DateTime.now();

  bool _isLoading = false;
  bool _isExportingPdf = false;
  bool _isSigningOut = false;
  String? _errorMessage;
  AnalyticsReport? _report;

  @override
  void initState() {
    super.initState();
    _loadReport();
  }

  String _formatDate(DateTime d) {
    final m = d.month.toString().padLeft(2, '0');
    final day = d.day.toString().padLeft(2, '0');
    return '${d.year}-$m-$day';
  }

  Future<void> _pickDate({required bool isStart}) async {
    final initial = isStart ? _startDate : _endDate;
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(2020, 1, 1),
      lastDate: DateTime(2035, 12, 31),
    );
    if (picked == null) return;
    setState(() {
      if (isStart) {
        _startDate = picked;
        if (_endDate.isBefore(_startDate)) {
          _endDate = _startDate;
        }
      } else {
        _endDate = picked;
        if (_startDate.isAfter(_endDate)) {
          _startDate = _endDate;
        }
      }
    });
  }

  Future<void> _loadReport() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final AnalyticsReport data = await widget.api.fetchCustomReport(
        dataset: _dataset,
        metric: _metric,
        interval: _interval,
        startDate: _formatDate(_startDate),
        endDate: _formatDate(_endDate),
      );
      if (!mounted) return;
      setState(() {
        _report = data;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Failed to load analytics: $e';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _exportAndOpenPdf() async {
    setState(() {
      _isExportingPdf = true;
      _errorMessage = null;
    });

    try {
      final pdfFile = await widget.api.downloadInvestorPdf(
        dataset: _dataset,
        metric: _metric,
        interval: _interval,
        startDate: _formatDate(_startDate),
        endDate: _formatDate(_endDate),
      );
      if (!mounted) return;
      await OpenFilex.open(pdfFile.path);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'PDF export/open failed: $e';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isExportingPdf = false;
        });
      }
    }
  }

  Future<void> _signOut() async {
    setState(() {
      _isSigningOut = true;
      _errorMessage = null;
    });

    try {
      final auth = widget.authService ?? SanctumAuthService();
      await auth.clearSession();
      if (!mounted) return;
      await Navigator.of(context).pushReplacement(
        MaterialPageRoute<void>(
          builder: (_) => SanctumLoginScreen(authService: auth),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Sign out failed: $e';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isSigningOut = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final report = _report;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Custom Analytics & Investor PDF'),
        actions: [
          IconButton(
            tooltip: 'Export Monochrome PDF',
            onPressed: _isExportingPdf ? null : _exportAndOpenPdf,
            icon: _isExportingPdf
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.picture_as_pdf),
          ),
          IconButton(
            tooltip: 'Sign Out',
            onPressed: _isSigningOut ? null : _signOut,
            icon: _isSigningOut
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.logout),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  DropdownButtonFormField(
                    initialValue: _dataset,
                    decoration: const InputDecoration(labelText: 'Dataset'),
                    items: const [
                      DropdownMenuItem(value: 'payments', child: Text('Rent & Payments')),
                      DropdownMenuItem(value: 'leases', child: Text('Leases')),
                      DropdownMenuItem(value: 'properties', child: Text('Properties / Units')),
                    ],
                    onChanged: (v) {
                      if (v == null) return;
                      setState(() {
                        _dataset = v.toString();
                        _metric = 'count';
                      });
                    },
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField(
                    initialValue: _metric,
                    decoration: const InputDecoration(labelText: 'Metric'),
                    items: const [
                      DropdownMenuItem(value: 'count', child: Text('Record Count')),
                      DropdownMenuItem(value: 'sum:amount', child: Text('Sum of Amount')),
                      DropdownMenuItem(value: 'avg:amount', child: Text('Average of Amount')),
                      DropdownMenuItem(value: 'sum:paid_amount', child: Text('Sum of Paid Amount')),
                      DropdownMenuItem(value: 'sum:rent_amount', child: Text('Sum of Rent Amount')),
                    ],
                    onChanged: (v) {
                      if (v != null) setState(() => _metric = v.toString());
                    },
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField(
                    initialValue: _interval,
                    decoration: const InputDecoration(labelText: 'Grouping Interval'),
                    items: const [
                      DropdownMenuItem(value: 'day', child: Text('Daily')),
                      DropdownMenuItem(value: 'month', child: Text('Monthly')),
                    ],
                    onChanged: (v) {
                      if (v != null) setState(() => _interval = v.toString());
                    },
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => _pickDate(isStart: true),
                          icon: const Icon(Icons.date_range),
                          label: Text('From: ${_formatDate(_startDate)}'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => _pickDate(isStart: false),
                          icon: const Icon(Icons.event),
                          label: Text('To: ${_formatDate(_endDate)}'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: FilledButton.icon(
                          onPressed: _isLoading ? null : _loadReport,
                          icon: const Icon(Icons.analytics),
                          label: Text(_isLoading ? 'Generating...' : 'Generate Report'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _isExportingPdf ? null : _exportAndOpenPdf,
                          icon: const Icon(Icons.print),
                          label: Text(_isExportingPdf ? 'Building PDF...' : 'Monochrome PDF'),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          if (_errorMessage != null) ...[
            const SizedBox(height: 12),
            Card(
              color: Theme.of(context).colorScheme.errorContainer,
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Text(
                  _errorMessage!,
                  style: TextStyle(
                    color: Theme.of(context).colorScheme.onErrorContainer,
                  ),
                ),
              ),
            ),
          ],
          if (report != null) ...[
            const SizedBox(height: 14),
            Row(
              children: [
                Expanded(
                  child: Card(
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(report.metricLabel, style: Theme.of(context).textTheme.bodySmall),
                          const SizedBox(height: 4),
                          Text(
                            report.totalValue.toStringAsFixed(2),
                            style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.bold),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Card(
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Matching Records'),
                          const SizedBox(height: 4),
                          Text(
                            '${report.recordCount}',
                            style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.bold),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${report.datasetLabel} — Breakdown',
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const Divider(),
                    if (report.series.isEmpty)
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 16),
                        child: Center(child: Text('No time-series points in selected window.')),
                      )
                    else
                      ...report.series.map(
                        (row) => ListTile(
                          dense: true,
                          title: Text(row.date),
                          trailing: Text(
                            row.value.toStringAsFixed(2),
                            style: const TextStyle(fontWeight: FontWeight.w600),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}