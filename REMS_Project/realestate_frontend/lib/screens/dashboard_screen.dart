import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../services/rems_session.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';

class LedgerRowItem {
  final String title;
  final String subtitle;
  final String amount;
  final String status;
  final String date;

  const LedgerRowItem({
    required this.title,
    required this.subtitle,
    required this.amount,
    required this.status,
    required this.date,
  });
}

class DashboardScreen extends StatefulWidget {
  final ValueChanged<int>? onNavigate;
  final List<LedgerRowItem>? initialItems;

  const DashboardScreen({
    super.key,
    this.onNavigate,
    this.initialItems,
  });

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  final RemsApi _api = RemsApi();
  bool _loading = true;
  bool _usingFallback = false;
  double _billed = 50000;
  double _collected = 50000;
  final double _occupancy = 96.4;
  var _items = const [
    LedgerRowItem(
      title: 'INV-001 · John Doe',
      subtitle: 'Westlands Heights · M-Pesa',
      amount: 'KES 50,000.00',
      status: 'PAID',
      date: '21 Nov 2026',
    ),
    LedgerRowItem(
      title: 'Water leak',
      subtitle: 'Westlands Heights · Maintenance',
      amount: 'KES 5,000.00',
      status: 'PENDING',
      date: '24 Nov 2026',
    ),
  ];

  @override
  void initState() {
    super.initState();
    if (widget.initialItems != null) {
      _items = widget.initialItems!;
    }
    _loadSummary();
  }

  Future<void> _loadSummary() async {
    setState(() => _loading = true);
    try {
      final invRaw = await _api.getJson('/api/accounting/invoices');
      final invMap = RemsApi.asMap(invRaw);
      final list = RemsApi.asMapList(invMap['invoices'] ?? invMap['data']);
      if (list.isNotEmpty) {
        final billedSum = list.fold<double>(
          0,
          (acc, row) => acc + RemsApi.parseDouble(row['amount_due']),
        );
        final collectedSum = list.fold<double>(
          0,
          (acc, row) => acc + RemsApi.parseDouble(row['amount_paid']),
        );
        final rows = list.take(8).map((inv) {
          final m = RemsApi.asMap(inv);
          final lease = RemsApi.asMap(m['lease']);
          final tenant = RemsApi.asMap(lease['tenant']);
          final unit = RemsApi.asMap(lease['unit']);
          final prop = RemsApi.asMap(unit['property']);
          final due = RemsApi.parseDouble(m['amount_due']);
          final paid = RemsApi.parseDouble(m['amount_paid']);
          final status = paid >= due && due > 0 ? 'PAID' : 'PENDING';
          return LedgerRowItem(
            title: '${m['invoice_number'] ?? 'INV'} · ${tenant['name'] ?? 'Tenant'}',
            subtitle: '${prop['name'] ?? 'Property'} · ${unit['unit_number'] ?? 'Unit'}',
            amount: RemsApi.formatKes(due),
            status: status,
            date: (m['due_date'] ?? '').toString(),
          );
        }).toList();
        if (mounted) {
          setState(() {
            _billed = billedSum;
            _collected = collectedSum;
            _items = rows;
            _usingFallback = false;
          });
        }
      } else if (mounted) {
        setState(() => _usingFallback = remsSession.isOfflineDemo);
      }
    } catch (_) {
      if (mounted) setState(() => _usingFallback = true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final width = MediaQuery.sizeOf(context).width;
    final isWide = width >= 768;
    final showOfflineNotice = _usingFallback || remsSession.isOfflineDemo;

    final kpis = [
      BentoKpiCard(
        label: 'Total Billed',
        value: RemsApi.formatKes(_billed),
        sparkPoints: const [22, 28, 25, 36, 42, 50],
      ),
      BentoKpiCard(
        label: 'Collected',
        value: RemsApi.formatKes(_collected),
        sparkPoints: const [18, 24, 30, 29, 44, 50],
      ),
      BentoKpiCard(
        label: 'Occupancy',
        value: '${_occupancy.toStringAsFixed(1)}%',
        sparkPoints: const [88, 90, 91, 93, 95, 96.4],
      ),
    ];

    return RefreshIndicator(
      onRefresh: _loadSummary,
      child: ListView(
        children: [
          Row(
            children: [
              Text('Dashboard', style: Theme.of(context).textTheme.headlineMedium),
              const Spacer(),
              if (_loading)
                const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2),
                ),
            ],
          ),
          if (showOfflineNotice) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: palette.warningBg,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  Icon(Icons.info_outline_rounded, size: 18, color: palette.warningText),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Showing local/fallback summary data. Check Tenant ID in Settings or backend connection for live records.',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: palette.warningText),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 16),
          if (isWide)
            Row(
              children: [
                Expanded(child: kpis[0]),
                const SizedBox(width: 14),
                Expanded(child: kpis[1]),
                const SizedBox(width: 14),
                Expanded(child: kpis[2]),
              ],
            )
          else
            Column(
              children: [
                kpis[0],
                const SizedBox(height: 12),
                kpis[1],
                const SizedBox(height: 12),
                kpis[2],
              ],
            ),
          const SizedBox(height: 20),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Invoices & Maintenance', style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: 12),
                  ..._items.map(
                    (row) => Container(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      decoration: BoxDecoration(
                        border: Border(top: BorderSide(color: palette.border)),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            flex: 3,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(row.title, style: const TextStyle(fontWeight: FontWeight.w600)),
                                const SizedBox(height: 2),
                                Text(row.subtitle, style: Theme.of(context).textTheme.bodySmall),
                              ],
                            ),
                          ),
                          if (isWide)
                            Expanded(
                              flex: 2,
                              child: Text(row.date, style: Theme.of(context).textTheme.bodySmall),
                            ),
                          Expanded(
                            flex: 2,
                            child: Text(
                              row.amount,
                              textAlign: TextAlign.right,
                              style: const TextStyle(
                                fontWeight: FontWeight.w600,
                                fontFeatures: [FontFeature.tabularFigures()],
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          StatusPill(status: row.status),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
