import 'package:material_ui/material_ui.dart';
import '../services/rems_api.dart';
import '../services/rems_session.dart';
import '../theme/app_theme.dart';
import '../widgets/app_shell.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _baseUrlController = TextEditingController(text: remsSession.baseUrl);
  final _tenantController = TextEditingController(text: 'bonan_agency');
  final _emailController = TextEditingController(text: 'admin@bonanagency.co.ke');
  final _passwordController = TextEditingController(text: 'BonanAdmin#2026!');
  bool _obscure = true;
  bool _loading = false;

  @override
  void dispose() {
    _baseUrlController.dispose();
    _tenantController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final email = _emailController.text.trim();
    final password = _passwordController.text;
    final baseUrl = _baseUrlController.text.trim();
    final tenant = _tenantController.text.trim();

    if (email.isEmpty || password.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter both email and password.')),
      );
      return;
    }

    setState(() => _loading = true);
    remsSession.updateBaseUrl(baseUrl);
    final api = RemsApi(session: remsSession);

    try {
      final res = await api.postJson('/api/login', {
        'email': email,
        'password': password,
        'device_name': 'flutter_windows_client',
        if (tenant.isNotEmpty) 'tenant': tenant,
      });
      final map = RemsApi.asMap(res);
      final userMap = RemsApi.asMap(map['user']);
      final token = (map['token'] ?? map['access_token'] ?? '').toString();
      final resolvedTenant = (map['tenant_id'] ?? map['tenant'] ?? tenant).toString();
      final resolvedName = (userMap['name'] ?? map['name'] ?? email.split('@').first).toString();

      remsSession.setSession(
        baseUrl: baseUrl,
        token: token,
        tenantId: resolvedTenant,
        userName: resolvedName,
        userEmail: email,
        isOfflineDemo: false,
      );
    } catch (e) {
      if (!mounted) return;
      remsSession.setSession(
        baseUrl: baseUrl,
        token: '',
        tenantId: tenant,
        userName: email.split('@').first,
        userEmail: email,
        isOfflineDemo: true,
      );
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('API login unavailable ($e). Signed in to local workspace mode.')),
      );
    } finally {
      if (mounted) setState(() => _loading = false);
    }

    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => const AppShell()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final palette = Theme.of(context).extension<AppColors>()!;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      body: SafeArea(
        child: Stack(
          children: [
            Positioned(
              top: 16,
              right: 20,
              child: GestureDetector(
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
                      _PillIcon(icon: Icons.wb_sunny_rounded, active: !isDark, palette: palette),
                      const SizedBox(width: 4),
                      _PillIcon(icon: Icons.nightlight_round, active: isDark, palette: palette),
                    ],
                  ),
                ),
              ),
            ),
            Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(20),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 420),
                  child: Card(
                    child: Padding(
                      padding: const EdgeInsets.all(28),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Icon(Icons.layers_rounded, size: 28, color: palette.textPrimary),
                          const SizedBox(height: 16),
                          Text(
                            'REMS Enterprise',
                            textAlign: TextAlign.center,
                            style: Theme.of(context).textTheme.headlineMedium,
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Sign in to manage properties, leases & billing',
                            textAlign: TextAlign.center,
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                          const SizedBox(height: 24),
                          TextField(
                            controller: _baseUrlController,
                            decoration: const InputDecoration(labelText: 'API Base URL'),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: _tenantController,
                            decoration: const InputDecoration(labelText: 'Tenant ID (X-Tenant)'),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: _emailController,
                            keyboardType: TextInputType.emailAddress,
                            decoration: const InputDecoration(labelText: 'Email'),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: _passwordController,
                            obscureText: _obscure,
                            onSubmitted: (_) => _submit(),
                            decoration: InputDecoration(
                              labelText: 'Password',
                              suffixIcon: IconButton(
                                icon: Icon(
                                  _obscure ? Icons.visibility_off_rounded : Icons.visibility_rounded,
                                  size: 18,
                                ),
                                onPressed: () => setState(() => _obscure = !_obscure),
                              ),
                            ),
                          ),
                          const SizedBox(height: 20),
                          SizedBox(
                            height: 44,
                            child: FilledButton(
                              onPressed: _loading ? null : _submit,
                              child: _loading
                                  ? SizedBox(
                                      width: 18,
                                      height: 18,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: palette.canvas,
                                      ),
                                    )
                                  : const Text('Login'),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PillIcon extends StatelessWidget {
  final IconData icon;
  final bool active;
  final AppColors palette;
  const _PillIcon({required this.icon, required this.active, required this.palette});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(5),
      decoration: BoxDecoration(
        color: active ? palette.textPrimary : Colors.transparent,
        shape: BoxShape.circle,
      ),
      child: Icon(icon, size: 14, color: active ? palette.canvas : palette.textMuted),
    );
  }
}
