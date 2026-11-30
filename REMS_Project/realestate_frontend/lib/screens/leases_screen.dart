import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';
import '../widgets/tab_search_bar.dart';

class LeasesScreen extends StatefulWidget {
  const LeasesScreen({super.key});

  @override
  State<LeasesScreen> createState() => _LeasesScreenState();
}

class _LeasesScreenState extends State<LeasesScreen> {
  final RemsApi _api = RemsApi();
  final TextEditingController _searchController = TextEditingController();
  var _leases = const [];
  String _search = '';
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchLeases();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchLeases() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });
    try {
      final raw = await _api.getJson('/api/mobile/leases');
      final map = RemsApi.asMap(raw);
      setState(() => _leases = RemsApi.asMapList(map['leases'] ?? map['data']));
    } catch (e) {
      setState(() => _errorMessage = e.toString());
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  List get _filteredLeases {
    final q = _search.trim().toLowerCase();
    if (q.isEmpty) return _leases;
    return _leases.where((item) {
      final l = RemsApi.asMap(item);
      final unit = RemsApi.asMap(l['unit']);
      final tenant = RemsApi.asMap(l['tenant']);
      final unitNo = (unit['unit_number'] ?? '').toString().toLowerCase();
      final tenantName = (tenant['name'] ?? '').toString().toLowerCase();
      final status = (l['status'] ?? '').toString().toLowerCase();
      final rent = RemsApi.parseDouble(l['rent_amount']).toStringAsFixed(2);
      return unitNo.contains(q) || tenantName.contains(q) || status.contains(q) || rent.contains(q);
    }).toList();
  }

  void _openLeaseDetails(Map<String, dynamic> lease) {
    final unit = RemsApi.asMap(lease['unit']);
    final tenant = RemsApi.asMap(lease['tenant']);
    final rent = RemsApi.parseDouble(lease['rent_amount']);
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Unit ${unit['unit_number'] ?? 'N/A'}'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Tenant: ${tenant['name'] ?? 'N/A'}'),
            const SizedBox(height: 6),
            Text('Rent: KES ${rent.toStringAsFixed(2)}'),
            const SizedBox(height: 6),
            Text('Status: ${(lease['status'] ?? 'unknown').toString().toUpperCase()}'),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('CLOSE')),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final visible = _filteredLeases;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Leases', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            IconButton(
              tooltip: 'Refresh',
              onPressed: _fetchLeases,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
        ),
        const SizedBox(height: 14),
        TabSearchBar(
          controller: _searchController,
          hintText: 'Search by unit #, tenant name, rent, or status...',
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
                              _leases.isEmpty ? 'No leases found.' : 'No matching leases found.',
                              style: Theme.of(context).textTheme.bodySmall,
                            ),
                          )
                        : ListView.separated(
                            itemCount: visible.length,
                            separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                            itemBuilder: (context, index) {
                              final l = RemsApi.asMap(visible[index]);
                              final unit = RemsApi.asMap(l['unit']);
                              final tenant = RemsApi.asMap(l['tenant']);
                              final rent = RemsApi.parseDouble(l['rent_amount']);
                              final status = (l['status'] ?? 'pending').toString();
                              return InkWell(
                                onTap: () => _openLeaseDetails(l),
                                child: Padding(
                                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
                                  child: Row(
                                    children: [
                                      Expanded(
                                        flex: 2,
                                        child: Text(
                                          (unit['unit_number'] ?? 'N/A').toString(),
                                          style: const TextStyle(fontWeight: FontWeight.w700),
                                        ),
                                      ),
                                      Expanded(
                                        flex: 3,
                                        child: Text((tenant['name'] ?? 'N/A').toString()),
                                      ),
                                      Expanded(
                                        flex: 2,
                                        child: Text(RemsApi.formatKes(rent)),
                                      ),
                                      StatusPill(status: status.toUpperCase()),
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