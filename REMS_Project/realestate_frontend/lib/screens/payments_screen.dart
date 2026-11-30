import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';
import '../widgets/tab_search_bar.dart';

class PaymentsScreen extends StatefulWidget {
  const PaymentsScreen({super.key});

  @override
  State<PaymentsScreen> createState() => _PaymentsScreenState();
}

class _PaymentsScreenState extends State<PaymentsScreen> {
  final RemsApi _api = RemsApi();
  final TextEditingController _searchController = TextEditingController();
  var _payments = const [];
  String _search = '';
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _fetchPayments();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchPayments() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final raw = await _api.getJson('/api/accounting/payments');
      final map = RemsApi.asMap(raw);
      if (mounted) {
        setState(() => _payments = RemsApi.asMapList(map['payments'] ?? map['data'] ?? raw));
      }
    } catch (e) {
      if (mounted) {
        setState(() => _error = e.toString());
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  List get _filteredPayments {
    final q = _search.trim().toLowerCase();
    if (q.isEmpty) return _payments;
    return _payments.where((item) {
      final p = RemsApi.asMap(item);
      final ref = (p['transaction_reference'] ?? '').toString().toLowerCase();
      final method = (p['payment_method'] ?? '').toString().toLowerCase();
      final status = (p['status'] ?? '').toString().toLowerCase();
      final amount = RemsApi.parseDouble(p['amount']).toStringAsFixed(2);
      return ref.contains(q) || method.contains(q) || status.contains(q) || amount.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final visible = _filteredPayments;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Payments', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            IconButton(
              tooltip: 'Refresh',
              onPressed: _fetchPayments,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
        ),
        const SizedBox(height: 14),
        TabSearchBar(
          controller: _searchController,
          hintText: 'Search by reference, method (M-Pesa / Cash), status, or amount...',
          onChanged: (q) => setState(() => _search = q),
        ),
        const SizedBox(height: 14),
        Expanded(
          child: Card(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Text(_error!, textAlign: TextAlign.center, style: TextStyle(color: palette.warningText)),
                        ),
                      )
                    : visible.isEmpty
                        ? Center(
                            child: Text(
                              _payments.isEmpty ? 'No payments recorded yet.' : 'No matching payments found.',
                              style: Theme.of(context).textTheme.titleMedium,
                            ),
                          )
                        : ListView.separated(
                            itemCount: visible.length,
                            separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                            itemBuilder: (context, idx) {
                              final p = RemsApi.asMap(visible[idx]);
                              final ref = (p['transaction_reference'] ?? 'TXN').toString();
                              final method = (p['payment_method'] ?? 'M-Pesa').toString();
                              final amount = RemsApi.parseDouble(p['amount']);
                              final status = (p['status'] ?? 'completed').toString().toUpperCase();
                              return ListTile(
                                contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                                title: Text('$ref · $method', style: const TextStyle(fontWeight: FontWeight.w600)),
                                subtitle: Text(RemsApi.formatKes(amount), style: Theme.of(context).textTheme.bodySmall),
                                trailing: StatusPill(status: status),
                              );
                            },
                          ),
          ),
        ),
      ],
    );
  }
}