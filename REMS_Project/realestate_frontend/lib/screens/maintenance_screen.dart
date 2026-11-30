import 'dart:io';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';
import '../widgets/tab_search_bar.dart';

class MaintenanceScreen extends StatefulWidget {
  const MaintenanceScreen({super.key});

  @override
  State<MaintenanceScreen> createState() => _MaintenanceScreenState();
}

class _MaintenanceScreenState extends State<MaintenanceScreen> {
  final RemsApi _api = RemsApi();
  var _workOrders = const [];
  var _vendors = const [];
  final TextEditingController _searchController = TextEditingController();
  String _search = '';
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    _fetchData();
  }

  Future<void> _fetchData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });
    try {
      final results = await Future.wait([
        _api.getJson('/api/erp/work-orders'),
        _api.getJson('/api/erp/vendors'),
      ]);
      final woMap = RemsApi.asMap(results[0]);
      final vMap = RemsApi.asMap(results[1]);
      setState(() {
        _workOrders = RemsApi.asMapList(woMap['work_orders'] ?? woMap['data']);
        _vendors = RemsApi.asMapList(vMap['vendors'] ?? vMap['data']);
      });
    } catch (e) {
      setState(() => _errorMessage = e.toString());
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _downloadInvoice(String ulid, String invoiceName) async {
    if (ulid.trim().isEmpty) return;
    try {
      final bytes = await _api.getBytes('/api/erp/work-orders/$ulid/invoice', accept: 'application/pdf');
      final tempDir = await getTemporaryDirectory();
      final file = File('${tempDir.path}/INV-$invoiceName.pdf');
      await file.writeAsBytes(bytes);
      if (!await launchUrl(Uri.file(file.path))) {
        throw ApiException('Could not open invoice PDF.');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
      }
    }
  }

  void _showCreateDialog() {
    final titleCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    String priority = 'medium';

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Text('Create Work Order'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Issue')),
              const SizedBox(height: 12),
              TextField(controller: descCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Description')),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: priority,
                decoration: const InputDecoration(labelText: 'Priority'),
                items: const [
                  DropdownMenuItem(value: 'low', child: Text('Low')),
                  DropdownMenuItem(value: 'medium', child: Text('Medium')),
                  DropdownMenuItem(value: 'high', child: Text('High')),
                  DropdownMenuItem(value: 'emergency', child: Text('Emergency')),
                ],
                onChanged: (val) {
                  if (val != null) setDialogState(() => priority = val);
                },
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('CANCEL')),
            FilledButton(
              onPressed: () async {
                if (titleCtrl.text.trim().isEmpty) return;
                try {
                  await _api.postJson('/api/erp/work-orders', {
                    'title': titleCtrl.text.trim(),
                    'description': descCtrl.text.trim(),
                    'priority': priority,
                  });
                  if (ctx.mounted) Navigator.pop(ctx);
                  _fetchData();
                } catch (e) {
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
                  }
                }
              },
              child: const Text('CREATE'),
            ),
          ],
        ),
      ),
    );
  }

  void _showEditDialog(Map<String, dynamic> order) {
    String status = (order['status'] ?? 'pending').toString();
    int? vendorId = order['vendor_id'] is int
        ? order['vendor_id'] as int
        : int.tryParse(order['vendor_id']?.toString() ?? '');
    final costCtrl = TextEditingController(
      text: RemsApi.parseDouble(order['cost']).toStringAsFixed(2),
    );
    final orderUlid = (order['ulid'] ?? '').toString();
    final orderId = (order['id'] ?? '').toString();

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text((order['title'] ?? 'Work Order').toString()),
          content: SizedBox(
            width: 400,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text((order['description'] ?? 'No description').toString()),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  initialValue: status,
                  decoration: const InputDecoration(labelText: 'Status'),
                  items: const [
                    DropdownMenuItem(value: 'pending', child: Text('Pending')),
                    DropdownMenuItem(value: 'in_progress', child: Text('In Progress')),
                    DropdownMenuItem(value: 'completed', child: Text('Completed')),
                  ],
                  onChanged: (val) {
                    if (val != null) setDialogState(() => status = val);
                  },
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<int>(
                  initialValue: vendorId,
                  decoration: const InputDecoration(labelText: 'Vendor'),
                  items: _vendors.map<DropdownMenuItem<int>>((v) {
                    final id = RemsApi.parseInt(v['id']);
                    return DropdownMenuItem<int>(
                      value: id,
                      child: Text('${v['name'] ?? 'Vendor'} (${v['trade'] ?? '-'})'),
                    );
                  }).toList(),
                  onChanged: (val) => setDialogState(() => vendorId = val),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: costCtrl,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: const InputDecoration(labelText: 'Total Cost (KES)'),
                ),
              ],
            ),
          ),
          actions: [
            if (status == 'completed' && orderUlid.isNotEmpty)
              TextButton.icon(
                onPressed: () {
                  Navigator.pop(ctx);
                  _downloadInvoice(orderUlid, orderId.isEmpty ? orderUlid : orderId);
                },
                icon: const Icon(Icons.receipt_long_rounded),
                label: const Text('INVOICE'),
              ),
            if (orderUlid.isNotEmpty)
              TextButton(
                onPressed: () async {
                  try {
                    await _api.deletePath('/api/erp/work-orders/$orderUlid');
                    if (ctx.mounted) Navigator.pop(ctx);
                    _fetchData();
                  } catch (e) {
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
                    }
                  }
                },
                child: const Text('DELETE'),
              ),
            FilledButton(
              onPressed: orderUlid.isEmpty
                  ? null
                  : () async {
                      try {
                        await _api.putJson('/api/erp/work-orders/$orderUlid', {
                          'status': status,
                          'vendor_id': vendorId,
                          'cost': RemsApi.parseDouble(costCtrl.text),
                        });
                        if (ctx.mounted) Navigator.pop(ctx);
                        _fetchData();
                      } catch (e) {
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
                        }
                      }
                    },
              child: const Text('SAVE'),
            ),
          ],
        ),
      ),
    );
  }

  void _showAddVendorDialog() {
    final nameCtrl = TextEditingController();
    final tradeCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();

    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Add Vendor'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Name')),
            const SizedBox(height: 12),
            TextField(controller: tradeCtrl, decoration: const InputDecoration(labelText: 'Trade')),
            const SizedBox(height: 12),
            TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone')),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('CANCEL')),
          FilledButton(
            onPressed: () async {
              if (nameCtrl.text.trim().isEmpty) return;
              try {
                await _api.postJson('/api/erp/vendors', {
                  'name': nameCtrl.text.trim(),
                  'trade': tradeCtrl.text.trim(),
                  'phone': phoneCtrl.text.trim(),
                });
                if (ctx.mounted) Navigator.pop(ctx);
                _fetchData();
              } catch (e) {
                if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
                }
              }
            },
            child: const Text('ADD'),
          ),
        ],
      ),
    );
  }

  List get _filteredWorkOrders {
    final q = _search.trim().toLowerCase();
    if (q.isEmpty) return _workOrders;
    return _workOrders.where((item) {
      final order = RemsApi.asMap(item);
      final vendor = RemsApi.asMap(order['vendor']);
      final title = (order['title'] ?? '').toString().toLowerCase();
      final desc = (order['description'] ?? '').toString().toLowerCase();
      final vendorName = (vendor['name'] ?? '').toString().toLowerCase();
      final status = (order['status'] ?? '').toString().toLowerCase();
      final cost = RemsApi.parseDouble(order['cost']).toStringAsFixed(2);
      return title.contains(q) || desc.contains(q) || vendorName.contains(q) || status.contains(q) || cost.contains(q);
    }).toList();
  }
  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final visibleOrders = _filteredWorkOrders;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Maintenance & Work Orders', style: Theme.of(context).textTheme.headlineMedium),
                  Text('Click any row to update status, assign vendors, and log costs.', style: Theme.of(context).textTheme.bodySmall),
                ],
              ),
            ),
            OutlinedButton.icon(
              onPressed: _showAddVendorDialog,
              icon: const Icon(Icons.person_add_rounded),
              label: const Text('ADD VENDOR'),
            ),
            const SizedBox(width: 12),
            FilledButton.icon(
              onPressed: _showCreateDialog,
              icon: const Icon(Icons.add_rounded),
              label: const Text('NEW WORK ORDER'),
            ),
          ],
        ),
        const SizedBox(height: 14),
        TabSearchBar(
          controller: _searchController,
          hintText: 'Search by issue, description, vendor, status, or cost...',
          onChanged: (q) => setState(() => _search = q),
        ),
        const SizedBox(height: 14),
        Expanded(
          child: Card(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _errorMessage != null
                    ? Center(child: Text(_errorMessage!, style: TextStyle(color: palette.warningText)))
                    : visibleOrders.isEmpty
                        ? Center(child: Text('No work orders found.', style: Theme.of(context).textTheme.bodySmall))
                        : ListView.separated(
                            itemCount: visibleOrders.length,
                            separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                            itemBuilder: (context, index) {
                              final order = visibleOrders[index];
                              final vendor = RemsApi.asMap(order['vendor']);
                              final vendorName = (vendor['name'] ?? 'Unassigned').toString();
                              final cost = RemsApi.parseDouble(order['cost']);
                              return InkWell(
                                onTap: () => _showEditDialog(order),
                                child: ListTile(
                                  contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                                  title: Text((order['title'] ?? 'Work Order').toString(), style: const TextStyle(fontWeight: FontWeight.w600)),
                                  subtitle: Text('$vendorName · KES ${cost.toStringAsFixed(2)}', style: Theme.of(context).textTheme.bodySmall),
                                  trailing: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      StatusPill(status: (order['status'] ?? 'pending').toString()),
                                      const SizedBox(width: 8),
                                      Icon(Icons.chevron_right_rounded, color: palette.textMuted),
                                    ],
                                  ),
                                ),
                              );
                            },
                          ),
          ),
        ),
      ],
    );
  }
}
