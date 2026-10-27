import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// Colours that are not design tokens (kept here so `Color(0x…)` never appears outside lib/ui/theme/).
abstract final class AppThemeColors {
  static const Color transparent = Color(0x00000000);
}

/// The app theme, built only from generated tokens (`design/tokens.json`).
///
/// - Neutral base + one brand colour; no seed-generated palette, no surface tint.
/// - Focus: the border never changes on focus (`focusedBorder` == `enabledBorder`);
///   `RingFocus` draws the only focus indicator (AGENTS.md rule 11).
/// - Elevation 0 + 1 px borders instead of shadows.
ThemeData buildAppTheme() {
  const scheme = ColorScheme(
    brightness: Brightness.light,
    primary: AppColors.brand600,
    onPrimary: AppColors.white,
    primaryContainer: AppColors.brand50,
    onPrimaryContainer: AppColors.brand800,
    secondary: AppColors.ink700,
    onSecondary: AppColors.white,
    error: AppColors.danger600,
    onError: AppColors.white,
    surface: AppColors.white,
    onSurface: AppColors.ink900,
    onSurfaceVariant: AppColors.ink600,
    surfaceContainerLowest: AppColors.white,
    surfaceContainerLow: AppColors.ink50,
    surfaceContainer: AppColors.ink50,
    surfaceContainerHigh: AppColors.ink100,
    outline: AppColors.ink300,
    outlineVariant: AppColors.ink200,
    surfaceTint: AppThemeColors.transparent,
  );

  final radius = BorderRadius.circular(AppRadius.md);
  final fieldBorder = OutlineInputBorder(borderRadius: radius, borderSide: const BorderSide(color: AppColors.ink300));
  final errorBorder = fieldBorder.copyWith(borderSide: const BorderSide(color: AppColors.danger600));
  final disabledBorder = fieldBorder.copyWith(borderSide: const BorderSide(color: AppColors.ink200));
  const noOverlay = WidgetStatePropertyAll<Color>(AppThemeColors.transparent);

  final textTheme = const TextTheme(
    headlineSmall: TextStyle(fontSize: AppFont.size2xl, fontWeight: FontWeight.w600, height: AppFont.lineHeightTight),
    titleLarge: TextStyle(fontSize: AppFont.sizeXl, fontWeight: FontWeight.w600, height: AppFont.lineHeightTight),
    titleMedium: TextStyle(fontSize: AppFont.sizeMd, fontWeight: FontWeight.w600, height: AppFont.lineHeightTight),
    titleSmall: TextStyle(fontSize: AppFont.sizeBase, fontWeight: FontWeight.w500),
    bodyLarge: TextStyle(fontSize: AppFont.sizeMd, height: AppFont.lineHeightBody),
    bodyMedium: TextStyle(fontSize: AppFont.sizeBase, height: AppFont.lineHeightBody),
    bodySmall: TextStyle(fontSize: AppFont.sizeSm, height: AppFont.lineHeightBody),
    labelLarge: TextStyle(fontSize: AppFont.sizeBase, fontWeight: FontWeight.w500),
    labelMedium: TextStyle(fontSize: AppFont.sizeSm, fontWeight: FontWeight.w500),
    labelSmall: TextStyle(fontSize: AppFont.sizeXs, fontWeight: FontWeight.w500),
  ).apply(bodyColor: AppColors.ink900, displayColor: AppColors.ink900);

  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    fontFamily: AppFont.family,
    fontFamilyFallback: AppFont.fallback,
    textTheme: textTheme,
    scaffoldBackgroundColor: AppColors.ink50,
    canvasColor: AppColors.white,
    dividerColor: AppColors.ink200,
    // Focus is shown by RingFocus only — no Material focus overlay.
    focusColor: AppThemeColors.transparent,
    hoverColor: AppColors.ink100,
    materialTapTargetSize: MaterialTapTargetSize.padded,
    visualDensity: VisualDensity.standard,
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: AppColors.white,
      isDense: false,
      contentPadding: const EdgeInsets.symmetric(horizontal: AppSpace.s3, vertical: AppSpace.s3),
      border: fieldBorder,
      enabledBorder: fieldBorder,
      focusedBorder: fieldBorder, // same colour as enabled: ring only
      errorBorder: errorBorder,
      focusedErrorBorder: errorBorder, // same as error: ring only
      disabledBorder: disabledBorder,
      hintStyle: const TextStyle(color: AppColors.ink500),
      helperStyle: const TextStyle(color: AppColors.ink600, fontSize: AppFont.sizeSm),
      errorStyle: const TextStyle(color: AppColors.danger700, fontSize: AppFont.sizeSm),
      helperMaxLines: 3,
      errorMaxLines: 3,
    ),
    appBarTheme: const AppBarTheme(
      elevation: 0,
      scrolledUnderElevation: 0,
      backgroundColor: AppColors.white,
      foregroundColor: AppColors.ink900,
      surfaceTintColor: AppThemeColors.transparent,
      centerTitle: false,
    ),
    cardTheme: CardThemeData(
      elevation: 0,
      margin: EdgeInsets.zero,
      color: AppColors.white,
      surfaceTintColor: AppThemeColors.transparent,
      shape: RoundedRectangleBorder(borderRadius: radius, side: const BorderSide(color: AppColors.ink200)),
    ),
    dividerTheme: const DividerThemeData(color: AppColors.ink200, thickness: 1, space: 1),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size(AppLayout.touchTarget, AppLayout.touchTarget),
        shape: RoundedRectangleBorder(borderRadius: radius),
        elevation: 0,
      ).copyWith(overlayColor: noOverlay),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(AppLayout.touchTarget, AppLayout.touchTarget),
        foregroundColor: AppColors.ink800,
        side: const BorderSide(color: AppColors.ink300),
        shape: RoundedRectangleBorder(borderRadius: radius),
      ).copyWith(overlayColor: noOverlay),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(
        minimumSize: const Size(AppLayout.touchTarget, AppLayout.touchTarget),
        foregroundColor: AppColors.brand700,
        shape: RoundedRectangleBorder(borderRadius: radius),
      ).copyWith(overlayColor: noOverlay),
    ),
    menuTheme: MenuThemeData(
      style: MenuStyle(
        backgroundColor: const WidgetStatePropertyAll(AppColors.white),
        surfaceTintColor: const WidgetStatePropertyAll(AppThemeColors.transparent),
        elevation: const WidgetStatePropertyAll(2),
        shape: WidgetStatePropertyAll(
          RoundedRectangleBorder(borderRadius: radius, side: const BorderSide(color: AppColors.ink200)),
        ),
      ),
    ),
    tooltipTheme: TooltipThemeData(
      decoration: BoxDecoration(color: AppColors.ink900, borderRadius: BorderRadius.circular(AppRadius.sm)),
      textStyle: const TextStyle(color: AppColors.white, fontSize: AppFont.sizeSm),
      waitDuration: AppMotion.base,
    ),
    bottomSheetTheme: const BottomSheetThemeData(
      backgroundColor: AppColors.white,
      surfaceTintColor: AppThemeColors.transparent,
      showDragHandle: true,
    ),
    snackBarTheme: const SnackBarThemeData(behavior: SnackBarBehavior.floating),
    progressIndicatorTheme: const ProgressIndicatorThemeData(color: AppColors.brand600),
    textSelectionTheme: const TextSelectionThemeData(cursorColor: AppColors.brand600),
  );
}
