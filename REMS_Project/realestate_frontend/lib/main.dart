import 'package:material_ui/material_ui.dart';
import 'screens/login_screen.dart';
import 'theme/app_theme.dart';

void main() {
  runApp(const RemsApp());
}

class RemsApp extends StatelessWidget {
  const RemsApp({super.key});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<ThemeMode>(
      valueListenable: themeController,
      builder: (context, mode, _) {
        return MaterialApp(
          title: 'REMS Enterprise',
          debugShowCheckedModeBanner: false,
          themeMode: mode,
          theme: AppTheme.build(Brightness.light),
          darkTheme: AppTheme.build(Brightness.dark),
          home: const LoginScreen(),
        );
      },
    );
  }
}