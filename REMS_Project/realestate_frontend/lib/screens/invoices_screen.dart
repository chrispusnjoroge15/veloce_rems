import 'dart:io';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';
import '../widgets/tab_search_bar.dart';

class InvoicesScreen extends StatefulWidget {
  const InvoicesScreen({super.key});

  @override
  State<InvoicesScreen> createState() => _InvoicesScreenState();
}

class _InvoicesScreenState extends State<InvoicesScreen> {
  final RemsApi _api = RemsApi();
  final TextEditingController _searchController = TextEditingController();
  var _invoices = const [];
  String _search = '';
  bool _isLoading = true;
  String? _errorMessage;

  double _totalBilled = 0;
  double _totalCollected = 0;
  double _totalOutstanding = 0;

  @override
  void initState() {
    super.initState();
    _fetchInvoices();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchInvoices() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });
    try {
      final raw = await _api.getJson('/api/accounting/invoices');
      final map = RemsApi.asMap(raw);
      final list = RemsApi.asMapList(map['invoices'] ?? map['data']);
      final billed = list.fold<double>(0, (sum, i) => sum + RemsApi.parseDouble(i['amount_due']));
      final collected = list.fold<double>(0, (sum, i) => sum + RemsApi.parseDouble(i['amount_paid']));
      setState(() {
        _invoices = list;
        _totalBilled = billed;
        _totalCollected = collected;
        _totalOutstanding = billed - collected;
      });
    } catch (e) {
      setState(() => _errorMessage = e.toString());
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  List get _filteredInvoices {
    final q = _search.trim().toLowerCase();
    if (q.isEmpty) return _invoices;
    return _invoices.where((item) {
      final inv = RemsApi.asMap(item);
      final lease = RemsApi.asMap(inv['lease']);
      final tenant = RemsApi.asMap(lease['tenant']);
      final unit = RemsApi.asMap(lease['unit']);
      final prop = RemsApi.asMap(unit['property']);
      final invNum = (inv['invoice_number'] ?? '').toString().toLowerCase();
      final tenantName = (tenant['name'] ?? '').toString().toLowerCase();
      final propName = (prop['name'] ?? '').toString().toLowerCase();
      final unitNo = (unit['unit_number'] ?? '').toString().toLowerCase();
      final dueDate = (inv['due_date'] ?? '').toString().toLowerCase();
      final status = (inv['status'] ?? '').toString().toLowerCase();
      return invNum.contains(q) ||
          tenantName.contains(q) ||
          propName.contains(q) ||
          unitNo.contains(q) ||
          dueDate.contains(q) ||
          status.contains(q);
    }).toList();
  }

  Future<void> _downloadStatement(String ulid, String invNumber) async {
    if (ulid.trim().isEmpty) return;
    try {
      final bytes = await _api.getBytes('/api/accounting/invoices/$ulid/statement', accept: 'application/pdf');
      final tempDir = await getTemporaryDirectory();
      final file = File('${tempDir.path}/SOA-$invNumber.pdf');
      await file.writeAsBytes(bytes);
      final uri = Uri.file(file.path);
      if (!await launchUrl(uri)) {
        throw ApiException('Could not open statement at ${file.path}');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('PDF error: $e')));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final visible = _filteredInvoices;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Accounts Receivable (Invoices)', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            IconButton(
              tooltip: 'Refresh',
              onPressed: _fetchInvoices,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
        ),
        const SizedBox(height: 16),
        Row(
          children: [
            _summaryCard('Total Billed', _totalBilled, palette.textPrimary),
            const SizedBox(width: 14),
            _summaryCard('Total Collected', _totalCollected, palette.successText),
            const SizedBox(width: 14),
            _summaryCard('Outstanding', _totalOutstanding, palette.warningText),
          ],
        ),
        const SizedBox(height: 14),
        TabSearchBar(
          controller: _searchController,
          hintText: 'Search by invoice #, tenant, property, unit #, due date, or status...',
          onChanged: (q) => setState(() => _search = q),
        ),
        const SizedBox(height: 14),
        Expanded(
          child: Card(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _errorMessage != null
                    ? Center(child: Text(_errorMessage!, style: TextStyle(color: palette.warningText)))
                    : visible.isEmpty
                        ? Center(
                            child: Text(
                              _invoices.isEmpty ? 'No invoices found.' : 'No matching invoices found.',
                              style: Theme.of(context).textTheme.bodySmall,
                            ),
                          )
                        : ListView.separated(
                            itemCount: visible.length,
                            separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                            itemBuilder: (context, index) {
                              final inv = RemsApi.asMap(visible[index]);
                              final due = RemsApi.parseDouble(inv['amount_due']);
                              final paid = RemsApi.parseDouble(inv['amount_paid']);
                              final balance = due - paid;
                              final isPaid = balance <= 0;
                              final lease = RemsApi.asMap(inv['lease']);
                              final tenant = RemsApi.asMap(lease['tenant']);
                              final unit = RemsApi.asMap(lease['unit']);
                              final prop = RemsApi.asMap(unit['property']);
                              final invNum = (inv['invoice_number'] ?? 'N/A').toString();
                              final ulid = (inv['ulid'] ?? '').toString();

                              return ListTile(
                                contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                                title: Text(
                                  'INV: $invNum · ${tenant['name'] ?? 'Tenant'}',
                                  style: const TextStyle(fontWeight: FontWeight.w600),
                                ),
                                subtitle: Text(
                                  'Due: ${inv['due_date'] ?? '-'} · Property: ${prop['name'] ?? '-'}',
                                  style: Theme.of(context).textTheme.bodySmall,
                                ),
                                trailing: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(
                                      'KES ${balance.toStringAsFixed(2)}',
                                      style: TextStyle(
                                        fontWeight: FontWeight.w700,
                                        color: isPaid ? palette.successText : palette.warningText,
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    StatusPill(status: isPaid ? 'PAID' : 'PENDING'),
                                    const SizedBox(width: 8),
                                    IconButton(
                                      icon: const Icon(Icons.picture_as_pdf_rounded),
                                      tooltip: 'Download Statement',
                                      onPressed: ulid.isEmpty ? null : () => _downloadStatement(ulid, invNum),
                                    ),
                                  ],
                                ),
                              );
                            },
                          ),
          ),
        ),
      ],
    );
  }

  Widget _summaryCard(String title, double amount, Color color) {
    return Expanded(
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 8),
              Text(
                'KES ${amount.toStringAsFixed(2)}',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: color),
              ),
            ],
          ),
        ),
      ),
    );
  }
}