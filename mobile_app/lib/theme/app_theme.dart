import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

/// Aligns with Laravel CMS (`resources/css/app.css`, `docs/UI_STANDARD.md`).
class AppTheme {
  AppTheme._();

  static const Color primary500 = Color(0xFF3B82F6);
  static const Color primary600 = Color(0xFF2563EB);
  static const Color primary700 = Color(0xFF1D4ED8);
  /// Light blue strip (same family as [ColorScheme.primaryContainer]).
  static const Color primaryContainer = Color(0xFFDBEAFE);
  static const Color gray50 = Color(0xFFF9FAFB);
  static const Color gray200 = Color(0xFFE5E7EB);
  static const Color gray300 = Color(0xFFD1D5DB);
  static const Color gray600 = Color(0xFF4B5563);
  static const Color gray700 = Color(0xFF374151);
  static const Color gray800 = Color(0xFF1F2937);
  static const Color error = Color(0xFFEF4444);
  static const Color success = Color(0xFF10B981);

  // —— Layout (aligned with home / CMS cards) ——
  static const double radiusSm = 8;
  static const double radiusMd = 12;
  static const double radiusLg = 16;
  static const double screenPaddingH = 16;
  static const double screenPaddingV = 12;
  static const double gapSm = 6;
  static const double gapMd = 8;
  static const double gapLg = 12;
  static const double gapXl = 16;
  static const double topBarPaddingT = 10;
  static const double topBarPaddingB = 12;

  /// Prompt styles for screens that do not inherit [ThemeData.textTheme] (e.g. raw [Text]).
  static TextStyle prompt({
    double fontSize = 14,
    FontWeight fontWeight = FontWeight.w500,
    Color? color,
    double? height,
  }) {
    return GoogleFonts.prompt(
      fontSize: fontSize,
      fontWeight: fontWeight,
      color: color ?? gray800,
      height: height,
    );
  }

  static ThemeData light() {
    final colorScheme = ColorScheme.light(
      primary: primary600,
      onPrimary: Colors.white,
      primaryContainer: Color(0xFFDBEAFE),
      onPrimaryContainer: primary700,
      secondary: primary500,
      onSecondary: Colors.white,
      surface: Colors.white,
      onSurface: gray800,
      onSurfaceVariant: gray600,
      outline: gray300,
      error: error,
      onError: Colors.white,
      errorContainer: Color(0xFFFEE2E2),
      onErrorContainer: Color(0xFF991B1B),
    );

    final base = ThemeData(
      useMaterial3: true,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: gray50,
    );

    final prompt = GoogleFonts.promptTextTheme(base.textTheme);

    return base.copyWith(
      textTheme: prompt,
      appBarTheme: AppBarTheme(
        centerTitle: true,
        elevation: 0,
        scrolledUnderElevation: 1,
        shadowColor: Colors.black26,
        surfaceTintColor: Colors.transparent,
        backgroundColor: primaryContainer,
        foregroundColor: primary700,
        iconTheme: const IconThemeData(color: primary700, size: 22),
        titleTextStyle: GoogleFonts.prompt(
          fontSize: 18,
          fontWeight: FontWeight.w700,
          color: gray800,
        ),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
          side: const BorderSide(color: gray200),
        ),
        color: Colors.white,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: gray200, width: 2),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: gray200, width: 2),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: primary500, width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: error, width: 2),
        ),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: primary600,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          textStyle: GoogleFonts.prompt(
            fontSize: 16,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: primary600,
          side: const BorderSide(color: gray300, width: 1.5),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          textStyle: GoogleFonts.prompt(fontWeight: FontWeight.w500),
        ),
      ),
    );
  }
}
