import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';

class AccountingScreen extends StatefulWidget {
  const AccountingScreen({super.key});

  @override
  State<AccountingScreen> createState() => _AccountingScreenState();
}

class _AccountingScreenState extends State<AccountingScreen> {
  final RemsApi _api = RemsApi();
  int _tabIndex = 0;
  bool _loading = false;
  String? _error;
  List _rows = const [];

  static const _tabs = [
    ('Statements', 'statements'),
    ('Trial Balance', 'trial-balance'),
    ('Chart of Accounts', 'chart-of-accounts'),
    ('General Ledger', 'general-ledger'),
    ('Banking', 'banking'),
    ('Deposits', 'deposits'),
    ('KRA Taxes', 'kra-taxes'),
    ('Fixed Assets', 'fixed-assets'),
  ];

  @override
  void initState() {
    super.initState();
    _loadTab();
  }

  Future<void> _loadTab() async {
    final slug = _tabs[_tabIndex].$2;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final raw = await _api.getJson('/api/accounting/$slug');
      final map = RemsApi.asMap(raw);
      final candidate = map['records'] ?? map['items'] ?? map['data'] ?? raw;
      if (mounted) {
        setState(() => _rows = RemsApi.asMapList(candidate));
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _rows = const [];
          _error = e.toString();
        });
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final label = _tabs[_tabIndex].$1;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Financial Center', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            IconButton(
              tooltip: 'Refresh',
              onPressed: _loadTab,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
        ),
        const SizedBox(height: 14),
        SizedBox(
          height: 36,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: _tabs.length,
            separatorBuilder: (_, _) => const SizedBox(width: 8),
            itemBuilder: (context, i) {
              final selected = _tabIndex == i;
              return ChoiceChip(
                label: Text(_tabs[i].$1),
                selected: selected,
                onSelected: (_) {
                  setState(() => _tabIndex = i);
                  _loadTab();
                },
                selectedColor: palette.textPrimary,
                backgroundColor: palette.surface,
                labelStyle: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: selected ? palette.canvas : palette.textMuted,
                ),
                side: BorderSide(color: selected ? palette.textPrimary : palette.border),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
                showCheckmark: false,
              );
            },
          ),
        ),
        const SizedBox(height: 18),
        Expanded(
          child: Card(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _rows.isEmpty
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(Icons.receipt_long_rounded, size: 32, color: palette.textMuted),
                              const SizedBox(height: 12),
                              Text(
                                'No ${label.toLowerCase()} found.',
                                style: Theme.of(context).textTheme.titleMedium,
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _error ?? 'Records will appear here once transactions are posted.',
                                textAlign: TextAlign.center,
                                style: Theme.of(context).textTheme.bodySmall,
                              ),
                            ],
                          ),
                        ),
                      )
                    : ListView.separated(
                        itemCount: _rows.length,
                        separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                        itemBuilder: (context, idx) {
                          final row = RemsApi.asMap(_rows[idx]);
                          final title = (row['name'] ?? row['title'] ?? row['reference'] ?? 'Entry #${idx + 1}').toString();
                          final subtitle = (row['description'] ?? row['code'] ?? row['date'] ?? '').toString();
                          final amountRaw = row['amount'] ?? row['balance'] ?? row['debit'] ?? row['credit'];
                          final amountStr = amountRaw != null
                              ? 'KES ${RemsApi.parseDouble(amountRaw).toStringAsFixed(2)}'
                              : '';
                          return ListTile(
                            title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: subtitle.isEmpty ? null : Text(subtitle),
                            trailing: amountStr.isEmpty
                                ? null
                                : Text(amountStr, style: const TextStyle(fontWeight: FontWeight.w600)),
                          );
                        },
                      ),
          ),
        ),
      ],
    );
  }
}
