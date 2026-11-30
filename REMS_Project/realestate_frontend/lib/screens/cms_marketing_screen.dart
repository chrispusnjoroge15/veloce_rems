import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../theme/app_theme.dart';
import '../widgets/bento_primitives.dart';
import '../widgets/tab_search_bar.dart';

class CmsMarketingScreen extends StatefulWidget {
  const CmsMarketingScreen({super.key});

  @override
  State<CmsMarketingScreen> createState() => _CmsMarketingScreenState();
}

class _CmsMarketingScreenState extends State<CmsMarketingScreen> {
  final RemsApi _api = RemsApi();
  final TextEditingController _searchController = TextEditingController();

  // 0: Builder & SEO, 1: Syndication & 360 Tours, 2: Blog & Multi-Lang, 3: Domains & Email, 4: Online Applications
  int _tabIndex = 0;
  String _locale = 'en';
  String _search = '';

  Map<String, dynamic> _config = const {};
  Map<String, dynamic> _summary = const {};
  var _listings = const [];
  var _posts = const [];
  var _domains = const [];
  var _applications = const [];
  var _channels = const [];

  bool _loading = true;
  String? _error;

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
      final raw = await _api.getJson('/api/cms/overview', query: {'locale': _locale});
      final map = RemsApi.asMap(raw);
      if (!mounted) return;
      setState(() {
        _config = RemsApi.asMap(map['site_config']);
        _summary = RemsApi.asMap(map['summary']);
        _listings = RemsApi.asMapList(map['listings']);
        _posts = RemsApi.asMapList(map['blog_posts']);
        _domains = RemsApi.asMapList(map['domains']);
        _applications = RemsApi.asMapList(map['applications']);
        _channels = RemsApi.asMapList(map['syndication_channels']);
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openSiteAndSeoDialog() async {
    final nameCtrl = TextEditingController(text: (_config['site_name'] ?? 'Acme Homes & Commercial Portfolio').toString());
    final heroTitleCtrl = TextEditingController(text: (_config['hero_headline'] ?? '').toString());
    final heroSubCtrl = TextEditingController(text: (_config['hero_subheadline'] ?? '').toString());
    final seoTitleCtrl = TextEditingController(text: (_config['seo_meta_title'] ?? '').toString());
    final seoDescCtrl = TextEditingController(text: (_config['seo_meta_description'] ?? '').toString());
    final seoKeysCtrl = TextEditingController(text: (_config['seo_keywords'] ?? '').toString());
    String templateKey = (_config['template_key'] ?? 'modern_editorial').toString();
    bool published = _config['is_published'] != false;

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Public Website Builder & SEO Settings'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 500,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Public Site Brand Name *')),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: templateKey,
                          decoration: const InputDecoration(labelText: 'Website Template'),
                          items: const [
                            DropdownMenuItem(value: 'modern_editorial', child: Text('Modern Editorial')),
                            DropdownMenuItem(value: 'luxury_grid', child: Text('Luxury Portfolio Grid')),
                            DropdownMenuItem(value: 'urban_minimal', child: Text('Urban Minimalist')),
                          ],
                          onChanged: (v) => setDlg(() => templateKey = v ?? 'modern_editorial'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: SwitchListTile(
                          contentPadding: EdgeInsets.zero,
                          title: const Text('Published'),
                          value: published,
                          onChanged: (v) => setDlg(() => published = v),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: heroTitleCtrl, decoration: const InputDecoration(labelText: 'Hero Headline')),
                  const SizedBox(height: 10),
                  TextField(controller: heroSubCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Hero Subheadline')),
                  const SizedBox(height: 10),
                  TextField(controller: seoTitleCtrl, decoration: const InputDecoration(labelText: 'SEO Meta Title')),
                  const SizedBox(height: 10),
                  TextField(controller: seoDescCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'SEO Meta Description')),
                  const SizedBox(height: 10),
                  TextField(controller: seoKeysCtrl, decoration: const InputDecoration(labelText: 'SEO Keywords (comma-separated)')),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE SITE & SEO')),
          ],
        ),
      ),
    );

    if (ok != true || nameCtrl.text.trim().isEmpty) return;

    await _api.putJson('/api/cms/site-config', {
      'site_name': nameCtrl.text.trim(),
      'template_key': templateKey,
      'is_published': published,
      'hero_headline': heroTitleCtrl.text.trim(),
      'hero_subheadline': heroSubCtrl.text.trim(),
      'seo_meta_title': seoTitleCtrl.text.trim(),
      'seo_meta_description': seoDescCtrl.text.trim(),
      'seo_keywords': seoKeysCtrl.text.trim(),
    });
    await _fetchOverview();
  }

  Future<void> _openListingMediaDialog() async {
    final propCtrl = TextEditingController();
    final unitCtrl = TextEditingController(text: 'Unit A2');
    final priceCtrl = TextEditingController(text: '85000');
    final tour360Ctrl = TextEditingController(text: 'https://kuula.co/post/sample-360-tour');
    final videoCtrl = TextEditingController(text: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    final seoTitleCtrl = TextEditingController();
    final seoDescCtrl = TextEditingController();
    bool brk = true;
    bool p24 = true;
    bool zillow = false;

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Add Virtual Tour, SEO & Syndication Listing'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 500,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      Expanded(child: TextField(controller: propCtrl, decoration: const InputDecoration(labelText: 'Property Name *'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: unitCtrl, decoration: const InputDecoration(labelText: 'Unit / Plot Label'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: priceCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Monthly Rent / Price (KES)'),
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: tour360Ctrl, decoration: const InputDecoration(labelText: '360° Photo Tour URL (Kuula / Matterport)')),
                  const SizedBox(height: 10),
                  TextField(controller: videoCtrl, decoration: const InputDecoration(labelText: 'Video Walkthrough Embed URL (YouTube / Vimeo)')),
                  const SizedBox(height: 10),
                  TextField(controller: seoTitleCtrl, decoration: const InputDecoration(labelText: 'Listing SEO Title')),
                  const SizedBox(height: 10),
                  TextField(controller: seoDescCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Listing SEO Meta Description')),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    children: [
                      FilterChip(label: const Text('BuyRentKenya'), selected: brk, onSelected: (v) => setDlg(() => brk = v)),
                      FilterChip(label: const Text('Property24'), selected: p24, onSelected: (v) => setDlg(() => p24 = v)),
                      FilterChip(label: const Text('Zillow'), selected: zillow, onSelected: (v) => setDlg(() => zillow = v)),
                    ],
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('PUBLISH & SYNDICATE')),
          ],
        ),
      ),
    );

    if (ok != true || propCtrl.text.trim().isEmpty) return;

    final channels = <String>[
      'rems_portal',
      if (brk) 'buyrentkenya',
      if (p24) 'property24',
      if (zillow) 'zillow',
    ];

    await _api.postJson('/api/cms/listings', {
      'property_name': propCtrl.text.trim(),
      'unit_label': unitCtrl.text.trim(),
      'price_amount': RemsApi.parseDouble(priceCtrl.text),
      'tour_360_url': tour360Ctrl.text.trim(),
      'video_tour_url': videoCtrl.text.trim(),
      'seo_title': seoTitleCtrl.text.trim().isEmpty ? null : seoTitleCtrl.text.trim(),
      'seo_description': seoDescCtrl.text.trim().isEmpty ? null : seoDescCtrl.text.trim(),
      'syndication_channels': channels,
    });
    await _fetchOverview();
  }

  Future<void> _syncChannel(String channel) async {
    final res = await _api.postJson('/api/cms/syndication/sync', {'channel': channel});
    final count = RemsApi.parseInt(RemsApi.asMap(res)['synced_count']);
    await _fetchOverview();
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Synced $count listing(s) on $channel.')));
    }
  }

  Future<void> _openBlogPostDialog() async {
    final titleCtrl = TextEditingController();
    final catCtrl = TextEditingController(text: 'Market Insights');
    final excerptCtrl = TextEditingController();
    final bodyCtrl = TextEditingController();
    String status = 'published';

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Create Blog / News Article'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 480,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Article Title *')),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: catCtrl, decoration: const InputDecoration(labelText: 'Category'))),
                      const SizedBox(width: 10),
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: status,
                          decoration: const InputDecoration(labelText: 'Status'),
                          items: const [
                            DropdownMenuItem(value: 'published', child: Text('Published')),
                            DropdownMenuItem(value: 'draft', child: Text('Draft')),
                          ],
                          onChanged: (v) => setDlg(() => status = v ?? 'published'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: excerptCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Short Summary / Excerpt')),
                  const SizedBox(height: 10),
                  TextField(controller: bodyCtrl, maxLines: 4, decoration: const InputDecoration(labelText: 'Article Body *')),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE POST')),
          ],
        ),
      ),
    );

    if (ok != true || titleCtrl.text.trim().isEmpty || bodyCtrl.text.trim().isEmpty) return;

    await _api.postJson('/api/cms/blog', {
      'title': titleCtrl.text.trim(),
      'category': catCtrl.text.trim(),
      'locale': _locale,
      'excerpt': excerptCtrl.text.trim(),
      'body': bodyCtrl.text.trim(),
      'status': status,
    });
    await _fetchOverview();
  }

  Future<void> _openDomainDialog() async {
    final domainCtrl = TextEditingController(text: 'properties.acme-estate.co.ke');
    String type = 'custom';
    String lang = _locale;
    bool primary = false;

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Map Custom Domain / Subdomain'),
          content: SizedBox(
            width: 440,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(controller: domainCtrl, decoration: const InputDecoration(labelText: 'Domain Name *')),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: type,
                        decoration: const InputDecoration(labelText: 'Mapping Type'),
                        items: const [
                          DropdownMenuItem(value: 'custom', child: Text('Custom Domain')),
                          DropdownMenuItem(value: 'subdomain', child: Text('Locale Subdomain')),
                        ],
                        onChanged: (v) => setDlg(() => type = v ?? 'custom'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: lang,
                        decoration: const InputDecoration(labelText: 'Default Locale'),
                        items: const [
                          DropdownMenuItem(value: 'en', child: Text('English (en)')),
                          DropdownMenuItem(value: 'sw', child: Text('Kiswahili (sw)')),
                          DropdownMenuItem(value: 'fr', child: Text('Francais (fr)')),
                        ],
                        onChanged: (v) => setDlg(() => lang = v ?? 'en'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Set as Primary Public Domain'),
                  value: primary,
                  onChanged: (v) => setDlg(() => primary = v),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('MAP & VERIFY')),
          ],
        ),
      ),
    );

    if (ok != true || domainCtrl.text.trim().isEmpty) return;

    await _api.postJson('/api/cms/domains', {
      'domain': domainCtrl.text.trim(),
      'domain_type': type,
      'locale_default': lang,
      'is_primary': primary,
    });
    await _fetchOverview();
  }

  Future<void> _openEmailCampaignDialog() async {
    String provider = (_config['email_provider'] ?? 'brevo').toString();
    final listIdCtrl = TextEditingController(text: (_config['email_list_id'] ?? 'acme-subscribers-main').toString());
    final subjCtrl = TextEditingController(text: 'New Listings & Virtual Tours Available');
    final bodyCtrl = TextEditingController(
      text: 'Hello {name}, explore our latest homes and 360 virtual tours on our public portal.',
    );
    String role = 'all';

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Email Marketing Integration & Campaign'),
          content: SizedBox(
            width: 470,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: provider,
                        decoration: const InputDecoration(labelText: 'Email Provider'),
                        items: const [
                          DropdownMenuItem(value: 'brevo', child: Text('Brevo (Sendinblue)')),
                          DropdownMenuItem(value: 'mailchimp', child: Text('Mailchimp')),
                          DropdownMenuItem(value: 'sendgrid', child: Text('SendGrid')),
                          DropdownMenuItem(value: 'smtp', child: Text('Custom SMTP')),
                        ],
                        onChanged: (v) => setDlg(() => provider = v ?? 'brevo'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(child: TextField(controller: listIdCtrl, decoration: const InputDecoration(labelText: 'Audience List ID'))),
                  ],
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: role,
                  decoration: const InputDecoration(labelText: 'CRM Recipient Segment'),
                  items: const [
                    DropdownMenuItem(value: 'all', child: Text('All CRM Contacts with Email')),
                    DropdownMenuItem(value: 'prospect', child: Text('Prospects / Leads')),
                    DropdownMenuItem(value: 'tenant', child: Text('Tenants')),
                    DropdownMenuItem(value: 'buyer', child: Text('Buyers')),
                  ],
                  onChanged: (v) => setDlg(() => role = v ?? 'all'),
                ),
                const SizedBox(height: 10),
                TextField(controller: subjCtrl, decoration: const InputDecoration(labelText: 'Campaign Subject *')),
                const SizedBox(height: 10),
                TextField(controller: bodyCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Email Body ({name} supported) *')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SAVE & DISPATCH')),
          ],
        ),
      ),
    );

    if (ok != true || subjCtrl.text.trim().isEmpty || bodyCtrl.text.trim().isEmpty) return;

    await _api.putJson('/api/cms/site-config', {
      'email_provider': provider,
      'email_list_id': listIdCtrl.text.trim(),
    });
    final res = await _api.postJson('/api/cms/email-campaigns/trigger', {
      'subject': subjCtrl.text.trim(),
      'message': bodyCtrl.text.trim(),
      'audience_role': role,
    });
    final count = RemsApi.parseInt(RemsApi.asMap(res)['dispatched_count']);
    await _fetchOverview();
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Queued email marketing campaign for $count contact(s).')));
    }
  }

  Future<void> _openOnlineApplicationDialog() async {
    final nameCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final propCtrl = TextEditingController(text: 'Kilimani Skyline Residences · Apt B4');
    final incomeCtrl = TextEditingController(text: '220000');
    final budgetCtrl = TextEditingController(text: '78000');
    final notesCtrl = TextEditingController();
    String appType = 'rental';

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Submit Online Application (Auto-Syncs to CRM)'),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 470,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Applicant Full Name *')),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: emailCtrl, decoration: const InputDecoration(labelText: 'Email'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: phoneCtrl, decoration: const InputDecoration(labelText: 'Phone (+254...)'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: appType,
                          decoration: const InputDecoration(labelText: 'Application Type'),
                          items: const [
                            DropdownMenuItem(value: 'rental', child: Text('Rental Application')),
                            DropdownMenuItem(value: 'lease', child: Text('Commercial Lease')),
                            DropdownMenuItem(value: 'purchase', child: Text('Property Purchase')),
                          ],
                          onChanged: (v) => setDlg(() => appType = v ?? 'rental'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: propCtrl, decoration: const InputDecoration(labelText: 'Property / Unit *'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: incomeCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Monthly Income (KES)'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: budgetCtrl,
                          keyboardType: TextInputType.number,
                          decoration: const InputDecoration(labelText: 'Offered Budget (KES)'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: notesCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Application Notes')),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('CANCEL')),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('SUBMIT TO CRM')),
          ],
        ),
      ),
    );

    if (ok != true || nameCtrl.text.trim().isEmpty || propCtrl.text.trim().isEmpty) return;

    await _api.postJson('/api/cms/applications', {
      'applicant_name': nameCtrl.text.trim(),
      'email': emailCtrl.text.trim().isEmpty ? null : emailCtrl.text.trim(),
      'phone': phoneCtrl.text.trim().isEmpty ? null : phoneCtrl.text.trim(),
      'application_type': appType,
      'property_interest': propCtrl.text.trim(),
      'monthly_income': RemsApi.parseDouble(incomeCtrl.text),
      'offered_budget': RemsApi.parseDouble(budgetCtrl.text),
      'preferred_language': _locale,
      'notes': notesCtrl.text.trim(),
    });
    await _fetchOverview();
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Online application submitted and synced to CRM contact + deal pipeline.')),
      );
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
                style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700, color: accent),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBuilderSeoTab(AppColors palette) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Row(
          children: [
            Text((_config['site_name'] ?? 'Public Website').toString(), style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(width: 10),
            StatusPill(status: _config['is_published'] == false ? 'DRAFT' : 'PUBLISHED'),
            const Spacer(),
            OutlinedButton.icon(
              onPressed: _openSiteAndSeoDialog,
              icon: const Icon(Icons.edit_outlined, size: 16),
              label: const Text('Configure Site & SEO'),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Template: ${(_config['template_key'] ?? 'modern_editorial').toString()} · Active Locale: ${_locale.toUpperCase()}', style: const TextStyle(fontWeight: FontWeight.w700)),
                const SizedBox(height: 8),
                Text('Hero: ${(_config['hero_headline'] ?? '').toString()}', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600)),
                const SizedBox(height: 4),
                Text((_config['hero_subheadline'] ?? '').toString(), style: Theme.of(context).textTheme.bodySmall),
                Divider(height: 24, color: palette.border),
                const Text('SEO Optimization & Sitemap', style: TextStyle(fontWeight: FontWeight.w700)),
                const SizedBox(height: 6),
                Text('Meta Title: ${(_config['seo_meta_title'] ?? '').toString()}'),
                Text('Meta Description: ${(_config['seo_meta_description'] ?? '').toString()}'),
                Text('Keywords: ${(_config['seo_keywords'] ?? '').toString()}'),
                const SizedBox(height: 8),
                const Text('Sitemap Endpoint: GET /api/cms/sitemap.xml', style: TextStyle(fontWeight: FontWeight.w600)),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildSyndicationAndToursTab(AppColors palette) {
    final q = _search.trim().toLowerCase();
    final filtered = _listings.where((raw) {
      if (q.isEmpty) return true;
      final m = RemsApi.asMap(raw);
      final hay = '${m['property_name'] ?? ''} ${m['unit_label'] ?? ''} ${m['localized_headline'] ?? ''}'.toLowerCase();
      return hay.contains(q);
    }).toList();

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        const Text('Listing Syndication Channels', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
        const SizedBox(height: 10),
        Wrap(
          spacing: 10,
          runSpacing: 10,
          children: _channels.map((raw) {
            final ch = RemsApi.asMap(raw);
            final key = (ch['channel'] ?? '').toString();
            final label = (ch['label'] ?? key).toString();
            final cnt = RemsApi.parseInt(ch['listings_count']);
            return SizedBox(
              width: 220,
              child: Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(label, style: const TextStyle(fontWeight: FontWeight.w700)),
                      const SizedBox(height: 4),
                      Text('$cnt listing(s) mapped', style: Theme.of(context).textTheme.bodySmall),
                      const SizedBox(height: 8),
                      OutlinedButton(
                        onPressed: () => _syncChannel(key),
                        child: const Text('Sync Feed'),
                      ),
                    ],
                  ),
                ),
              ),
            );
          }).toList(),
        ),
        const Divider(height: 24, color: Colors.transparent),
        Divider(height: 1, color: palette.border),
        const SizedBox(height: 14),
        const Text('Listings with 360° Tours, Video Walkthroughs & SEO', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
        const SizedBox(height: 8),
        if (filtered.isEmpty)
          const Text('No syndication listings match your filter.')
        else
          ...filtered.map((raw) {
            final l = RemsApi.asMap(raw);
            final chList = ((l['syndication_channels'] as List?) ?? const []).join(', ');
            return Card(
              margin: const EdgeInsets.only(bottom: 10),
              child: ListTile(
                title: Text('${l['localized_headline'] ?? l['property_name'] ?? ''} · ${l['unit_label'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text(
                  'Rate: ${RemsApi.formatKes(RemsApi.parseDouble(l['price_amount']))} · Channels: ${chList.isEmpty ? 'None' : chList}\n'
                  '360° Tour: ${l['tour_360_url'] ?? 'Not set'} · Video: ${l['video_tour_url'] ?? 'Not set'}\n'
                  'SEO: ${l['seo_title'] ?? ''}',
                ),
                isThreeLine: true,
                trailing: StatusPill(status: (l['syndication_status'] ?? 'synced').toString().toUpperCase()),
              ),
            );
          }),
      ],
    );
  }

  Widget _buildBlogTab(AppColors palette) {
    final q = _search.trim().toLowerCase();
    final filtered = _posts.where((raw) {
      if (q.isEmpty) return true;
      final m = RemsApi.asMap(raw);
      return '${m['localized_title'] ?? ''} ${m['category'] ?? ''}'.toLowerCase().contains(q);
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
          child: Row(
            children: [
              Text('Blog & News (Locale: ${_locale.toUpperCase()})', style: const TextStyle(fontWeight: FontWeight.w700)),
              const Spacer(),
              FilledButton.icon(
                onPressed: _openBlogPostDialog,
                icon: const Icon(Icons.article_outlined, size: 16),
                label: const Text('New Article'),
              ),
            ],
          ),
        ),
        Divider(height: 1, color: palette.border),
        Expanded(
          child: filtered.isEmpty
              ? const Center(child: Text('No blog articles found.'))
              : ListView.separated(
                  itemCount: filtered.length,
                  separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                  itemBuilder: (_, i) {
                    final p = RemsApi.asMap(_posts[i]);
                    return ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                      title: Text((p['localized_title'] ?? p['title'] ?? 'Post').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('[${p['category'] ?? 'News'}] ${p['localized_excerpt'] ?? p['excerpt'] ?? ''}', style: Theme.of(context).textTheme.bodySmall),
                      trailing: StatusPill(status: (p['status'] ?? 'published').toString().toUpperCase()),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _buildDomainsAndEmailTab(AppColors palette) {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Row(
          children: [
            const Text('Custom Domains & Subdomains', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
            const Spacer(),
            OutlinedButton.icon(
              onPressed: _openDomainDialog,
              icon: const Icon(Icons.dns_outlined, size: 16),
              label: const Text('Add Domain'),
            ),
            const SizedBox(width: 8),
            FilledButton.icon(
              onPressed: _openEmailCampaignDialog,
              icon: const Icon(Icons.mark_email_read_outlined, size: 16),
              label: const Text('Email Marketing'),
            ),
          ],
        ),
        const SizedBox(height: 10),
        ..._domains.map((raw) {
          final d = RemsApi.asMap(raw);
          return ListTile(
            dense: true,
            title: Text((d['domain'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text('CNAME: ${d['dns_target'] ?? ''} · Locale: ${(d['locale_default'] ?? 'en').toString().toUpperCase()} · SSL: ${(d['ssl_status'] ?? 'pending').toString().toUpperCase()}'),
            trailing: StatusPill(status: d['is_verified'] == true ? 'VERIFIED' : 'PENDING'),
          );
        }),
        Divider(height: 24, color: palette.border),
        const Text('Email Marketing Integration Status', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
        const SizedBox(height: 6),
        Text('Provider: ${(_config['email_provider'] ?? 'brevo').toString().toUpperCase()} · List ID: ${(_config['email_list_id'] ?? 'default').toString()}'),
      ],
    );
  }

  Widget _buildApplicationsTab(AppColors palette) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
          child: Row(
            children: [
              const Text('Online Application Forms (Synced to CRM Contacts & Deals)', style: TextStyle(fontWeight: FontWeight.w700)),
              const Spacer(),
              FilledButton.icon(
                onPressed: _openOnlineApplicationDialog,
                icon: const Icon(Icons.assignment_turned_in_outlined, size: 16),
                label: const Text('New Online Application'),
              ),
            ],
          ),
        ),
        Divider(height: 1, color: palette.border),
        Expanded(
          child: _applications.isEmpty
              ? const Center(child: Text('No online applications submitted yet.'))
              : ListView.separated(
                  itemCount: _applications.length,
                  separatorBuilder: (_, _) => Divider(height: 1, color: palette.border),
                  itemBuilder: (_, i) {
                    final a = RemsApi.asMap(_applications[i]);
                    final dealTitle = (RemsApi.asMap(a['deal'])['title'] ?? 'CRM Deal Linked').toString();
                    return ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                      title: Text('${a['applicant_name'] ?? ''} · ${a['property_interest'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text(
                        'Type: ${(a['application_type'] ?? 'rental').toString().toUpperCase()} · Budget: ${RemsApi.formatKes(RemsApi.parseDouble(a['offered_budget']))} · Lang: ${(a['preferred_language'] ?? 'en').toString().toUpperCase()} · CRM: $dealTitle',
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                      trailing: StatusPill(status: (a['status'] ?? 'crm_synced').toString().toUpperCase()),
                    );
                  },
                ),
        ),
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
            Text('CMS & Marketing Automation', style: Theme.of(context).textTheme.headlineMedium),
            const Spacer(),
            IconButton(tooltip: 'Refresh', onPressed: _fetchOverview, icon: const Icon(Icons.refresh_rounded)),
            const SizedBox(width: 6),
            SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: 'en', label: Text('EN')),
                ButtonSegment(value: 'sw', label: Text('SW')),
                ButtonSegment(value: 'fr', label: Text('FR')),
              ],
              selected: {_locale},
              onSelectionChanged: (s) {
                _locale = s.first;
                _fetchOverview();
              },
            ),
            const SizedBox(width: 8),
            OutlinedButton.icon(
              onPressed: _openListingMediaDialog,
              icon: const Icon(Icons.view_in_ar_outlined, size: 16),
              label: const Text('Add 360 / Listing'),
            ),
            const SizedBox(width: 6),
            FilledButton.icon(
              onPressed: _openOnlineApplicationDialog,
              icon: const Icon(Icons.how_to_reg_outlined, size: 16),
              label: const Text('Online App Form'),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 10,
          runSpacing: 10,
          children: [
            _kpiTile(context, 'Syndicated Listings', RemsApi.parseInt(_summary['listings_count']).toString()),
            _kpiTile(context, '360° & Video Tours', RemsApi.parseInt(_summary['virtual_tours_count']).toString(), accent: palette.successText),
            _kpiTile(context, 'Published Posts', RemsApi.parseInt(_summary['published_posts_count']).toString()),
            _kpiTile(context, 'Verified Domains', RemsApi.parseInt(_summary['verified_domains_count']).toString()),
            _kpiTile(context, 'CRM Applications', RemsApi.parseInt(_summary['applications_count']).toString(), accent: palette.warningText),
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
                    ButtonSegment(value: 0, label: Text('Builder & SEO'), icon: Icon(Icons.web_outlined, size: 15)),
                    ButtonSegment(value: 1, label: Text('Syndication & 360'), icon: Icon(Icons.hub_outlined, size: 15)),
                    ButtonSegment(value: 2, label: Text('Blog & Multi-Lang'), icon: Icon(Icons.translate_outlined, size: 15)),
                    ButtonSegment(value: 3, label: Text('Domains & Email'), icon: Icon(Icons.language_outlined, size: 15)),
                    ButtonSegment(value: 4, label: Text('Applications'), icon: Icon(Icons.assignment_outlined, size: 15)),
                  ],
                  selected: {_tabIndex},
                  onSelectionChanged: (s) => setState(() => _tabIndex = s.first),
                ),
              ),
            ),
            const SizedBox(width: 10),
            SizedBox(
              width: 260,
              child: TabSearchBar(
                controller: _searchController,
                hintText: 'Filter listings or posts...',
                onChanged: (q) => setState(() => _search = q),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Expanded(
          child: Card(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, style: TextStyle(color: palette.warningText)))
                    : switch (_tabIndex) {
                        0 => _buildBuilderSeoTab(palette),
                        1 => _buildSyndicationAndToursTab(palette),
                        2 => _buildBlogTab(palette),
                        3 => _buildDomainsAndEmailTab(palette),
                        _ => _buildApplicationsTab(palette),
                      },
          ),
        ),
      ],
    );
  }
}