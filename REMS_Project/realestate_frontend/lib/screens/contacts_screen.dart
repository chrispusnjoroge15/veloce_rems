import 'dart:io';
import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';
import '../widgets/tab_search_bar.dart';

class ContactsScreen extends StatefulWidget {
  const ContactsScreen({super.key});

  @override
  State<ContactsScreen> createState() => _ContactsScreenState();
}

class _ContactsScreenState extends State<ContactsScreen> {
  final RemsApi _api = RemsApi();
  final TextEditingController _searchController = TextEditingController();

  // 0: Contacts & 360°, 1: Pipeline, 2: Monthly Reminders, 3: Activities, 4: Screening, 5: Portals, 6: Lifecycle, 7: Funnel
  int _subTab = 0;
  bool _kanbanView = true;
  String _search = '';
  String _tempFilter = 'all';
  String _stageFilter = 'all';
  String _agreementFilter = 'all';
  String _portalFilter = 'all';

  Map<String, dynamic> _summary = const {};
  var _contacts = const [];
  var _deals = const [];
  var _activities = const [];
  var _funnel = const [];
  var _leaderboard = const [];

  var _screenings = const [];
  var _portalRequests = const [];
  Map<String, dynamic> _portalSummary = const {};
  var _checklists = const [];
  var _renewals = const [];
  var _vacantUnits = const [];
  var _messageLogs = const [];

  bool _loading = true;
  String? _error;

  static const _stages = [
    'inquiry',
    'viewing_scheduled',
    'application_submitted',
    'lease_drafted',
    'won',
    'lost',
  ];

  @override
  void initState() {
    super.initState();
    _fetchOverview();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchOverview() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final isBatch = _search.contains(',') || _search.contains(';') || _search.contains('\n');
      if (isBatch && _search.trim().isNotEmpty) {
        final batchRaw = await _api.getJson('/api/crm/search/batch', query: {'q': _search.trim()});
        final batchMap = RemsApi.asMap(batchRaw);
        if (!mounted) return;
        setState(() {
          _contacts = RemsApi.asMapList(batchMap['results']);
        });
      } else {
        final query = <String, String>{};
        if (_search.trim().isNotEmpty) query['search'] = _search.trim();
        if (_tempFilter != 'all') query['temperature'] = _tempFilter;
        if (_stageFilter != 'all') query['stage'] = _stageFilter;

        final raw = await _api.getJson('/api/crm/overview', query: query);
        final map = RemsApi.asMap(raw);
        if (!mounted) return;
        setState(() {
          _summary = RemsApi.asMap(map['summary']);
          _contacts = RemsApi.asMapList(map['contacts']);
          _deals = RemsApi.asMapList(map['deals']);
          _activities = RemsApi.asMapList(map['activities']);
          _funnel = RemsApi.asMapList(map['funnel']);
          _leaderboard = RemsApi.asMapList(map['agent_leaderboard']);
        });
      }

      await Future.wait([
        _fetchScreenings(),
        _fetchPortals(),
        _fetchLifecycle(),
      ]);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _fetchScreenings() async {
    try {
      final raw = await _api.getJson('/api/crm/screenings');
      if (!mounted) return;
      setState(() => _screenings = RemsApi.asMapList(RemsApi.asMap(raw)['screenings']));
    } catch (_) {}
  }

  Future<void> _fetchPortals() async {
    try {
      final raw = await _api.getJson('/api/crm/portals');
      final map = RemsApi.asMap(raw);
      if (!mounted) return;
      setState(() {
        _portalRequests = RemsApi.asMapList(map['requests']);
        _portalSummary = RemsApi.asMap(map['summary']);
      });
    } catch (_) {}
  }

  Future<void> _fetchLifecycle() async {
    try {
      final raw = await _api.getJson('/api/crm/lifecycle');
      final map = RemsApi.asMap(raw);
      if (!mounted) return;
      setState(() {
        _checklists = RemsApi.asMapList(map['checklists']);
        _renewals = RemsApi.asMapList(map['renewals']);
        _vacantUnits = RemsApi.asMapList(map['vacant_units']);
        _messageLogs = RemsApi.asMapList(map['message_logs']);
      });
    } catch (_) {}
  }

  String _prettyStage(String s) =>
      s.split('_').map((w) => w.isEmpty ? w : '${w[0].toUpperCase()}${w.substring(1)}').join(' ');

  Widget _contactNameWidget(Map<String, dynamic> contact, {String suffix = ''}) {
    final fullName = (contact['full_name'] ?? 'Contact').toString();
    final hasArrears = contact['has_arrears'] == true || RemsApi.parseDouble(contact['arrears_amount']) > 0;
    final arrearsAmt = RemsApi.parseDouble(contact['arrears_amount']);

    if (!hasArrears) {
      return Text('$fullName$suffix', style: const TextStyle(fontWeight: FontWeight.w600));
    }

    return Wrap(
      crossAxisAlignment: WrapCrossAlignment.center,
      spacing: 8,
      runSpacing: 4,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
          decoration: BoxDecoration(
            color: Colors.red.shade700,
            borderRadius: BorderRadius.circular(6),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.warning_amber_rounded, color: Colors.white, size: 15),
              const SizedBox(width: 5),
              Text(
                '$fullName$suffix',
                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700),
              ),
            ],
          ),
        ),
        Text(
          'Arrears: ${RemsApi.formatKes(arrearsAmt)}',
          style: TextStyle(color: Colors.red.shade700, fontWeight: FontWeight.w700, fontSize: 12),
        ),
      ],
    );
  }

  Future<void> _downloadClientPdf(Map<String, dynamic> contact) async {
    final ulid = (contact['ulid'] ?? '').toString();
    final name = (contact['full_name'] ?? 'client').toString();
    if (ulid.isEmpty) return;

    try {
      final bytes = await _api.getBytes('/api/crm/contacts/$ulid/history.pdf');
      final baseDir = Platform.environment['USERPROFILE'] ?? Directory.current.path;
      final downloadsDir = Directory('$baseDir\\Downloads');
      final targetDir = downloadsDir.existsSync() ? downloadsDir : Directory.current;
      final slug = name.toLowerCase().replaceAll(RegExp(r'[^a-z0-9]+'), '-').replaceAll(RegExp(r'^-|-$'), '');
      final fileName = '${slug.isEmpty ? 'client' : slug}-history-summary.pdf';
      final outFile = File('${targetDir.path}\\$fileName');
      await outFile.writeAsBytes(bytes, flush: true);

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('PDF saved to ${outFile.path}')),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('PDF download failed: $e')),
        );
      }
    }
  }

  Future<void> _openLeadCaptureDialog() async {
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final locCtrl = TextEditingController(text: 'Kilimani');
    final budgetCtrl = TextEditingController(text: '75000');
    String source = 'website';
    String prefType = 'apartment';

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Capture Lead & Auto-Route Agent'),
          content: SizedBox(
            width: 450,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Full Name *')),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(child: TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone'))),
                    const SizedBox(width: 10),
                    Expanded(child: TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Email'))),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: source,
                        decoration: const InputDecoration(labelText: 'Lead Channel'),
                        items: const [
                          DropdownMenuItem(value: 'website', child: Text('Website Form')),
                          DropdownMenuItem(value: 'portal', child: Text('Property Portal')),
                          DropdownMenuItem(value: 'walk_in', child: Text('Walk-In')),
                          DropdownMenuItem(value: 'referral', child: Text('Referral')),
                        ],
                        onChanged: (v) => setDlg(() => source = v ?? 'website'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: prefType,
                        decoration: const InputDecoration(labelText: 'Property Type'),
                        items: const [
                          DropdownMenuItem(value: 'apartment', child: Text('Apartment')),
                          DropdownMenuItem(value: 'commercial', child: Text('Commercial')),
                          DropdownMenuItem(value: 'land', child: Text('Land')),
                        ],
                        onChanged: (v) => setDlg(() => prefType = v ?? 'apartment'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(child: TextField(controller: locCtrl, decoration: const InputDecoration(labelText: 'Location'))),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: budgetCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Max Budget (KES)'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('CAPTURE & ROUTE')),
          ],
        ),
      ),
    );

    if (ok != true || nameCtrl.text.trim().isEmpty) return;

    final res = await _api.postJson('/api/crm/leads/capture', {
      'full_name': nameCtrl.text.trim(),
      'phone': phoneCtrl.text.trim(),
      'email': emailCtrl.text.trim(),
      'lead_source': source,
      'preferred_property_type': prefType,
      'preferred_locations': locCtrl.text.trim(),
      'budget_min': RemsApi.parseDouble(budgetCtrl.text) * 0.75,
      'budget_max': RemsApi.parseDouble(budgetCtrl.text),
    });
    final agent = RemsApi.asMap(res)['routed_agent'] ?? 'Assigned Agent';
    await _fetchOverview();
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Lead captured & routed to $agent')));
    }
  }

  Future<void> _runDripFollowUps() async {
    final res = await _api.postJson('/api/crm/drip/run', {});
    final count = RemsApi.parseInt(RemsApi.asMap(res)['dispatched_drip_count']);
    await _fetchOverview();
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Dispatched $count drip follow-up link(s)')));
    }
  }

  Future<void> _openDirectEmailDialog({Map<String, dynamic>? contact}) async {
    final emailCtrl = TextEditingController(text: (contact?['email'] ?? '').toString());
    final nameCtrl = TextEditingController(text: (contact?['full_name'] ?? '').toString());
    final subjectCtrl = TextEditingController(text: 'Property Portfolio & Lease Update');
    final bodyCtrl = TextEditingController(
      text: 'Hello {name},\n\nFollowing up regarding your property & lease account with Acme Property Management.\n\nBest regards,\nAcme Agency Team',
    );

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(contact != null ? 'Direct Email · ${contact['full_name']}' : 'Send Direct Email'),
        content: SizedBox(
          width: 480,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                children: [
                  Expanded(child: TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Recipient Name'))),
                  const SizedBox(width: 10),
                  Expanded(child: TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Recipient Email *'))),
                ],
              ),
              const SizedBox(height: 10),
              TextField(controller: subjectCtrl, decoration: const InputDecoration(labelText: 'Subject *')),
              const SizedBox(height: 10),
              TextField(
                controller: bodyCtrl,
                maxLines: 5,
                decoration: const InputDecoration(
                  labelText: 'Message Body (supports {name}, {company}, {lease_start}, {due_day})',
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
          FilledButton.icon(
            onPressed: () => Navigator.pop(ctx, true),
            icon: const Icon(Icons.send_rounded, size: 16),
            label: const Text('SEND EMAIL'),
          ),
        ],
      ),
    );

    if (ok != true || emailCtrl.text.trim().isEmpty || subjectCtrl.text.trim().isEmpty) return;

    try {
      final res = await _api.postJson('/api/crm/email/direct', {
        'contact_ulid': contact?['ulid'],
        'to_email': emailCtrl.text.trim(),
        'recipient_name': nameCtrl.text.trim(),
        'subject': subjectCtrl.text.trim(),
        'body': bodyCtrl.text.trim(),
      });
      final status = RemsApi.asMap(res)['status'] ?? 'sent';
      await _fetchOverview();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Email logged & dispatched to ${emailCtrl.text.trim()} ($status)')),
        );
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Email error: $e')));
    }
  }

  Future<void> _openMassBroadcastDialog({String initialChannel = 'whatsapp'}) async {
    String channel = initialChannel;
    String roleFilter = 'all';
    final subjectCtrl = TextEditingController(text: 'Important Notice · Acme Property Management');
    final extraPhonesCtrl = TextEditingController();
    final msgCtrl = TextEditingController(
      text: 'Hello {name}, monthly {occupancy_type} notice: your due day is day {due_day}. Thank you.',
    );

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Mass SMS & Free WhatsApp Link Broadcast'),
          content: SizedBox(
            width: 500,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: channel,
                        decoration: const InputDecoration(labelText: 'Channel'),
                        items: const [
                          DropdownMenuItem(value: 'whatsapp', child: Text('Mass WhatsApp (Free wa.me Links)')),
                          DropdownMenuItem(value: 'sms', child: Text('Mass SMS (Bulk-SMS Ready)')),
                        ],
                        onChanged: (v) => setDlg(() => channel = v ?? 'whatsapp'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: roleFilter,
                        decoration: const InputDecoration(labelText: 'Target Audience'),
                        items: const [
                          DropdownMenuItem(value: 'all', child: Text('All Contacts with Phone')),
                          DropdownMenuItem(value: 'tenant', child: Text('Tenants Only')),
                          DropdownMenuItem(value: 'prospect', child: Text('Prospects / Leads')),
                          DropdownMenuItem(value: 'landlord', child: Text('Property Owners / Landlords')),
                          DropdownMenuItem(value: 'buyer', child: Text('Buyers')),
                        ],
                        onChanged: (v) => setDlg(() => roleFilter = v ?? 'all'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: subjectCtrl, decoration: const InputDecoration(labelText: 'Campaign Label')),
                const SizedBox(height: 10),
                TextField(
                  controller: extraPhonesCtrl,
                  decoration: const InputDecoration(labelText: 'Additional Numbers (optional, comma-separated)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: msgCtrl,
                  maxLines: 4,
                  decoration: const InputDecoration(
                    labelText: 'Message (merge tags: {name}, {company}, {occupancy_type}, {lease_start}, {due_day})',
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton.icon(
              onPressed: () => Navigator.pop(ctx, true),
              icon: const Icon(Icons.campaign_rounded, size: 18),
              label: Text(channel == 'sms' ? 'QUEUE / SEND SMS' : 'GENERATE WA BROADCAST'),
            ),
          ],
        ),
      ),
    );

    if (ok != true || msgCtrl.text.trim().isEmpty) return;

    try {
      final res = await _api.postJson('/api/crm/campaigns/mass', {
        'channel': channel,
        'role_filter': roleFilter,
        'subject': subjectCtrl.text.trim(),
        'extra_phones': extraPhonesCtrl.text.trim(),
        'message': msgCtrl.text.trim(),
      });
      final count = RemsApi.parseInt(RemsApi.asMap(res)['dispatched_count']);
      await _fetchOverview();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Processed $count ${channel.toUpperCase()} message(s).')),
        );
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Broadcast error: $e')));
    }
  }

  Future<void> _openClientDossier(Map<String, dynamic> contact) async {
    final ulid = (contact['ulid'] ?? '').toString();
    final name = (contact['full_name'] ?? 'Client').toString();
    if (ulid.isEmpty) return;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => FutureBuilder<dynamic>(
          future: _api.getJson('/api/crm/contacts/$ulid/dossier'),
          builder: (ctx, snap) {
            final data = RemsApi.asMap(snap.data);
            final analytics = RemsApi.asMap(data['analytics']);
            final cases = RemsApi.asMapList(data['cases']);
            final payments = RemsApi.asMapList(data['payments']);
            final workOrders = RemsApi.asMapList(data['work_orders']);
            final messages = RemsApi.asMapList(data['messages']);

            return AlertDialog(
              title: Row(
                children: [
                  Expanded(child: _contactNameWidget(contact, suffix: ' · 360° Dossier')),
                  OutlinedButton.icon(
                    onPressed: () => _downloadClientPdf(contact),
                    icon: const Icon(Icons.picture_as_pdf_outlined, size: 16),
                    label: const Text('Download PDF'),
                  ),
                  const SizedBox(width: 8),
                  OutlinedButton.icon(
                    onPressed: () async {
                      await _openNewCaseOrPlanDialog(ulid, name);
                      setModalState(() {});
                    },
                    icon: const Icon(Icons.add_circle_outline, size: 16),
                    label: const Text('Add Case / Pay Plan'),
                  ),
                ],
              ),
              content: SizedBox(
                width: 680,
                height: 460,
                child: snap.connectionState == ConnectionState.waiting
                    ? const Center(child: CircularProgressIndicator())
                    : snap.hasError
                        ? Text('Error: ${snap.error}')
                        : ListView(
                            children: [
                              Wrap(
                                spacing: 10,
                                runSpacing: 10,
                                children: [
                                  _miniStat('Total Billed', RemsApi.formatKes(RemsApi.parseDouble(analytics['total_billed']))),
                                  _miniStat('Total Paid', RemsApi.formatKes(RemsApi.parseDouble(analytics['total_paid']))),
                                  _miniStat('Arrears', RemsApi.formatKes(RemsApi.parseDouble(analytics['arrears']))),
                                  _miniStat('Collection Rate', '${RemsApi.parseDouble(analytics['collection_rate']).toStringAsFixed(1)}%'),
                                  _miniStat('Open Cases', '${RemsApi.parseInt(analytics['open_cases_count'])}'),
                                  _miniStat('Complaints', '${RemsApi.parseInt(analytics['complaints_count'])}'),
                                  _miniStat('Pay Plans', '${RemsApi.parseInt(analytics['active_pay_plans'])}'),
                                  _miniStat('Messages Sent', '${RemsApi.parseInt(analytics['messages_sent'])}'),
                                ],
                              ),
                              const SizedBox(height: 16),
                              const Text('Cases, Complaints & Payment Plans', style: TextStyle(fontWeight: FontWeight.w700)),
                              const SizedBox(height: 6),
                              if (cases.isEmpty)
                                const Text('No cases or payment plans recorded.')
                              else
                                ...cases.map((raw) {
                                  final cs = RemsApi.asMap(raw);
                                  final inst = RemsApi.parseDouble(cs['agreed_installment']);
                                  return ListTile(
                                    dense: true,
                                    title: Text('[${(cs['case_type'] ?? '').toString().toUpperCase()}] ${cs['title'] ?? ''}'),
                                    subtitle: Text(
                                      '${cs['description'] ?? ''}${inst > 0 ? ' · Installment: ${RemsApi.formatKes(inst)}' : ''}',
                                    ),
                                    trailing: StatusPill(status: (cs['status'] ?? 'open').toString().toUpperCase()),
                                  );
                                }),
                              const Divider(height: 20),
                              const Text('Recent Payments & Maintenance Work Orders', style: TextStyle(fontWeight: FontWeight.w700)),
                              const SizedBox(height: 6),
                              ...payments.take(5).map((raw) {
                                final p = RemsApi.asMap(raw);
                                return ListTile(
                                  dense: true,
                                  title: Text('Payment ${p['transaction_reference'] ?? 'TXN'} (${p['payment_method'] ?? 'M-Pesa'})'),
                                  subtitle: Text(RemsApi.formatKes(RemsApi.parseDouble(p['amount']))),
                                  trailing: StatusPill(status: (p['status'] ?? 'completed').toString().toUpperCase()),
                                );
                              }),
                              ...workOrders.take(5).map((raw) {
                                final w = RemsApi.asMap(raw);
                                return ListTile(
                                  dense: true,
                                  title: Text('Work Order: ${w['title'] ?? ''}'),
                                  subtitle: Text(w['description']?.toString() ?? ''),
                                  trailing: StatusPill(status: (w['status'] ?? 'pending').toString().toUpperCase()),
                                );
                              }),
                              if (payments.isEmpty && workOrders.isEmpty)
                                const Text('No linked ledger payments or work orders found.'),
                              const Divider(height: 20),
                              const Text('Communication History (Email / SMS / WhatsApp)', style: TextStyle(fontWeight: FontWeight.w700)),
                              const SizedBox(height: 6),
                              if (messages.isEmpty)
                                const Text('No messages logged yet.')
                              else
                                ...messages.take(8).map((raw) {
                                  final m = RemsApi.asMap(raw);
                                  final waLink = (m['action_url'] ?? '').toString();
                                  return ListTile(
                                    dense: true,
                                    title: Text('[${(m['channel'] ?? '').toString().toUpperCase()}] ${m['subject'] ?? ''}'),
                                    subtitle: Text(
                                      waLink.isEmpty ? (m['body']?.toString() ?? '') : '${m['body'] ?? ''}\nFree WA Link: $waLink',
                                      maxLines: 3,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    isThreeLine: waLink.isNotEmpty,
                                    trailing: StatusPill(status: (m['status'] ?? 'sent').toString().toUpperCase()),
                                  );
                                }),
                            ],
                          ),
              ),
              actions: [
                TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('CLOSE')),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _miniStat(String label, String value) {
    return Container(
      width: 155,
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: Colors.grey.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 11)),
          const SizedBox(height: 4),
          Text(value, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
        ],
      ),
    );
  }

  Future<void> _openNewCaseOrPlanDialog(String contactUlid, String clientName) async {
    String type = 'payment_plan';
    String priority = 'medium';
    final titleCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final instCtrl = TextEditingController(text: '25000');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text('Log Case / Complaint / Pay Plan · $clientName'),
          content: SizedBox(
            width: 420,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: type,
                        decoration: const InputDecoration(labelText: 'Record Type'),
                        items: const [
                          DropdownMenuItem(value: 'payment_plan', child: Text('Payment Plan')),
                          DropdownMenuItem(value: 'complaint', child: Text('Complaint')),
                          DropdownMenuItem(value: 'dispute', child: Text('Dispute / Case')),
                          DropdownMenuItem(value: 'billing_query', child: Text('Billing Query')),
                        ],
                        onChanged: (v) => setDlg(() => type = v ?? 'payment_plan'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: priority,
                        decoration: const InputDecoration(labelText: 'Priority'),
                        items: const [
                          DropdownMenuItem(value: 'low', child: Text('Low')),
                          DropdownMenuItem(value: 'medium', child: Text('Medium')),
                          DropdownMenuItem(value: 'high', child: Text('High')),
                          DropdownMenuItem(value: 'urgent', child: Text('Urgent')),
                        ],
                        onChanged: (v) => setDlg(() => priority = v ?? 'medium'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Title *')),
                const SizedBox(height: 10),
                if (type == 'payment_plan') ...[
                  TextField(
                    controller: instCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Agreed Installment (KES)'),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(controller: descCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Details')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE')),
          ],
        ),
      ),
    );

    if (ok != true || titleCtrl.text.trim().isEmpty) return;

    await _api.postJson('/api/crm/contacts/$contactUlid/cases', {
      'case_type': type,
      'title': titleCtrl.text.trim(),
      'description': descCtrl.text.trim(),
      'priority': priority,
      'agreed_installment': type == 'payment_plan' ? RemsApi.parseDouble(instCtrl.text) : 0,
    });
    await _fetchOverview();
  }

  Future<void> _openEditLeaseReminderDialog(Map<String, dynamic> contact) async {
    final ulid = (contact['ulid'] ?? '').toString();
    final name = (contact['full_name'] ?? 'Client').toString();
    final rawDate = (contact['lease_start_date'] ?? '').toString();
    final initialDate = rawDate.length >= 10 ? rawDate.substring(0, 10) : DateTime.now().toIso8601String().substring(0, 10);

    final startCtrl = TextEditingController(text: initialDate);
    final dayCtrl = TextEditingController(text: (contact['billing_day'] ?? 5).toString());
    final offsetCtrl = TextEditingController(text: (contact['reminder_days_before'] ?? 3).toString());
    final tplCtrl = TextEditingController(
      text: (contact['whatsapp_template'] ??
              'Hello {name}, monthly {occupancy_type} reminder: your agreement (started {lease_start}) is due on day {due_day}. Thank you.')
          .toString(),
    );
    String occupancyType = (contact['occupancy_type'] ?? 'rental').toString().toLowerCase() == 'lease' ? 'lease' : 'rental';
    bool enabled = contact['auto_whatsapp_enabled'] != false;

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text('Monthly WhatsApp Reminder Schedule · $name'),
          content: SizedBox(
            width: 470,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Enable Monthly WhatsApp Reminders (Free wa.me Link)'),
                  value: enabled,
                  onChanged: (v) => setDlg(() => enabled = v),
                ),
                const SizedBox(height: 8),
                DropdownButtonFormField<String>(
                  initialValue: occupancyType,
                  decoration: const InputDecoration(labelText: 'Agreement Type (Rental ~90% / Lease ~10%)'),
                  items: const [
                    DropdownMenuItem(value: 'rental', child: Text('Rental (Monthly Residential / Standard)')),
                    DropdownMenuItem(value: 'lease', child: Text('Lease (Commercial / Fixed-Term)')),
                  ],
                  onChanged: (v) => setDlg(() => occupancyType = v ?? 'rental'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: startCtrl,
                        decoration: const InputDecoration(labelText: 'Start Date (YYYY-MM-DD)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: dayCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Monthly Billing Day (1-31)'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: offsetCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Send Reminder X Days Before Due Date'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: tplCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Template ({name}, {occupancy_type}, {lease_start}, {due_day})'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('UPDATE SCHEDULE')),
          ],
        ),
      ),
    );

    if (ok != true || ulid.isEmpty) return;

    try {
      await _api.putJson('/api/crm/contacts/$ulid/lease-reminder', {
        'occupancy_type': occupancyType,
        'lease_start_date': startCtrl.text.trim(),
        'billing_day': int.tryParse(dayCtrl.text.trim()) ?? 5,
        'reminder_days_before': int.tryParse(offsetCtrl.text.trim()) ?? 3,
        'auto_whatsapp_enabled': enabled,
        'whatsapp_template': tplCtrl.text.trim(),
      });
      await _fetchOverview();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Updated monthly reminder schedule for $name')),
        );
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
    }
  }

  Future<void> _triggerWhatsappReminders({String? contactUlid, bool forceAll = false}) async {
    try {
      final res = await _api.postJson('/api/crm/reminders/whatsapp/run', {
        ?(contactUlid != null ? 'contact_ulid' : null): contactUlid,
        'occupancy_type': _agreementFilter,
        'force_all': forceAll,
      });
      final count = RemsApi.parseInt(RemsApi.asMap(res)['triggered_count']);
      await _fetchOverview();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Generated $count monthly WhatsApp reminder link(s) at zero API cost.')),
        );
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
    }
  }

  Future<void> _openActivityDialog({Map<String, dynamic>? contact}) async {
    if (_contacts.isEmpty && contact == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Add a CRM contact first.')));
      return;
    }

    String selectedUlid = (contact?['ulid'] ?? RemsApi.asMap(_contacts.first)['ulid'] ?? '').toString();
    final contactLabel = (contact?['full_name'] ?? '').toString();
    String activityType = 'viewing';
    String outcome = 'interested';
    final subjCtrl = TextEditingController(
      text: contactLabel.isEmpty ? '' : 'Follow-up with $contactLabel',
    );
    final detailsCtrl = TextEditingController();

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(contactLabel.isEmpty ? 'Log CRM Activity' : 'Log Activity · $contactLabel'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 440,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (contact == null) ...[
                    DropdownButtonFormField<String>(
                      initialValue: selectedUlid,
                      decoration: const InputDecoration(labelText: 'Client / Contact'),
                      items: _contacts.map<DropdownMenuItem<String>>((c) {
                        final m = RemsApi.asMap(c);
                        return DropdownMenuItem<String>(
                          value: (m['ulid'] ?? '').toString(),
                          child: Text((m['full_name'] ?? 'Contact').toString()),
                        );
                      }).toList(),
                      onChanged: (v) => setDlg(() => selectedUlid = v ?? selectedUlid),
                    ),
                    const SizedBox(height: 10),
                  ],
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: activityType,
                          decoration: const InputDecoration(labelText: 'Activity Type'),
                          items: const [
                            DropdownMenuItem(value: 'viewing', child: Text('Site Viewing')),
                            DropdownMenuItem(value: 'call', child: Text('Phone Call')),
                            DropdownMenuItem(value: 'whatsapp', child: Text('WhatsApp')),
                            DropdownMenuItem(value: 'email', child: Text('Email')),
                            DropdownMenuItem(value: 'task', child: Text('Follow-Up Task')),
                          ],
                          onChanged: (v) => setDlg(() => activityType = v ?? activityType),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: outcome,
                          decoration: const InputDecoration(labelText: 'Outcome'),
                          items: const [
                            DropdownMenuItem(value: 'interested', child: Text('Interested')),
                            DropdownMenuItem(value: 'follow_up_needed', child: Text('Follow-Up Needed')),
                            DropdownMenuItem(value: 'offer_made', child: Text('Offer / Terms Sent')),
                            DropdownMenuItem(value: 'no_answer', child: Text('No Answer')),
                          ],
                          onChanged: (v) => setDlg(() => outcome = v ?? outcome),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: subjCtrl, decoration: const InputDecoration(labelText: 'Subject *')),
                  const SizedBox(height: 10),
                  TextField(
                    controller: detailsCtrl,
                    maxLines: 3,
                    decoration: const InputDecoration(labelText: 'Notes & Next Action'),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton.icon(
              onPressed: () => Navigator.pop(ctx, true),
              icon: const Icon(Icons.check_circle_outline, size: 16),
              label: const Text('SAVE ACTIVITY'),
            ),
          ],
        ),
      ),
    );

    if (ok != true || subjCtrl.text.trim().isEmpty) return;

    try {
      await _api.postJson('/api/crm/activities', {
        'contact_ulid': selectedUlid,
        'activity_type': activityType,
        'outcome': outcome,
        'subject': subjCtrl.text.trim(),
        'details': detailsCtrl.text.trim(),
        'due_at': DateTime.now().add(const Duration(days: 30)).toIso8601String(),
      });
      await _fetchOverview();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('CRM activity logged.')));
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
    }
  }

  Future<void> _openContactDialog({Map<String, dynamic>? existing}) async {
    final isEdit = existing != null;
    final nameCtrl = TextEditingController(text: (existing?['full_name'] ?? '').toString());
    final companyCtrl = TextEditingController(text: (existing?['company_name'] ?? '').toString());
    final phoneCtrl = TextEditingController(text: (existing?['phone'] ?? '').toString());
    final emailCtrl = TextEditingController(text: (existing?['email'] ?? '').toString());
    final kraCtrl = TextEditingController(text: (existing?['kra_pin'] ?? '').toString());
    final locCtrl = TextEditingController(text: (existing?['preferred_locations'] ?? 'Nairobi').toString());
    final minBudgetCtrl = TextEditingController(
      text: existing != null ? RemsApi.parseDouble(existing['budget_min']).toStringAsFixed(0) : '50000',
    );
    final maxBudgetCtrl = TextEditingController(
      text: existing != null ? RemsApi.parseDouble(existing['budget_max']).toStringAsFixed(0) : '95000',
    );
    final agentCtrl = TextEditingController(text: (existing?['assigned_agent'] ?? 'John Kamau').toString());
    final notesCtrl = TextEditingController(text: (existing?['notes'] ?? '').toString());

    String role = (existing?['contact_role'] ?? 'prospect').toString();
    String stage = (existing?['lifecycle_stage'] ?? 'lead').toString();
    String source = (existing?['lead_source'] ?? 'referral').toString();
    String prefType = (existing?['preferred_property_type'] ?? 'apartment').toString();

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(isEdit ? 'Edit CRM Contact & Lead Profile' : 'New CRM Contact / Lead'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 480,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      Expanded(child: TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Full Name *'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: companyCtrl, decoration: const InputDecoration(labelText: 'Company / Org'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone (+254...)'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Email'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: role,
                          decoration: const InputDecoration(labelText: 'Role'),
                          items: const [
                            DropdownMenuItem(value: 'prospect', child: Text('Prospect')),
                            DropdownMenuItem(value: 'tenant', child: Text('Tenant')),
                            DropdownMenuItem(value: 'landlord', child: Text('Landlord / Owner')),
                            DropdownMenuItem(value: 'buyer', child: Text('Buyer')),
                            DropdownMenuItem(value: 'agent', child: Text('Agent')),
                          ],
                          onChanged: (v) => setDlg(() => role = v ?? 'prospect'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: stage,
                          decoration: const InputDecoration(labelText: 'Lifecycle'),
                          items: const [
                            DropdownMenuItem(value: 'lead', child: Text('Lead')),
                            DropdownMenuItem(value: 'prospect', child: Text('Prospect')),
                            DropdownMenuItem(value: 'active_client', child: Text('Active Client')),
                            DropdownMenuItem(value: 'past_client', child: Text('Past Client')),
                          ],
                          onChanged: (v) => setDlg(() => stage = v ?? 'lead'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: source,
                          decoration: const InputDecoration(labelText: 'Lead Source'),
                          items: const [
                            DropdownMenuItem(value: 'referral', child: Text('Referral')),
                            DropdownMenuItem(value: 'website', child: Text('Website')),
                            DropdownMenuItem(value: 'portal', child: Text('Property Portal')),
                            DropdownMenuItem(value: 'walk_in', child: Text('Walk-In')),
                            DropdownMenuItem(value: 'social', child: Text('Social / Ads')),
                          ],
                          onChanged: (v) => setDlg(() => source = v ?? 'referral'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: prefType,
                          decoration: const InputDecoration(labelText: 'Preferred Type'),
                          items: const [
                            DropdownMenuItem(value: 'apartment', child: Text('Apartment')),
                            DropdownMenuItem(value: 'commercial', child: Text('Commercial')),
                            DropdownMenuItem(value: 'land', child: Text('Land')),
                          ],
                          onChanged: (v) => setDlg(() => prefType = v ?? 'apartment'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: locCtrl, decoration: const InputDecoration(labelText: 'Preferred Area / City'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: kraCtrl, decoration: const InputDecoration(labelText: 'KRA PIN'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: minBudgetCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Budget Min (KES)'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: maxBudgetCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Budget Max (KES)'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: agentCtrl, decoration: const InputDecoration(labelText: 'Assigned Agent')),
                  const SizedBox(height: 10),
                  TextField(controller: notesCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Qualification Notes')),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE')),
          ],
        ),
      ),
    );

    if (ok != true || nameCtrl.text.trim().isEmpty) return;

    final payload = <String, dynamic>{
      'full_name': nameCtrl.text.trim(),
      'company_name': companyCtrl.text.trim().isEmpty ? null : companyCtrl.text.trim(),
      'phone': phoneCtrl.text.trim().isEmpty ? null : phoneCtrl.text.trim(),
      'email': emailCtrl.text.trim().isEmpty ? null : emailCtrl.text.trim(),
      'kra_pin': kraCtrl.text.trim().isEmpty ? null : kraCtrl.text.trim(),
      'contact_role': role,
      'lifecycle_stage': stage,
      'lead_source': source,
      'preferred_property_type': prefType,
      'preferred_locations': locCtrl.text.trim().isEmpty ? null : locCtrl.text.trim(),
      'budget_min': RemsApi.parseDouble(minBudgetCtrl.text),
      'budget_max': RemsApi.parseDouble(maxBudgetCtrl.text),
      'assigned_agent': agentCtrl.text.trim().isEmpty ? null : agentCtrl.text.trim(),
      'notes': notesCtrl.text.trim().isEmpty ? null : notesCtrl.text.trim(),
    };

    try {
      if (isEdit) {
        final ulid = (existing['ulid'] ?? '').toString();
        await _api.putJson('/api/crm/contacts/$ulid', payload);
      } else {
        await _api.postJson('/api/crm/contacts', payload);
      }
      await _fetchOverview();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
    }
  }

  Future<void> _openSmartMatcher(Map<String, dynamic> contact) async {
    final ulid = (contact['ulid'] ?? '').toString();
    final name = (contact['full_name'] ?? 'Lead').toString();
    if (ulid.isEmpty) return;

    showDialog<void>(
      context: context,
      builder: (ctx) => FutureBuilder<dynamic>(
        future: _api.getJson('/api/crm/contacts/$ulid/matches'),
        builder: (ctx, snap) {
          final map = RemsApi.asMap(snap.data);
          final matches = RemsApi.asMapList(map['matches']);
          return AlertDialog(
            title: Text('Smart Property Matcher · $name'),
            content: SizedBox(
              width: 540,
              child: snap.connectionState == ConnectionState.waiting
                  ? const SizedBox(height: 140, child: Center(child: CircularProgressIndicator()))
                  : snap.hasError
                      ? Text('Error: ${snap.error}')
                      : matches.isEmpty
                          ? const Text('No vacant units found matching criteria right now.')
                          : ConstrainedBox(
                              constraints: const BoxConstraints(maxHeight: 360),
                              child: ListView.separated(
                                shrinkWrap: true,
                                itemCount: matches.length,
                                separatorBuilder: (_, _) => const Divider(height: 1),
                                itemBuilder: (_, i) {
                                  final m = RemsApi.asMap(matches[i]);
                                  final score = RemsApi.parseInt(m['match_score']);
                                  final reasons = (m['reasons'] as List?)?.join(' · ') ?? '';
                                  return ListTile(
                                    title: Text(
                                      '${m['property_name'] ?? ''} · Unit ${m['unit_number'] ?? ''} ($score% Match)',
                                      style: const TextStyle(fontWeight: FontWeight.w600),
                                    ),
                                    subtitle: Text(
                                      '${m['location'] ?? ''} · ${RemsApi.formatKes(RemsApi.parseDouble(m['rent_amount']))}/mo\n$reasons',
                                    ),
                                    isThreeLine: true,
                                    trailing: FilledButton(
                                      onPressed: () async {
                                        Navigator.pop(ctx);
                                        await _api.postJson('/api/crm/deals', {
                                          'contact_ulid': ulid,
                                          'title': '${m['property_name']} · Unit ${m['unit_number']} Lease',
                                          'deal_type': 'lease',
                                          'stage': 'viewing_scheduled',
                                          'deal_value': RemsApi.parseDouble(m['rent_amount']),
                                          'commission_rate': 7.5,
                                          'assigned_agent': (contact['assigned_agent'] ?? 'John Kamau').toString(),
                                        });
                                        await _fetchOverview();
                                      },
                                      child: const Text('CREATE DEAL'),
                                    ),
                                  );
                                },
                              ),
                            ),
            ),
            actions: [
              TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('CLOSE')),
            ],
          );
        },
      ),
    );
  }

  Future<void> _openDealDialog({Map<String, dynamic>? existing}) async {
    if (_contacts.isEmpty && existing == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Add a CRM contact first.')));
      return;
    }

    final isEdit = existing != null;
    String selectedContactUlid = existing != null
        ? (RemsApi.asMap(existing['contact'])['ulid'] ?? '').toString()
        : (RemsApi.asMap(_contacts.first)['ulid'] ?? '').toString();
    final titleCtrl = TextEditingController(text: (existing?['title'] ?? '').toString());
    final valueCtrl = TextEditingController(
      text: existing != null ? RemsApi.parseDouble(existing['deal_value']).toStringAsFixed(0) : '75000',
    );
    final commCtrl = TextEditingController(
      text: existing != null ? RemsApi.parseDouble(existing['commission_rate']).toStringAsFixed(1) : '7.5',
    );
    final agentCtrl = TextEditingController(text: (existing?['assigned_agent'] ?? 'John Kamau').toString());
    final notesCtrl = TextEditingController(text: (existing?['notes'] ?? '').toString());
    String stage = (existing?['stage'] ?? 'inquiry').toString();
    String dealType = (existing?['deal_type'] ?? 'rental').toString();

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(isEdit ? 'Update Pipeline Deal' : 'New Pipeline Opportunity'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 440,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (!isEdit) ...[
                    DropdownButtonFormField<String>(
                      initialValue: selectedContactUlid,
                      decoration: const InputDecoration(labelText: 'Client / Lead'),
                      items: _contacts.map<DropdownMenuItem<String>>((c) {
                        final m = RemsApi.asMap(c);
                        return DropdownMenuItem<String>(
                          value: (m['ulid'] ?? '').toString(),
                          child: Text('${m['full_name'] ?? 'Contact'} (${m['contact_role'] ?? ''})'),
                        );
                      }).toList(),
                      onChanged: (v) => setDlg(() => selectedContactUlid = v ?? selectedContactUlid),
                    ),
                    const SizedBox(height: 10),
                  ],
                  TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Opportunity Title *')),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: stage,
                          decoration: const InputDecoration(labelText: 'Pipeline Stage'),
                          items: _stages
                              .map((s) => DropdownMenuItem<String>(value: s, child: Text(_prettyStage(s))))
                              .toList(),
                          onChanged: (v) => setDlg(() => stage = v ?? stage),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: dealType,
                          decoration: const InputDecoration(labelText: 'Mandate Type'),
                          items: const [
                            DropdownMenuItem(value: 'rental', child: Text('Rental')),
                            DropdownMenuItem(value: 'lease', child: Text('Lease')),
                            DropdownMenuItem(value: 'sale', child: Text('Sale')),
                            DropdownMenuItem(value: 'management', child: Text('Management')),
                          ],
                          onChanged: (v) => setDlg(() => dealType = v ?? 'rental'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: valueCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Deal Value (KES)'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: commCtrl,
                          keyboardType: const TextInputType.numberWithOptions(decimal: true),
                          decoration: const InputDecoration(labelText: 'Commission %'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: agentCtrl, decoration: const InputDecoration(labelText: 'Assigned Agent')),
                  const SizedBox(height: 10),
                  TextField(controller: notesCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Deal Notes')),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE')),
          ],
        ),
      ),
    );

    if (ok != true || titleCtrl.text.trim().isEmpty) return;

    try {
      if (isEdit) {
        final ulid = (existing['ulid'] ?? '').toString();
        await _api.putJson('/api/crm/deals/$ulid', {
          'title': titleCtrl.text.trim(),
          'deal_type': dealType,
          'stage': stage,
          'deal_value': RemsApi.parseDouble(valueCtrl.text),
          'commission_rate': RemsApi.parseDouble(commCtrl.text),
          'assigned_agent': agentCtrl.text.trim(),
          'notes': notesCtrl.text.trim(),
        });
      } else {
        await _api.postJson('/api/crm/deals', {
          'contact_ulid': selectedContactUlid,
          'title': titleCtrl.text.trim(),
          'deal_type': dealType,
          'stage': stage,
          'deal_value': RemsApi.parseDouble(valueCtrl.text),
          'commission_rate': RemsApi.parseDouble(commCtrl.text),
          'assigned_agent': agentCtrl.text.trim(),
          'notes': notesCtrl.text.trim(),
        });
      }
      await _fetchOverview();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Error: $e')));
    }
  }

  Future<void> _openNewScreeningDialog() async {
    if (_contacts.isEmpty) return;
    String contactUlid = (RemsApi.asMap(_contacts.first)['ulid'] ?? '').toString();
    String bgStatus = 'passed';
    String creditStatus = 'approved';
    String refStatus = 'verified';
    final scoreCtrl = TextEditingController(text: '710');
    final refCtrl = TextEditingController(text: 'Previous Landlord · +254700112233');
    final notesCtrl = TextEditingController();

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Run Applicant Screening (Background, Credit & Reference)'),
          content: SizedBox(
            width: 470,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: contactUlid,
                  decoration: const InputDecoration(labelText: 'Applicant'),
                  items: _contacts.map<DropdownMenuItem<String>>((raw) {
                    final m = RemsApi.asMap(raw);
                    return DropdownMenuItem<String>(value: (m['ulid'] ?? '').toString(), child: Text((m['full_name'] ?? '').toString()));
                  }).toList(),
                  onChanged: (v) => setDlg(() => contactUlid = v ?? contactUlid),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: bgStatus,
                        decoration: const InputDecoration(labelText: 'Background Check'),
                        items: const [
                          DropdownMenuItem(value: 'passed', child: Text('Passed')),
                          DropdownMenuItem(value: 'pending', child: Text('Pending')),
                          DropdownMenuItem(value: 'flagged', child: Text('Flagged')),
                          DropdownMenuItem(value: 'failed', child: Text('Failed')),
                        ],
                        onChanged: (v) => setDlg(() => bgStatus = v ?? bgStatus),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: scoreCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Credit Score (300-900)'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: creditStatus,
                        decoration: const InputDecoration(labelText: 'Credit Bureau Status'),
                        items: const [
                          DropdownMenuItem(value: 'approved', child: Text('Approved')),
                          DropdownMenuItem(value: 'conditional', child: Text('Conditional')),
                          DropdownMenuItem(value: 'pending', child: Text('Pending')),
                          DropdownMenuItem(value: 'declined', child: Text('Declined')),
                        ],
                        onChanged: (v) => setDlg(() => creditStatus = v ?? creditStatus),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: refStatus,
                        decoration: const InputDecoration(labelText: 'Reference Check'),
                        items: const [
                          DropdownMenuItem(value: 'verified', child: Text('Verified')),
                          DropdownMenuItem(value: 'pending', child: Text('Pending')),
                          DropdownMenuItem(value: 'issue_found', child: Text('Issue Found')),
                        ],
                        onChanged: (v) => setDlg(() => refStatus = v ?? refStatus),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: refCtrl, decoration: const InputDecoration(labelText: 'Reference Contact')),
                const SizedBox(height: 10),
                TextField(controller: notesCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Screening Notes')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE SCREENING')),
          ],
        ),
      ),
    );

    if (ok != true) return;
    await _api.postJson('/api/crm/screenings', {
      'contact_ulid': contactUlid,
      'background_status': bgStatus,
      'credit_score': int.tryParse(scoreCtrl.text.trim()) ?? 650,
      'credit_status': creditStatus,
      'reference_status': refStatus,
      'reference_contact': refCtrl.text.trim(),
      'notes': notesCtrl.text.trim(),
    });
    await _fetchScreenings();
  }

  Future<void> _openPortalRequestDialog() async {
    String portalType = 'tenant';
    String category = 'maintenance';
    final nameCtrl = TextEditingController();
    final amtCtrl = TextEditingController(text: '0');
    final detailsCtrl = TextEditingController();

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('New Tenant / Owner / Vendor Portal Item'),
          content: SizedBox(
            width: 450,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: portalType,
                        decoration: const InputDecoration(labelText: 'Portal'),
                        items: const [
                          DropdownMenuItem(value: 'tenant', child: Text('Tenant Portal')),
                          DropdownMenuItem(value: 'owner', child: Text('Owner Portal')),
                          DropdownMenuItem(value: 'vendor', child: Text('Vendor Portal')),
                        ],
                        onChanged: (v) => setDlg(() => portalType = v ?? 'tenant'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: category,
                        decoration: const InputDecoration(labelText: 'Category'),
                        items: const [
                          DropdownMenuItem(value: 'maintenance', child: Text('Maintenance Request')),
                          DropdownMenuItem(value: 'payment', child: Text('Rent / Fee Payment')),
                          DropdownMenuItem(value: 'document', child: Text('Lease / Doc Request')),
                          DropdownMenuItem(value: 'statement', child: Text('Owner Statement')),
                          DropdownMenuItem(value: 'payout', child: Text('Owner Payout')),
                          DropdownMenuItem(value: 'approval', child: Text('Owner Approval')),
                          DropdownMenuItem(value: 'vendor_invoice', child: Text('Vendor Invoice')),
                          DropdownMenuItem(value: 'work_order', child: Text('Vendor Work Order')),
                        ],
                        onChanged: (v) => setDlg(() => category = v ?? 'maintenance'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Requester / Vendor Name *')),
                const SizedBox(height: 10),
                TextField(
                  controller: amtCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Amount (KES, if applicable)'),
                ),
                const SizedBox(height: 10),
                TextField(controller: detailsCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Details')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SUBMIT')),
          ],
        ),
      ),
    );

    if (ok != true || nameCtrl.text.trim().isEmpty) return;
    await _api.postJson('/api/crm/portals/requests', {
      'portal_type': portalType,
      'requester_name': nameCtrl.text.trim(),
      'category': category,
      'amount': RemsApi.parseDouble(amtCtrl.text),
      'details': detailsCtrl.text.trim(),
    });
    await _fetchPortals();
  }

  Future<void> _openChecklistOrRenewalDialog({required bool isRenewal}) async {
    if (_contacts.isEmpty) return;
    String contactUlid = (RemsApi.asMap(_contacts.first)['ulid'] ?? '').toString();
    String checkType = 'move_in';
    String agreeType = 'rental';
    final unitCtrl = TextEditingController(text: 'Kilimani Heights · A4');
    final dateCtrl = TextEditingController(text: DateTime.now().add(const Duration(days: 14)).toIso8601String().substring(0, 10));
    final rentCtrl = TextEditingController(text: '75000');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(isRenewal ? 'Schedule Lease / Rental Renewal' : 'Create Move-In / Move-Out Checklist'),
          content: SizedBox(
            width: 440,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: contactUlid,
                  decoration: const InputDecoration(labelText: 'Client'),
                  items: _contacts.map<DropdownMenuItem<String>>((raw) {
                    final m = RemsApi.asMap(raw);
                    return DropdownMenuItem<String>(value: (m['ulid'] ?? '').toString(), child: Text((m['full_name'] ?? '').toString()));
                  }).toList(),
                  onChanged: (v) => setDlg(() => contactUlid = v ?? contactUlid),
                ),
                const SizedBox(height: 10),
                if (!isRenewal)
                  DropdownButtonFormField<String>(
                    initialValue: checkType,
                    decoration: const InputDecoration(labelText: 'Checklist Type'),
                    items: const [
                      DropdownMenuItem(value: 'move_in', child: Text('Move-In Inspection Checklist')),
                      DropdownMenuItem(value: 'move_out', child: Text('Move-Out Handover Checklist')),
                    ],
                    onChanged: (v) => setDlg(() => checkType = v ?? checkType),
                  )
                else
                  DropdownButtonFormField<String>(
                    initialValue: agreeType,
                    decoration: const InputDecoration(labelText: 'Agreement Type'),
                    items: const [
                      DropdownMenuItem(value: 'rental', child: Text('Rental')),
                      DropdownMenuItem(value: 'lease', child: Text('Lease')),
                    ],
                    onChanged: (v) => setDlg(() => agreeType = v ?? agreeType),
                  ),
                const SizedBox(height: 10),
                TextField(controller: unitCtrl, decoration: InputDecoration(labelText: isRenewal ? 'Agreement / Unit Title *' : 'Unit Label *')),
                const SizedBox(height: 10),
                TextField(controller: dateCtrl, decoration: InputDecoration(labelText: isRenewal ? 'Expiry Date (YYYY-MM-DD)' : 'Scheduled Date (YYYY-MM-DD)')),
                if (isRenewal) ...[
                  const SizedBox(height: 10),
                  TextField(controller: rentCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Proposed Monthly Rate (KES)')),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE')),
          ],
        ),
      ),
    );

    if (ok != true || unitCtrl.text.trim().isEmpty) return;

    if (isRenewal) {
      await _api.postJson('/api/crm/lifecycle/renewals', {
        'contact_ulid': contactUlid,
        'agreement_title': unitCtrl.text.trim(),
        'agreement_type': agreeType,
        'current_end_date': dateCtrl.text.trim(),
        'proposed_rent': RemsApi.parseDouble(rentCtrl.text),
      });
    } else {
      await _api.postJson('/api/crm/lifecycle/checklists', {
        'contact_ulid': contactUlid,
        'checklist_type': checkType,
        'unit_label': unitCtrl.text.trim(),
        'scheduled_date': dateCtrl.text.trim(),
      });
    }
    await _fetchLifecycle();
  }

  Future<void> _promoteVacancyUnit(Map<String, dynamic> unit) async {
    final propName = (RemsApi.asMap(unit['property'])['name'] ?? 'Property').toString();
    final unitNum = (unit['unit_number'] ?? 'Unit').toString();
    final rent = RemsApi.parseDouble(unit['rent_amount']);
    final res = await _api.postJson('/api/crm/lifecycle/vacancies/promote', {
      'unit_label': '$propName · Unit $unitNum',
      'rent_amount': rent,
      'role_target': 'prospect',
    });
    final count = RemsApi.parseInt(RemsApi.asMap(res)['promoted_to_count']);
    await _fetchLifecycle();
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Promoted vacancy to $count prospect(s) via free WA links.')));
    }
  }

  Widget _kpiTile(BuildContext context, String label, String value, {Color? accent}) {
    return SizedBox(
      width: 195,
      child: Card(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 4),
              Text(
                value,
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                      color: accent,
                    ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildContactsTab(AppColors palette) {
    if (_contacts.isEmpty) {
      return Center(child: Text('No CRM contacts match your single or batch search.', style: Theme.of(context).textTheme.titleMedium));
    }
    return ListView.separated(
      itemCount: _contacts.length,
      separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
      itemBuilder: (ctx, i) {
        final c = RemsApi.asMap(_contacts[i]);
        final company = (c['company_name'] ?? '').toString();
        final email = (c['email'] ?? '').toString();
        final phone = (c['phone'] ?? '').toString();
        final role = (c['contact_role'] ?? 'prospect').toString().toUpperCase();
        final score = RemsApi.parseInt(c['lead_score']);
        final temp = (c['temperature'] ?? 'warm').toString().toUpperCase();
        final loc = (c['preferred_locations'] ?? 'Any').toString();
        final bMax = RemsApi.parseDouble(c['budget_max']);
        final agent = (c['assigned_agent'] ?? 'Unassigned').toString();

        final suffix = company.isEmpty ? ' · $role (Score $score · $agent)' : ' ($company) · $role (Score $score · $agent)';

        return ListTile(
          contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
          onTap: () => _openClientDossier(c),
          title: _contactNameWidget(c, suffix: suffix),
          subtitle: Text(
            '$phone · ${email.isEmpty ? 'No email' : email} · $loc · Max Budget: ${RemsApi.formatKes(bMax)}',
            style: Theme.of(context).textTheme.bodySmall,
          ),
          trailing: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              StatusPill(status: temp),
              const SizedBox(width: 8),
              OutlinedButton(
                onPressed: () => _openClientDossier(c),
                child: const Text('360° & PDF'),
              ),
              const SizedBox(width: 6),
              OutlinedButton(
                onPressed: () => _openSmartMatcher(c),
                child: const Text('Match'),
              ),
              IconButton(
                tooltip: 'Log Activity',
                icon: const Icon(Icons.add_comment_outlined, size: 18),
                onPressed: () => _openActivityDialog(contact: c),
              ),
              IconButton(
                tooltip: 'Direct Email',
                icon: const Icon(Icons.email_outlined, size: 18),
                onPressed: email.isEmpty ? null : () => _openDirectEmailDialog(contact: c),
              ),
              IconButton(
                tooltip: 'Edit Contact',
                icon: const Icon(Icons.edit_outlined, size: 18),
                onPressed: () => _openContactDialog(existing: c),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildKanbanBoard(AppColors palette) {
    return ListView.separated(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.all(14),
      itemCount: _stages.length,
      separatorBuilder: (_, _) => const SizedBox(width: 12),
      itemBuilder: (ctx, idx) {
        final stage = _stages[idx];
        final stageDeals = _deals.where((raw) => (RemsApi.asMap(raw)['stage'] ?? 'inquiry').toString() == stage).toList();
        return SizedBox(
          width: 275,
          child: Card(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.all(12),
                  child: Row(
                    children: [
                      Expanded(child: Text(_prettyStage(stage).toUpperCase(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12))),
                      Text('${stageDeals.length}', style: const TextStyle(fontWeight: FontWeight.w700)),
                    ],
                  ),
                ),
                Divider(height: 1, color: palette.border),
                Expanded(
                  child: ListView.builder(
                    padding: const EdgeInsets.all(10),
                    itemCount: stageDeals.length,
                    itemBuilder: (_, i) {
                      final d = RemsApi.asMap(stageDeals[i]);
                      final ulid = (d['ulid'] ?? '').toString();
                      final client = (RemsApi.asMap(d['contact'])['full_name'] ?? 'Client').toString();
                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: Padding(
                          padding: const EdgeInsets.all(10),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text((d['title'] ?? 'Deal').toString(), style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                              const SizedBox(height: 4),
                              Text('$client · ${RemsApi.formatKes(RemsApi.parseDouble(d['deal_value']))}', style: Theme.of(context).textTheme.bodySmall),
                              const SizedBox(height: 8),
                              DropdownButton<String>(
                                isExpanded: true,
                                value: _stages.contains(stage) ? stage : 'inquiry',
                                items: _stages.map((s) => DropdownMenuItem(value: s, child: Text('Move to ${_prettyStage(s)}', style: const TextStyle(fontSize: 12)))).toList(),
                                onChanged: (next) async {
                                  if (next == null || next == stage || ulid.isEmpty) return;
                                  await _api.putJson('/api/crm/deals/$ulid', {'stage': next});
                                  await _fetchOverview();
                                },
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildPipelineTab(AppColors palette) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 8),
          child: Row(
            children: [
              SegmentedButton<bool>(
                segments: const [
                  ButtonSegment<bool>(value: true, label: Text('Kanban Board'), icon: Icon(Icons.view_kanban_outlined, size: 15)),
                  ButtonSegment<bool>(value: false, label: Text('List View'), icon: Icon(Icons.view_list_outlined, size: 15)),
                ],
                selected: {_kanbanView},
                onSelectionChanged: (s) => setState(() => _kanbanView = s.first),
              ),
              const Spacer(),
              Text('${_deals.length} active pipeline opportunity(ies)', style: Theme.of(context).textTheme.bodySmall),
            ],
          ),
        ),
        Divider(height: 1, color: palette.border),
        Expanded(
          child: _kanbanView
              ? _buildKanbanBoard(palette)
              : _deals.isEmpty
                  ? Center(child: Text('No pipeline deals match your filter.', style: Theme.of(context).textTheme.titleMedium))
                  : ListView.separated(
                      itemCount: _deals.length,
                      separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                      itemBuilder: (ctx, i) {
                        final d = RemsApi.asMap(_deals[i]);
                        final ulid = (d['ulid'] ?? '').toString();
                        final title = (d['title'] ?? 'Deal').toString();
                        final contactName = (RemsApi.asMap(d['contact'])['full_name'] ?? 'Client').toString();
                        final stage = (d['stage'] ?? 'inquiry').toString();
                        final val = RemsApi.parseDouble(d['deal_value']);
                        final comm = RemsApi.parseDouble(d['commission_amount']);
                        final prob = RemsApi.parseInt(d['probability']);
                        final agent = (d['assigned_agent'] ?? 'Unassigned').toString();

                        return ListTile(
                          contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                          title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
                          subtitle: Text(
                            '$contactName · Value: ${RemsApi.formatKes(val)} · Comm: ${RemsApi.formatKes(comm)} · Prob: $prob% · Agent: $agent',
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                          trailing: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              DropdownButton<String>(
                                value: _stages.contains(stage) ? stage : 'inquiry',
                                items: _stages
                                    .map((s) => DropdownMenuItem<String>(value: s, child: Text(_prettyStage(s).toUpperCase())))
                                    .toList(),
                                onChanged: (nextStage) async {
                                  if (nextStage == null || ulid.isEmpty) return;
                                  await _api.putJson('/api/crm/deals/$ulid', {'stage': nextStage});
                                  await _fetchOverview();
                                },
                              ),
                              const SizedBox(width: 8),
                              IconButton(
                                tooltip: 'Edit Deal',
                                icon: const Icon(Icons.edit_outlined, size: 18),
                                onPressed: () => _openDealDialog(existing: d),
                              ),
                            ],
                          ),
                        );
                      },
                    ),
        ),
      ],
    );
  }

  Widget _buildLeaseWhatsappTab(AppColors palette) {
    final filteredContacts = _contacts.where((raw) {
      if (_agreementFilter == 'all') return true;
      final occ = (RemsApi.asMap(raw)['occupancy_type'] ?? 'rental').toString().toLowerCase();
      return occ == _agreementFilter;
    }).toList();

    final queuedSmsCount = _messageLogs.where((m) => (RemsApi.asMap(m)['channel'] ?? '') == 'sms').length;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
          child: Row(
            children: [
              SegmentedButton<String>(
                segments: const [
                  ButtonSegment(value: 'all', label: Text('All')),
                  ButtonSegment(value: 'rental', label: Text('Rentals (90%)')),
                  ButtonSegment(value: 'lease', label: Text('Leases (10%)')),
                ],
                selected: {_agreementFilter},
                onSelectionChanged: (s) => setState(() => _agreementFilter = s.first),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: palette.border),
                  ),
                  child: Text(
                    'Bulk SMS Gateway: Ready for provider activation (BULK_SMS_ENABLED=true in .env). WhatsApp uses free wa.me links ($queuedSmsCount SMS logs tracked).',
                    style: Theme.of(context).textTheme.bodySmall,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              FilledButton.icon(
                onPressed: () => _triggerWhatsappReminders(forceAll: true),
                icon: const Icon(Icons.send_to_mobile_rounded, size: 16),
                label: const Text('Run Monthly Reminders'),
              ),
            ],
          ),
        ),
        Divider(height: 1, color: palette.border),
        Expanded(
          child: filteredContacts.isEmpty
              ? Center(child: Text('No $_agreementFilter contacts found.', style: Theme.of(context).textTheme.titleMedium))
              : ListView.separated(
                  itemCount: filteredContacts.length,
                  separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                  itemBuilder: (ctx, i) {
                    final c = RemsApi.asMap(filteredContacts[i]);
                    final ulid = (c['ulid'] ?? '').toString();
                    final phone = (c['phone'] ?? 'No phone').toString();
                    final occ = (c['occupancy_type'] ?? 'rental').toString().toUpperCase();
                    final rawStart = (c['lease_start_date'] ?? '').toString();
                    final leaseStart = rawStart.length >= 10 ? rawStart.substring(0, 10) : 'Not set';
                    final billingDay = RemsApi.parseInt(c['billing_day'], 5);
                    final offsetDays = RemsApi.parseInt(c['reminder_days_before'], 3);
                    final enabled = c['auto_whatsapp_enabled'] == true;
                    final nextRun = (c['next_whatsapp_reminder_at'] ?? '').toString();
                    final nextDisplay = nextRun.length >= 10 ? nextRun.substring(0, 10) : 'Pending schedule';

                    return ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                      title: _contactNameWidget(c, suffix: ' · $phone'),
                      subtitle: Text(
                        '[$occ] Start: $leaseStart · Billing Day: $billingDay · Trigger: $offsetDays day(s) before · Next Send: $nextDisplay',
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          StatusPill(status: enabled ? 'MONTHLY ACTIVE' : 'PAUSED'),
                          const SizedBox(width: 8),
                          OutlinedButton.icon(
                            onPressed: () => _openEditLeaseReminderDialog(c),
                            icon: const Icon(Icons.edit_calendar_outlined, size: 16),
                            label: const Text('Modify Date & Rule'),
                          ),
                          const SizedBox(width: 6),
                          IconButton(
                            tooltip: 'Generate Free WhatsApp Reminder Link Now',
                            icon: const Icon(Icons.send_rounded, size: 18),
                            onPressed: ulid.isEmpty ? null : () => _triggerWhatsappReminders(contactUlid: ulid, forceAll: true),
                          ),
                        ],
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _buildActivitiesTab(AppColors palette) {
    if (_activities.isEmpty) {
      return Center(child: Text('No CRM activities logged yet.', style: Theme.of(context).textTheme.titleMedium));
    }
    return ListView.separated(
      itemCount: _activities.length,
      separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
      itemBuilder: (ctx, i) {
        final a = RemsApi.asMap(_activities[i]);
        final ulid = (a['ulid'] ?? '').toString();
        final subj = (a['subject'] ?? 'Activity').toString();
        final type = (a['activity_type'] ?? 'call').toString().toUpperCase();
        final contactName = (RemsApi.asMap(a['contact'])['full_name'] ?? 'Contact').toString();
        final details = (a['details'] ?? '').toString();
        final done = a['is_completed'] == true;

        return ListTile(
          contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
          leading: Checkbox(
            value: done,
            onChanged: (val) async {
              if (ulid.isEmpty || val == null) return;
              await _api.putJson('/api/crm/activities/$ulid', {'is_completed': val});
              await _fetchOverview();
            },
          ),
          title: Text('$type · $subj', style: const TextStyle(fontWeight: FontWeight.w600)),
          subtitle: Text('$contactName${details.isEmpty ? '' : ' — $details'}', style: Theme.of(context).textTheme.bodySmall),
          trailing: StatusPill(status: done ? 'COMPLETED' : 'PENDING'),
        );
      },
    );
  }

  Widget _buildScreeningTab(AppColors palette) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
          child: Row(
            children: [
              const Text('Applicant Screening (Background, Credit Score & References)', style: TextStyle(fontWeight: FontWeight.w700)),
              const Spacer(),
              FilledButton.icon(
                onPressed: _openNewScreeningDialog,
                icon: const Icon(Icons.verified_user_outlined, size: 16),
                label: const Text('New Screening'),
              ),
            ],
          ),
        ),
        Divider(height: 1, color: palette.border),
        Expanded(
          child: _screenings.isEmpty
              ? const Center(child: Text('No applicant screenings recorded yet.'))
              : ListView.separated(
                  itemCount: _screenings.length,
                  separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                  itemBuilder: (_, i) {
                    final s = RemsApi.asMap(_screenings[i]);
                    final applicant = (RemsApi.asMap(s['contact'])['full_name'] ?? 'Applicant').toString();
                    final score = RemsApi.parseInt(s['credit_score'], 650);
                    return ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                      title: Text('$applicant · Credit Score: $score', style: const TextStyle(fontWeight: FontWeight.w600)),
                      subtitle: Text(
                        'BG: ${(s['background_status'] ?? 'pending').toString().toUpperCase()} (${s['background_ref'] ?? ''}) · Credit: ${(s['credit_status'] ?? '').toString().toUpperCase()} · Ref: ${(s['reference_status'] ?? '').toString().toUpperCase()}',
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                      trailing: StatusPill(status: (s['overall_decision'] ?? 'review').toString().toUpperCase()),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _buildPortalsTab(AppColors palette) {
    final visible = _portalRequests.where((raw) {
      if (_portalFilter == 'all') return true;
      return (RemsApi.asMap(raw)['portal_type'] ?? '').toString() == _portalFilter;
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
          child: Row(
            children: [
              SegmentedButton<String>(
                segments: const [
                  ButtonSegment(value: 'all', label: Text('All Portals')),
                  ButtonSegment(value: 'tenant', label: Text('Tenant')),
                  ButtonSegment(value: 'owner', label: Text('Owner')),
                  ButtonSegment(value: 'vendor', label: Text('Vendor')),
                ],
                selected: {_portalFilter},
                onSelectionChanged: (s) => setState(() => _portalFilter = s.first),
              ),
              const SizedBox(width: 14),
              Text(
                'Tenant: ${RemsApi.parseInt(_portalSummary['tenant_requests'])} · Owner: ${RemsApi.parseInt(_portalSummary['owner_requests'])} · Vendor: ${RemsApi.parseInt(_portalSummary['vendor_requests'])}',
                style: Theme.of(context).textTheme.bodySmall,
              ),
              const Spacer(),
              FilledButton.icon(
                onPressed: _openPortalRequestDialog,
                icon: const Icon(Icons.add_task_rounded, size: 16),
                label: const Text('Log Portal Item'),
              ),
            ],
          ),
        ),
        Divider(height: 1, color: palette.border),
        Expanded(
          child: visible.isEmpty
              ? const Center(child: Text('No portal items for this filter yet.'))
              : ListView.separated(
                  itemCount: visible.length,
                  separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                  itemBuilder: (_, i) {
                    final r = RemsApi.asMap(visible[i]);
                    final ulid = (r['ulid'] ?? '').toString();
                    final pType = (r['portal_type'] ?? 'tenant').toString().toUpperCase();
                    final amt = RemsApi.parseDouble(r['amount']);
                    return ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                      title: Text('[$pType · ${(r['category'] ?? '').toString().toUpperCase()}] ${r['requester_name'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w600)),
                      subtitle: Text(
                        '${r['details'] ?? ''}${amt > 0 ? ' · ${RemsApi.formatKes(amt)}' : ''}',
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          StatusPill(status: (r['status'] ?? 'submitted').toString().toUpperCase()),
                          const SizedBox(width: 8),
                          DropdownButton<String>(
                            value: ['submitted', 'in_review', 'approved', 'paid', 'completed'].contains((r['status'] ?? '').toString())
                                ? (r['status'] ?? '').toString()
                                : 'submitted',
                            items: const [
                              DropdownMenuItem(value: 'submitted', child: Text('Submitted')),
                              DropdownMenuItem(value: 'in_review', child: Text('In Review')),
                              DropdownMenuItem(value: 'approved', child: Text('Approved')),
                              DropdownMenuItem(value: 'paid', child: Text('Paid')),
                              DropdownMenuItem(value: 'completed', child: Text('Completed')),
                            ],
                            onChanged: (next) async {
                              if (next == null || ulid.isEmpty) return;
                              await _api.putJson('/api/crm/portals/requests/$ulid/status', {'status': next});
                              await _fetchPortals();
                            },
                          ),
                        ],
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _buildLifecycleTab(AppColors palette) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Row(
          children: [
            const Text('Move-In / Move-Out Checklists', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
            const Spacer(),
            OutlinedButton.icon(
              onPressed: () => _openChecklistOrRenewalDialog(isRenewal: false),
              icon: const Icon(Icons.checklist_rounded, size: 16),
              label: const Text('New Checklist'),
            ),
            const SizedBox(width: 8),
            OutlinedButton.icon(
              onPressed: () => _openChecklistOrRenewalDialog(isRenewal: true),
              icon: const Icon(Icons.autorenew_rounded, size: 16),
              label: const Text('New Renewal'),
            ),
          ],
        ),
        const SizedBox(height: 8),
        if (_checklists.isEmpty)
          const Text('No move-in/move-out checklists yet.')
        else
          ..._checklists.map((raw) {
            final chk = RemsApi.asMap(raw);
            final ulid = (chk['ulid'] ?? '').toString();
            final cName = (RemsApi.asMap(chk['contact'])['full_name'] ?? 'Client').toString();
            final items = (chk['items'] as List?) ?? const [];
            return Card(
              margin: const EdgeInsets.only(bottom: 10),
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text('[${(chk['checklist_type'] ?? 'move_in').toString().toUpperCase()}] ${chk['unit_label'] ?? ''} · $cName', style: const TextStyle(fontWeight: FontWeight.w700)),
                        const Spacer(),
                        StatusPill(status: (chk['status'] ?? 'in_progress').toString().toUpperCase()),
                      ],
                    ),
                    ...List.generate(items.length, (idx) {
                      final it = RemsApi.asMap(items[idx]);
                      final done = it['done'] == true;
                      return CheckboxListTile(
                        dense: true,
                        contentPadding: EdgeInsets.zero,
                        value: done,
                        title: Text((it['label'] ?? '').toString()),
                        onChanged: ulid.isEmpty
                            ? null
                            : (_) async {
                                await _api.putJson('/api/crm/lifecycle/checklists/$ulid/toggle', {'index': idx});
                                await _fetchLifecycle();
                              },
                      );
                    }),
                  ],
                ),
              ),
            );
          }),
        const Divider(height: 24),
        const Text('Lease & Rental Renewal Pipeline', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
        const SizedBox(height: 8),
        if (_renewals.isEmpty)
          const Text('No upcoming renewals scheduled.')
        else
          ..._renewals.map((raw) {
            final ren = RemsApi.asMap(raw);
            final ulid = (ren['ulid'] ?? '').toString();
            final cName = (RemsApi.asMap(ren['contact'])['full_name'] ?? 'Client').toString();
            final endDate = (ren['current_end_date'] ?? '').toString();
            return ListTile(
              dense: true,
              title: Text('${ren['agreement_title'] ?? ''} · $cName'),
              subtitle: Text('Ends: ${endDate.length >= 10 ? endDate.substring(0, 10) : endDate} · Proposed: ${RemsApi.formatKes(RemsApi.parseDouble(ren['proposed_rent']))}'),
              trailing: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  StatusPill(status: (ren['status'] ?? 'upcoming').toString().toUpperCase()),
                  const SizedBox(width: 8),
                  OutlinedButton(
                    onPressed: ulid.isEmpty
                        ? null
                        : () async {
                            await _api.postJson('/api/crm/lifecycle/renewals/$ulid/remind', {});
                            await _fetchLifecycle();
                          },
                    child: const Text('Send Renewal WA'),
                  ),
                ],
              ),
            );
          }),
        const Divider(height: 24),
        const Text('Vacancy Marketing Automation (Vacant Units)', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
        const SizedBox(height: 8),
        if (_vacantUnits.isEmpty)
          const Text('No vacant units currently in inventory.')
        else
          ..._vacantUnits.map((raw) {
            final u = RemsApi.asMap(raw);
            final prop = (RemsApi.asMap(u['property'])['name'] ?? 'Property').toString();
            return ListTile(
              dense: true,
              title: Text('$prop · Unit ${u['unit_number'] ?? ''}'),
              subtitle: Text('Rent: ${RemsApi.formatKes(RemsApi.parseDouble(u['rent_amount']))}/mo'),
              trailing: FilledButton(
                onPressed: () => _promoteVacancyUnit(u),
                child: const Text('Promote to Leads'),
              ),
            );
          }),
        const Divider(height: 24),
        const Text('Omnichannel Communication Log (Email / SMS / WhatsApp)', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
        const SizedBox(height: 8),
        ..._messageLogs.take(15).map((raw) {
          final m = RemsApi.asMap(raw);
          return ListTile(
            dense: true,
            title: Text('[${(m['channel'] ?? '').toString().toUpperCase()}] ${m['subject'] ?? ''} -> ${m['recipient'] ?? ''}'),
            subtitle: Text((m['body'] ?? '').toString(), maxLines: 2, overflow: TextOverflow.ellipsis),
            trailing: StatusPill(status: (m['status'] ?? 'sent').toString().toUpperCase()),
          );
        }),
      ],
    );
  }

  Widget _buildInsightsTab(AppColors palette) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Text('Pipeline Stage Funnel', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700)),
        const SizedBox(height: 10),
        ..._funnel.map((raw) {
          final f = RemsApi.asMap(raw);
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(
              children: [
                SizedBox(width: 190, child: Text(_prettyStage((f['stage'] ?? '').toString()), style: const TextStyle(fontWeight: FontWeight.w600))),
                Text('${RemsApi.parseInt(f['count'])} deals'),
                const Spacer(),
                Text(RemsApi.formatKes(RemsApi.parseDouble(f['value'])), style: const TextStyle(fontWeight: FontWeight.w600)),
                const SizedBox(width: 18),
                Text('Comm: ${RemsApi.formatKes(RemsApi.parseDouble(f['commission']))}', style: TextStyle(color: palette.successText)),
              ],
            ),
          );
        }),
        const SizedBox(height: 20),
        Divider(color: palette.border),
        const SizedBox(height: 14),
        Text('Agent Leaderboard & Commission Forecast', style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700)),
        const SizedBox(height: 10),
        ..._leaderboard.map((raw) {
          final row = RemsApi.asMap(raw);
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(
              children: [
                SizedBox(width: 190, child: Text((row['agent'] ?? 'Agent').toString(), style: const TextStyle(fontWeight: FontWeight.w600))),
                Text('Won: ${RemsApi.parseInt(row['won_deals'])} / ${RemsApi.parseInt(row['total_deals'])}'),
                const Spacer(),
                Text('Open: ${RemsApi.formatKes(RemsApi.parseDouble(row['pipeline_value']))}'),
                const SizedBox(width: 18),
                Text('Comm: ${RemsApi.formatKes(RemsApi.parseDouble(row['projected_commission']))}', style: TextStyle(color: palette.successText, fontWeight: FontWeight.w600)),
              ],
            ),
          );
        }),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text('Enterprise CRM & Omnichannel Hub', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            IconButton(tooltip: 'Refresh', onPressed: _fetchOverview, icon: const Icon(Icons.refresh_rounded)),
            const SizedBox(width: 6),
            OutlinedButton.icon(
              onPressed: _openLeadCaptureDialog,
              icon: const Icon(Icons.input_rounded, size: 16),
              label: const Text('Capture Lead'),
            ),
            const SizedBox(width: 6),
            OutlinedButton.icon(
              onPressed: _runDripFollowUps,
              icon: const Icon(Icons.auto_mode_rounded, size: 16),
              label: const Text('Run Drip'),
            ),
            const SizedBox(width: 6),
            OutlinedButton.icon(
              onPressed: () => _openActivityDialog(),
              icon: const Icon(Icons.event_note_outlined, size: 16),
              label: const Text('Log Activity'),
            ),
            const SizedBox(width: 6),
            OutlinedButton.icon(
              onPressed: () => _openDirectEmailDialog(),
              icon: const Icon(Icons.email_outlined, size: 16),
              label: const Text('Direct Email'),
            ),
            const SizedBox(width: 6),
            OutlinedButton.icon(
              onPressed: () => _openMassBroadcastDialog(initialChannel: 'sms'),
              icon: const Icon(Icons.sms_outlined, size: 16),
              label: const Text('Mass SMS'),
            ),
            const SizedBox(width: 6),
            OutlinedButton.icon(
              onPressed: () => _openMassBroadcastDialog(initialChannel: 'whatsapp'),
              icon: const Icon(Icons.chat_outlined, size: 16),
              label: const Text('Mass WhatsApp'),
            ),
            const SizedBox(width: 6),
            OutlinedButton.icon(
              onPressed: () => _openDealDialog(),
              icon: const Icon(Icons.trending_up_rounded, size: 16),
              label: const Text('New Deal'),
            ),
            const SizedBox(width: 6),
            FilledButton.icon(
              onPressed: () => _openContactDialog(),
              icon: const Icon(Icons.person_add_alt_1_rounded, size: 16),
              label: const Text('Add Contact'),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 10,
          runSpacing: 10,
          children: [
            _kpiTile(context, 'Contacts & Leads', RemsApi.parseInt(_summary['total_contacts']).toString()),
            _kpiTile(context, 'Hot Leads', RemsApi.parseInt(_summary['hot_leads']).toString(), accent: palette.warningText),
            _kpiTile(context, 'Weighted Pipeline', RemsApi.formatKes(RemsApi.parseDouble(_summary['weighted_pipeline_value']))),
            _kpiTile(context, 'Projected Commission', RemsApi.formatKes(RemsApi.parseDouble(_summary['projected_commission'])), accent: palette.successText),
            _kpiTile(context, 'Win Rate', '${RemsApi.parseDouble(_summary['win_rate']).toStringAsFixed(1)}%'),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: SegmentedButton<int>(
                  segments: const [
                    ButtonSegment(value: 0, label: Text('Contacts & 360°'), icon: Icon(Icons.people_outline, size: 15)),
                    ButtonSegment(value: 1, label: Text('Pipeline'), icon: Icon(Icons.view_kanban_outlined, size: 15)),
                    ButtonSegment(value: 2, label: Text('Reminders'), icon: Icon(Icons.schedule_send_outlined, size: 15)),
                    ButtonSegment(value: 3, label: Text('Activities'), icon: Icon(Icons.task_alt_rounded, size: 15)),
                    ButtonSegment(value: 4, label: Text('Screening'), icon: Icon(Icons.verified_user_outlined, size: 15)),
                    ButtonSegment(value: 5, label: Text('Portals'), icon: Icon(Icons.hub_outlined, size: 15)),
                    ButtonSegment(value: 6, label: Text('Lifecycle'), icon: Icon(Icons.autorenew_rounded, size: 15)),
                    ButtonSegment(value: 7, label: Text('Funnel'), icon: Icon(Icons.leaderboard_outlined, size: 15)),
                  ],
                  selected: {_subTab},
                  onSelectionChanged: (s) => setState(() => _subTab = s.first),
                ),
              ),
            ),
            const SizedBox(width: 10),
            SizedBox(
              width: 310,
              child: TabSearchBar(
                controller: _searchController,
                hintText: 'Single or batch search...',
                onChanged: (q) {
                  _search = q;
                  _fetchOverview();
                },
              ),
            ),
            if (_subTab == 0) ...[
              const SizedBox(width: 8),
              DropdownButton<String>(
                value: _tempFilter,
                items: const [
                  DropdownMenuItem(value: 'all', child: Text('All Temps')),
                  DropdownMenuItem(value: 'hot', child: Text('Hot')),
                  DropdownMenuItem(value: 'warm', child: Text('Warm')),
                  DropdownMenuItem(value: 'cold', child: Text('Cold')),
                ],
                onChanged: (v) {
                  _tempFilter = v ?? 'all';
                  _fetchOverview();
                },
              ),
            ],
            if (_subTab == 1) ...[
              const SizedBox(width: 8),
              DropdownButton<String>(
                value: _stageFilter,
                items: [
                  const DropdownMenuItem(value: 'all', child: Text('All Stages')),
                  ..._stages.map((s) => DropdownMenuItem(value: s, child: Text(_prettyStage(s)))),
                ],
                onChanged: (v) {
                  _stageFilter = v ?? 'all';
                  _fetchOverview();
                },
              ),
            ],
          ],
        ),
        const SizedBox(height: 10),
        Expanded(
          child: Card(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, style: TextStyle(color: palette.warningText)))
                    : switch (_subTab) {
                        0 => _buildContactsTab(palette),
                        1 => _buildPipelineTab(palette),
                        2 => _buildLeaseWhatsappTab(palette),
                        3 => _buildActivitiesTab(palette),
                        4 => _buildScreeningTab(palette),
                        5 => _buildPortalsTab(palette),
                        6 => _buildLifecycleTab(palette),
                        _ => _buildInsightsTab(palette),
                      },
          ),
        ),
      ],
    );
  }
}