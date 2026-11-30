import 'package:flutter/material.dart';
import '../services/sanctum_auth_service.dart';
import 'custom_analytics_screen.dart';

class SanctumLoginScreen extends StatefulWidget {
  const SanctumLoginScreen({
    super.key,
    required this.authService,
  });

  final SanctumAuthService authService;

  @override
  State<SanctumLoginScreen> createState() => _SanctumLoginScreenState();
}

class _SanctumLoginScreenState extends State<SanctumLoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _baseUrlController = TextEditingController(text: 'http://127.0.0.1:8000');
  final _tenantController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _isSubmitting = false;
  bool _obscurePassword = true;
  String? _errorMessage;

  @override
  void dispose() {
    _baseUrlController.dispose();
    _tenantController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) {
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final SanctumSession session = await widget.authService.login(
        email: _emailController.text,
        password: _passwordController.text,
        baseUrl: _baseUrlController.text,
        tenantId: _tenantController.text.trim().isEmpty
            ? null
            : _tenantController.text.trim(),
      );

      if (!mounted) return;
      final api = widget.authService.createAnalyticsClient(session);

      await Navigator.of(context).pushReplacement(
        MaterialPageRoute<void>(
          builder: (_) => CustomAnalyticsScreen(api: api),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Login failed: $e';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isSubmitting = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('REMS Sanctum Sign In')),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(
                          'Investor & Operator Portal',
                          style: Theme.of(context).textTheme.titleLarge,
                        ),
                        const SizedBox(height: 6),
                        Text(
                          'Authenticate with Laravel Sanctum to load tenant analytics and monochrome PDF statements.',
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                        const SizedBox(height: 16),
                        TextFormField(
                          controller: _baseUrlController,
                          decoration: const InputDecoration(
                            labelText: 'Backend Base URL',
                            hintText: 'http://127.0.0.1:8000',
                          ),
                          validator: (v) => (v == null || v.trim().isEmpty)
                              ? 'Base URL is required'
                              : null,
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: _tenantController,
                          decoration: const InputDecoration(
                            labelText: 'Tenant ID / Slug (Optional)',
                            hintText: 'e.g. tenantacme_agency',
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: _emailController,
                          keyboardType: TextInputType.emailAddress,
                          decoration: const InputDecoration(labelText: 'Email'),
                          validator: (v) => (v == null || !v.contains('@'))
                              ? 'Enter a valid email'
                              : null,
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: _passwordController,
                          obscureText: _obscurePassword,
                          decoration: InputDecoration(
                            labelText: 'Password',
                            suffixIcon: IconButton(
                              onPressed: () => setState(
                                () => _obscurePassword = !_obscurePassword,
                              ),
                              icon: Icon(
                                _obscurePassword
                                    ? Icons.visibility
                                    : Icons.visibility_off,
                              ),
                            ),
                          ),
                          validator: (v) => (v == null || v.isEmpty)
                              ? 'Password is required'
                              : null,
                        ),
                        if (_errorMessage != null) ...[
                          const SizedBox(height: 12),
                          Text(
                            _errorMessage!,
                            style: TextStyle(
                              color: Theme.of(context).colorScheme.error,
                            ),
                          ),
                        ],
                        const SizedBox(height: 18),
                        FilledButton.icon(
                          onPressed: _isSubmitting ? null : _submit,
                          icon: const Icon(Icons.login),
                          label: Text(
                            _isSubmitting ? 'Signing in...' : 'Sign In with Sanctum',
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}