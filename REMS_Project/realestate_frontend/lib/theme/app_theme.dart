import 'package:material_ui/material_ui.dart';
import 'package:google_fonts/google_fonts.dart';

class ThemeController extends ValueNotifier<ThemeMode> {
  ThemeController() : super(ThemeMode.light);

  void toggle() {
    value = value == ThemeMode.light ? ThemeMode.dark : ThemeMode.light;
  }
}

final themeController = ThemeController();

class AppColors extends ThemeExtension<AppColors> {
  final Color canvas;
  final Color surface;
  final Color border;
  final Color textPrimary;
  final Color textMuted;
  final Color accent;
  final Color successBg;
  final Color successText;
  final Color warningBg;
  final Color warningText;

  const AppColors({
    required this.canvas,
    required this.surface,
    required this.border,
    required this.textPrimary,
    required this.textMuted,
    required this.accent,
    required this.successBg,
    required this.successText,
    required this.warningBg,
    required this.warningText,
  });

  static const light = AppColors(
    canvas: Color(0xFFFAFAFA),
    surface: Color(0xFFFFFFFF),
    border: Color(0xFFE4E4E7),
    textPrimary: Color(0xFF09090B),
    textMuted: Color(0xFF71717A),
    accent: Color(0xFF10B981),
    successBg: Color(0xFFDCFCE7),
    successText: Color(0xFF15803D),
    warningBg: Color(0xFFFEF3C7),
    warningText: Color(0xFFB45309),
  );

  static const dark = AppColors(
    canvas: Color(0xFF09090B),
    surface: Color(0xFF111113),
    border: Color(0xFF27272A),
    textPrimary: Color(0xFFFAFAFA),
    textMuted: Color(0xFFA1A1AA),
    accent: Color(0xFF10B981),
    successBg: Color(0xFF052E16),
    successText: Color(0xFF4ADE80),
    warningBg: Color(0xFF451A03),
    warningText: Color(0xFFFBBF24),
  );

  Color get backgroundGray => canvas;
  Color get primaryBlue => textPrimary;
  Color get yellowAccent => warningText;

  @override
  AppColors copyWith({
    Color? canvas,
    Color? surface,
    Color? border,
    Color? textPrimary,
    Color? textMuted,
    Color? accent,
    Color? successBg,
    Color? successText,
    Color? warningBg,
    Color? warningText,
  }) =>
      AppColors(
        canvas: canvas ?? this.canvas,
        surface: surface ?? this.surface,
        border: border ?? this.border,
        textPrimary: textPrimary ?? this.textPrimary,
        textMuted: textMuted ?? this.textMuted,
        accent: accent ?? this.accent,
        successBg: successBg ?? this.successBg,
        successText: successText ?? this.successText,
        warningBg: warningBg ?? this.warningBg,
        warningText: warningText ?? this.warningText,
      );

  @override
  AppColors lerp(ThemeExtension<AppColors>? other, double t) {
    if (other is! AppColors) return this;
    return AppColors(
      canvas: Color.lerp(canvas, other.canvas, t)!,
      surface: Color.lerp(surface, other.surface, t)!,
      border: Color.lerp(border, other.border, t)!,
      textPrimary: Color.lerp(textPrimary, other.textPrimary, t)!,
      textMuted: Color.lerp(textMuted, other.textMuted, t)!,
      accent: Color.lerp(accent, other.accent, t)!,
      successBg: Color.lerp(successBg, other.successBg, t)!,
      successText: Color.lerp(successText, other.successText, t)!,
      warningBg: Color.lerp(warningBg, other.warningBg, t)!,
      warningText: Color.lerp(warningText, other.warningText, t)!,
    );
  }
}

class AppTheme {
  static ThemeData build(Brightness brightness) {
    final isDark = brightness == Brightness.dark;
    final palette = isDark ? AppColors.dark : AppColors.light;

    final baseText = GoogleFonts.plusJakartaSansTextTheme(
      isDark ? ThemeData.dark().textTheme : ThemeData.light().textTheme,
    ).apply(
      bodyColor: palette.textPrimary,
      displayColor: palette.textPrimary,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: brightness,
      scaffoldBackgroundColor: palette.canvas,
      extensions: [palette],
      textTheme: baseText.copyWith(
        headlineMedium: baseText.headlineMedium?.copyWith(
          fontSize: 22,
          fontWeight: FontWeight.w700,
          letterSpacing: -0.5,
        ),
        titleMedium: baseText.titleMedium?.copyWith(
          fontSize: 15,
          fontWeight: FontWeight.w600,
          letterSpacing: -0.2,
        ),
        bodyMedium: baseText.bodyMedium?.copyWith(fontSize: 13),
        bodySmall: baseText.bodySmall?.copyWith(
          fontSize: 12,
          color: palette.textMuted,
        ),
      ),
      cardTheme: CardThemeData(
        color: palette.surface,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: BorderSide(color: palette.border, width: 1),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: palette.textPrimary,
          foregroundColor: palette.canvas,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
          textStyle: const TextStyle(fontWeight: FontWeight.w600),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: palette.textPrimary,
          side: BorderSide(color: palette.border),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          textStyle: const TextStyle(fontWeight: FontWeight.w600),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: palette.surface,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: palette.border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: palette.border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: palette.textPrimary, width: 1.2),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        width: 380,
        backgroundColor: isDark ? const Color(0xFF27272A) : const Color(0xFF18181B),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    );
  }
}
