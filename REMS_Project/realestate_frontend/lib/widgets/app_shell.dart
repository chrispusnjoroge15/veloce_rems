import 'package:material_ui/material_ui.dart';
import '../screens/accounting_screen.dart';
import '../screens/analytics_screen.dart';
import '../screens/contacts_screen.dart';
import '../screens/cms_marketing_screen.dart';
import '../screens/dashboard_screen.dart';
import '../screens/invoices_screen.dart';
import '../screens/leases_screen.dart';
import '../screens/login_screen.dart';
import '../screens/maintenance_screen.dart';
import '../screens/payments_screen.dart';
import '../screens/properties_screen.dart';
import '../services/rems_session.dart';
import '../theme/app_theme.dart';

class AppShell extends StatefulWidget {
  const AppShell({super.key});

  @override
  State<AppShell> createState() => _AppShellState();
}

class _AppShellState extends State<AppShell> {
  int _index = 0;

  static const _navItems = [
    (icon: Icons.grid_view_rounded, label: 'Dashboard'),
    (icon: Icons.apartment_rounded, label: 'Properties'),
    (icon: Icons.description_rounded, label: 'Leases'),
    (icon: Icons.receipt_long_rounded, label: 'Invoices'),
    (icon: Icons.payments_rounded, label: 'Payments'),
    (icon: Icons.build_rounded, label: 'Maintenance'),
    (icon: Icons.account_balance_rounded, label: 'Accounting'),
    (icon: Icons.bar_chart_rounded, label: 'Analytics'),
    (icon: Icons.people_alt_rounded, label: 'Contacts'),
    (icon: Icons.campaign_rounded, label: 'CMS & Marketing'),
    (icon: Icons.settings_rounded, label: 'Settings'),
  ];

  void _logout() {
    remsSession.clear();
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final isDesktop = MediaQuery.sizeOf(context).width >= 768;

    return Scaffold(
      body: Row(
        children: [
          if (isDesktop)
            Container(
              width: 72,
              decoration: BoxDecoration(
                color: palette.surface,
                border: Border(right: BorderSide(color: palette.border)),
              ),
              child: Column(
                children: [
                  const SizedBox(height: 18),
                  Icon(Icons.layers_rounded, color: palette.textPrimary, size: 24),
                  const SizedBox(height: 20),
                  Expanded(
                    child: ListView.separated(
                      itemCount: _navItems.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 6),
                      itemBuilder: (context, i) {
                        final selected = _index == i;
                        return Tooltip(
                          message: _navItems[i].label,
                          child: Center(
                            child: InkWell(
                              borderRadius: BorderRadius.circular(12),
                              onTap: () => setState(() => _index = i),
                              child: Container(
                                width: 42,
                                height: 42,
                                decoration: BoxDecoration(
                                  color: selected
                                      ? palette.textPrimary.withValues(alpha: 0.08)
                                      : Colors.transparent,
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Icon(
                                  _navItems[i].icon,
                                  size: 20,
                                  color: selected ? palette.textPrimary : palette.textMuted,
                                ),
                              ),
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                  IconButton(
                    tooltip: 'Logout',
                    icon: Icon(Icons.logout_rounded, size: 20, color: palette.textMuted),
                    onPressed: _logout,
                  ),
                  const SizedBox(height: 16),
                ],
              ),
            ),
          Expanded(
            child: Column(
              children: [
                _TopHeader(palette: palette),
                Expanded(
                  child: Padding(
                    padding: EdgeInsets.all(isDesktop ? 24 : 16),
                    child: _buildCurrentPage(),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: isDesktop
          ? null
          : NavigationBar(
              selectedIndex: _index > 3 ? 0 : _index,
              backgroundColor: palette.surface,
              indicatorColor: palette.textPrimary.withValues(alpha: 0.08),
              onDestinationSelected: (i) => setState(() => _index = i),
              destinations: _navItems
                  .take(4)
                  .map(
                    (item) => NavigationDestination(
                      icon: Icon(item.icon, size: 20),
                      label: item.label,
                    ),
                  )
                  .toList(),
            ),
    );
  }

  Widget _buildCurrentPage() {
    switch (_index) {
      case 0:
        return DashboardScreen(onNavigate: (i) => setState(() => _index = i));
      case 1:
        return const PropertiesScreen();
      case 2:
        return const LeasesScreen();
      case 3:
        return const InvoicesScreen();
      case 4:
        return const PaymentsScreen();
      case 5:
        return const MaintenanceScreen();
      case 6:
        return const AccountingScreen();
      case 7:
        return const AnalyticsScreen();
      case 8:
        return const ContactsScreen();
      case 9:
        return const CmsMarketingScreen();
      case 10:
        return _SettingsPanel(onLogout: _logout);
      default:
        return const DashboardScreen();
    }
  }
}

class _TopHeader extends StatelessWidget {
  final AppColors palette;
  const _TopHeader({required this.palette});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return ListenableBuilder(
      listenable: remsSession,
      builder: (context, _) {
        final tenantLabel = remsSession.tenantId.isNotEmpty ? remsSession.tenantId : 'No Tenant';
        return Container(
          height: 60,
          padding: const EdgeInsets.symmetric(horizontal: 20),
          decoration: BoxDecoration(
            color: palette.canvas,
            border: Border(bottom: BorderSide(color: palette.border)),
          ),
          child: Row(
            children: [
              Text('REMS Enterprise', style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(width: 12),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: palette.surface,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: palette.border),
                ),
                child: Text(
                  remsSession.isOfflineDemo ? '$tenantLabel · Local' : tenantLabel,
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ),
              const Spacer(),
              GestureDetector(
                onTap: themeController.toggle,
                child: Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: palette.surface,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: palette.border),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      _ModeIcon(icon: Icons.wb_sunny_rounded, active: !isDark, palette: palette),
                      const SizedBox(width: 4),
                      _ModeIcon(icon: Icons.nightlight_round, active: isDark, palette: palette),
                    ],
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _ModeIcon extends StatelessWidget {
  final IconData icon;
  final bool active;
  final AppColors palette;
  const _ModeIcon({required this.icon, required this.active, required this.palette});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(5),
      decoration: BoxDecoration(
        color: active ? palette.textPrimary : Colors.transparent,
        shape: BoxShape.circle,
      ),
      child: Icon(
        icon,
        size: 14,
        color: active ? palette.canvas : palette.textMuted,
      ),
    );
  }
}

class _SettingsPanel extends StatefulWidget {
  final VoidCallback onLogout;
  const _SettingsPanel({required this.onLogout});

  @override
  State<_SettingsPanel> createState() => _SettingsPanelState();
}

class _SettingsPanelState extends State<_SettingsPanel> {
  late final TextEditingController _urlCtrl;
  late final TextEditingController _tenantCtrl;

  @override
  void initState() {
    super.initState();
    _urlCtrl = TextEditingController(text: remsSession.baseUrl);
    _tenantCtrl = TextEditingController(text: remsSession.tenantId);
  }

  @override
  void dispose() {
    _urlCtrl.dispose();
    _tenantCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      children: [
        Text('Settings', style: Theme.of(context).textTheme.headlineMedium),
        const SizedBox(height: 16),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Workspace & API Connection', style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 14),
                TextField(
                  controller: _urlCtrl,
                  decoration: const InputDecoration(labelText: 'Backend Base URL'),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _tenantCtrl,
                  decoration: const InputDecoration(labelText: 'Active Tenant (X-Tenant)'),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    FilledButton(
                      onPressed: () {
                        remsSession.setSession(
                          baseUrl: _urlCtrl.text,
                          token: remsSession.token,
                          tenantId: _tenantCtrl.text.trim(),
                          userName: remsSession.userName,
                          userEmail: remsSession.userEmail,
                          isOfflineDemo: remsSession.isOfflineDemo,
                        );
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Session settings updated.')),
                        );
                      },
                      child: const Text('Save Settings'),
                    ),
                    const SizedBox(width: 12),
                    OutlinedButton(
                      onPressed: widget.onLogout,
                      child: const Text('Sign Out'),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
