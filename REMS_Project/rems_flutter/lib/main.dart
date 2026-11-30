import 'package:flutter/material.dart';
import 'screens/custom_analytics_screen.dart';
import 'screens/sanctum_login_screen.dart';
import 'services/sanctum_auth_service.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const RemsFlutterApp());
}

class RemsFlutterApp extends StatelessWidget {
  const RemsFlutterApp({super.key});

  @override
  Widget build(BuildContext context) {
    final authService = SanctumAuthService();

    return MaterialApp(
      title: 'REMS Investor Analytics',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorSchemeSeed: Colors.teal,
      ),
      home: FutureBuilder(
        future: authService.loadSession(),
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Scaffold(
              body: Center(child: CircularProgressIndicator()),
            );
          }

          final session = snapshot.data;
          if (session is SanctumSession && session.token.isNotEmpty) {
            return CustomAnalyticsScreen(
              api: authService.createAnalyticsClient(session),
              authService: authService,
            );
          }

          return SanctumLoginScreen(authService: authService);
        },
      ),
    );
  }
}