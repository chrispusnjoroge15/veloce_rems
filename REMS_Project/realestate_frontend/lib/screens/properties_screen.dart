import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';
import '../widgets/tab_search_bar.dart';

class PropertiesScreen extends StatefulWidget {
  const PropertiesScreen({super.key});

  @override
  State<PropertiesScreen> createState() => _PropertiesScreenState();
}

class _PropertiesScreenState extends State<PropertiesScreen> {
  final RemsApi _api = RemsApi();
  final TextEditingController _searchController = TextEditingController();
  var _properties = const [];
  String _search = '';
  String _typeFilter = 'all';
  String _statusFilter = 'all';
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _fetchProperties();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchProperties() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final params = <String>[];
      if (_search.trim().isNotEmpty) {
        params.add('search=${Uri.encodeComponent(_search.trim())}');
      }
      if (_typeFilter != 'all') {
        params.add('type=$_typeFilter');
      }
      if (_statusFilter != 'all') {
        params.add('status=$_statusFilter');
      }
      final qs = params.isEmpty ? '' : '?${params.join('&')}';
      final raw = await _api.getJson('/api/properties$qs');
      final map = RemsApi.asMap(raw);
      final list = RemsApi.asMapList(map['properties'] ?? map['data'] ?? raw);
      if (mounted) {
        setState(() => _properties = list);
      }
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openPropertyForm({Map<String, dynamic>? existing}) async {
    final isEdit = existing != null;
    final nameCtrl = TextEditingController(text: (existing?['name'] ?? '').toString());
    final addressCtrl = TextEditingController(text: (existing?['address'] ?? '').toString());
    final cityCtrl = TextEditingController(text: (existing?['city'] ?? 'Nairobi').toString());
    final unitsCtrl = TextEditingController(text: '4');
    final rentCtrl = TextEditingController(text: '30000');
    String type = (existing?['type'] ?? 'apartment').toString().toLowerCase();
    String status = (existing?['status'] ?? 'active').toString().toLowerCase();

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(isEdit ? 'Edit Property' : 'Add Property'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 420,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(
                    controller: nameCtrl,
                    decoration: const InputDecoration(labelText: 'Property Name (e.g. Garden Court)'),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: addressCtrl,
                    decoration: const InputDecoration(labelText: 'Street / Plot Address'),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: cityCtrl,
                    decoration: const InputDecoration(labelText: 'City / Town'),
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: ['apartment', 'commercial', 'land'].contains(type) ? type : 'apartment',
                    decoration: const InputDecoration(labelText: 'Property Type'),
                    items: const [
                      DropdownMenuItem(value: 'apartment', child: Text('Apartment')),
                      DropdownMenuItem(value: 'commercial', child: Text('Commercial')),
                      DropdownMenuItem(value: 'land', child: Text('Land')),
                    ],
                    onChanged: (v) => setDialogState(() => type = v ?? 'apartment'),
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: ['active', 'under_maintenance'].contains(status) ? status : 'active',
                    decoration: const InputDecoration(labelText: 'Status'),
                    items: const [
                      DropdownMenuItem(value: 'active', child: Text('Active')),
                      DropdownMenuItem(value: 'under_maintenance', child: Text('Under Maintenance')),
                    ],
                    onChanged: (v) => setDialogState(() => status = v ?? 'active'),
                  ),
                  if (!isEdit) ...[
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: unitsCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(labelText: 'Initial Units'),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: TextField(
                            controller: rentCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(labelText: 'Default Rent (KES)'),
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: Text(isEdit ? 'Save Changes' : 'Create Property'),
            ),
          ],
        ),
      ),
    );

    if (saved != true) return;
    final name = nameCtrl.text.trim();
    final address = addressCtrl.text.trim();
    final city = cityCtrl.text.trim();
    if (name.isEmpty || address.isEmpty || city.isEmpty) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Name, address, and city are required.')),
      );
      return;
    }

    try {
      if (isEdit) {
        final ulid = (existing['ulid'] ?? '').toString();
        await _api.putJson('/api/properties/$ulid', {
          'name': name,
          'address': address,
          'city': city,
          'type': type,
          'status': status,
        });
      } else {
        await _api.postJson('/api/properties', {
          'name': name,
          'address': address,
          'city': city,
          'type': type,
          'status': status,
          'initial_units': int.tryParse(unitsCtrl.text.trim()) ?? 0,
          'default_rent': RemsApi.parseDouble(rentCtrl.text.trim()),
        });
      }
      await _fetchProperties();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(isEdit ? 'Property updated.' : 'Property created.')),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _archiveProperty(Map<String, dynamic> prop) async {
    final ulid = (prop['ulid'] ?? '').toString();
    final propName = (prop['name'] ?? 'Property').toString();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Archive Property'),
        content: Text('Archive $propName? It will be marked deleted and hidden from active listings.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Archive')),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      await _api.deleteJson('/api/properties/$ulid');
      await _fetchProperties();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Archived $propName')));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _openUnitsPlanner(Map<String, dynamic> rawProp) async {
    final prop = RemsApi.asMap(rawProp);
    final propUlid = (prop['ulid'] ?? '').toString();
    final propName = (prop['name'] ?? 'Property').toString();
    var units = RemsApi.asMapList(prop['units']);
    final unitNoCtrl = TextEditingController();
    final rentCtrl = TextEditingController(text: '28000');
    String unitStatus = 'vacant';

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => AlertDialog(
          title: Text('Units & Rent Roll · $propName'),
          content: SizedBox(
            width: 520,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: unitNoCtrl,
                        decoration: const InputDecoration(labelText: 'Unit # (e.g. A3)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: rentCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Rent (KES)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    DropdownButton<String>(
                      value: unitStatus,
                      items: const [
                        DropdownMenuItem(value: 'vacant', child: Text('Vacant')),
                        DropdownMenuItem(value: 'occupied', child: Text('Occupied')),
                        DropdownMenuItem(value: 'maintenance', child: Text('Maintenance')),
                      ],
                      onChanged: (v) => setModalState(() => unitStatus = v ?? 'vacant'),
                    ),
                    const SizedBox(width: 8),
                    FilledButton(
                      onPressed: () async {
                        final uNo = unitNoCtrl.text.trim();
                        if (uNo.isEmpty) return;
                        await _api.postJson('/api/properties/$propUlid/units', {
                          'unit_number': uNo,
                          'rent_amount': RemsApi.parseDouble(rentCtrl.text.trim()),
                          'status': unitStatus,
                        });
                        unitNoCtrl.clear();
                        final refreshed = RemsApi.asMap(await _api.getJson('/api/properties'));
                        final match = RemsApi.asMapList(refreshed['properties']).firstWhere(
                          (p) => (RemsApi.asMap(p)['ulid'] ?? '').toString() == propUlid,
                          orElse: () => prop,
                        );
                        setModalState(() {
                          units = RemsApi.asMapList(RemsApi.asMap(match)['units']);
                        });
                        await _fetchProperties();
                      },
                      child: const Text('Add'),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                ConstrainedBox(
                  constraints: const BoxConstraints(maxHeight: 280),
                  child: units.isEmpty
                      ? const Center(child: Text('No units added yet.'))
                      : ListView.separated(
                          shrinkWrap: true,
                          itemCount: units.length,
                          separatorBuilder: (_, _) => const Divider(height: 1),
                          itemBuilder: (_, i) {
                            final u = RemsApi.asMap(units[i]);
                            final uUlid = (u['ulid'] ?? '').toString();
                            final uStatus = (u['status'] ?? 'vacant').toString();
                            return ListTile(
                              dense: true,
                              title: Text('Unit ${u['unit_number'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w600)),
                              subtitle: Text(RemsApi.formatKes(RemsApi.parseDouble(u['rent_amount']))),
                              trailing: DropdownButton<String>(
                                value: ['vacant', 'occupied', 'maintenance'].contains(uStatus) ? uStatus : 'vacant',
                                items: const [
                                  DropdownMenuItem(value: 'vacant', child: Text('VACANT')),
                                  DropdownMenuItem(value: 'occupied', child: Text('OCCUPIED')),
                                  DropdownMenuItem(value: 'maintenance', child: Text('MAINTENANCE')),
                                ],
                                onChanged: (nextStatus) async {
                                  if (nextStatus == null || uUlid.isEmpty) return;
                                  await _api.patchJson('/api/units/$uUlid', {'status': nextStatus});
                                  final refreshed = RemsApi.asMap(await _api.getJson('/api/properties'));
                                  final match = RemsApi.asMapList(refreshed['properties']).firstWhere(
                                    (p) => (RemsApi.asMap(p)['ulid'] ?? '').toString() == propUlid,
                                    orElse: () => prop,
                                  );
                                  setModalState(() {
                                    units = RemsApi.asMapList(RemsApi.asMap(match)['units']);
                                  });
                                  await _fetchProperties();
                                },
                              ),
                            );
                          },
                        ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Close')),
          ],
        ),
      ),
    );
  }

  Widget _kpiCard(BuildContext context, String label, String value) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: Theme.of(context).textTheme.bodySmall),
            const SizedBox(height: 6),
            Text(value, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w700)),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    int totalUnits = 0;
    int occupiedUnits = 0;
    double totalRentRoll = 0;
    for (final raw in _properties) {
      final item = RemsApi.asMap(raw);
      totalUnits += RemsApi.parseDouble(item['units_count']).round();
      occupiedUnits += RemsApi.parseDouble(item['occupied_units_count']).round();
      totalRentRoll += RemsApi.parseDouble(item['monthly_rent_roll']);
    }
    final occRate = totalUnits > 0 ? ((occupiedUnits / totalUnits) * 100).toStringAsFixed(1) : '0.0';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Properties & Portfolio Planner', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            IconButton(
              tooltip: 'Refresh',
              onPressed: _fetchProperties,
              icon: const Icon(Icons.refresh_rounded),
            ),
            const SizedBox(width: 8),
            FilledButton.icon(
              onPressed: () => _openPropertyForm(),
              icon: const Icon(Icons.add_rounded, size: 18),
              label: const Text('Add Property'),
            ),
          ],
        ),
        const SizedBox(height: 14),
        Wrap(
          spacing: 12,
          runSpacing: 12,
          children: [
            SizedBox(width: 210, child: _kpiCard(context, 'Properties', _properties.length.toString())),
            SizedBox(width: 230, child: _kpiCard(context, 'Occupancy', '$occRate% ($occupiedUnits/$totalUnits)')),
            SizedBox(width: 250, child: _kpiCard(context, 'Monthly Rent Roll', RemsApi.formatKes(totalRentRoll))),
          ],
        ),
        const SizedBox(height: 14),
        Row(
          children: [
            Expanded(
              child: TabSearchBar(
                controller: _searchController,
                hintText: 'Search by property name, street, city, or unit #...',
                onChanged: (q) {
                  _search = q;
                  _fetchProperties();
                },
              ),
            ),
            const SizedBox(width: 12),
            DropdownButton<String>(
              value: _typeFilter,
              items: const [
                DropdownMenuItem(value: 'all', child: Text('All Types')),
                DropdownMenuItem(value: 'apartment', child: Text('Apartment')),
                DropdownMenuItem(value: 'commercial', child: Text('Commercial')),
                DropdownMenuItem(value: 'land', child: Text('Land')),
              ],
              onChanged: (v) {
                setState(() => _typeFilter = v ?? 'all');
                _fetchProperties();
              },
            ),
            const SizedBox(width: 10),
            DropdownButton<String>(
              value: _statusFilter,
              items: const [
                DropdownMenuItem(value: 'all', child: Text('All Statuses')),
                DropdownMenuItem(value: 'active', child: Text('Active')),
                DropdownMenuItem(value: 'under_maintenance', child: Text('Maintenance')),
              ],
              onChanged: (v) {
                setState(() => _statusFilter = v ?? 'all');
                _fetchProperties();
              },
            ),
          ],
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
                    : _properties.isEmpty
                        ? Center(
                            child: Text('No matching properties found.', style: Theme.of(context).textTheme.titleMedium),
                          )
                        : ListView.separated(
                            itemCount: _properties.length,
                            separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                            itemBuilder: (context, idx) {
                              final p = RemsApi.asMap(_properties[idx]);
                              final name = (p['name'] ?? 'Property').toString();
                              final address = (p['address'] ?? '').toString();
                              final city = (p['city'] ?? '').toString();
                              final type = (p['type'] ?? 'apartment').toString().toUpperCase();
                              final status = (p['status'] ?? 'active').toString().toUpperCase();
                              final unitsCount = RemsApi.parseDouble(p['units_count']).round();
                              final occCount = RemsApi.parseDouble(p['occupied_units_count']).round();
                              final rentRoll = RemsApi.parseDouble(p['monthly_rent_roll']);
                              return ListTile(
                                contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                                title: Text('$name · $type', style: const TextStyle(fontWeight: FontWeight.w600)),
                                subtitle: Text(
                                  '$address, $city · Units: $occCount/$unitsCount occupied · Roll: ${RemsApi.formatKes(rentRoll)}/mo',
                                  style: Theme.of(context).textTheme.bodySmall,
                                ),
                                trailing: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    StatusPill(status: status),
                                    const SizedBox(width: 8),
                                    OutlinedButton(
                                      onPressed: () => _openUnitsPlanner(p),
                                      child: const Text('Units'),
                                    ),
                                    IconButton(
                                      tooltip: 'Edit Property',
                                      icon: const Icon(Icons.edit_outlined, size: 18),
                                      onPressed: () => _openPropertyForm(existing: p),
                                    ),
                                    IconButton(
                                      tooltip: 'Archive Property',
                                      icon: const Icon(Icons.archive_outlined, size: 18),
                                      onPressed: () => _archiveProperty(p),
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
}