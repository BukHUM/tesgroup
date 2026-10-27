import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

/// Aligns with Laravel CMS (`resources/css/app.css`, `docs/UI_STANDARD.md`).
class AppTheme {
  AppTheme._();

  // —— Brand blue (TES logo / web `--brand-blue`) ——
  static const Color primary50 = Color(0xFFF5FAFD);
  static const Color primary100 = Color(0xFFE3F2FD);
  static const Color primary200 = Color(0xFFBBDEFB);
  static const Color primary400 = Color(0xFF64B5F6);
  static const Color primary500 = Color(0xFF42A5F5);
  static const Color primary600 = Color(0xFF42A5F5);
  static const Color primary700 = Color(0xFF1E88E5);
  static const Color primary800 = Color(0xFF1565C0);
  static const Color primaryContainer = primary100;

  // —— Brand green ——
  static const Color success = Color(0xFF689F38);
  static const Color successLight = Color(0xFF7CB342);
  static const Color successDark = Color(0xFF558B2F);
  static const Color successContainer = Color(0xFFF1F8E9);

  static const Color warning = Color(0xFFFFA726);
  static const Color warningDark = Color(0xFFE65100);
  static const Color warningContainer = Color(0xFFFFF3E0);

  static const Color gray50 = Color(0xFFFAFAFA);
  static const Color gray100 = Color(0xFFF5F5F5);
  static const Color gray200 = Color(0xFFEEEEEE);
  static const Color gray300 = Color(0xFFE0E0E0);
  static const Color gray400 = Color(0xFF9E9E9E);
  static const Color gray500 = Color(0xFF757575);
  static const Color gray600 = Color(0xFF616161);
  static const Color gray700 = Color(0xFF424242);
  static const Color gray800 = Color(0xFF303030);
  static const Color gray900 = Color(0xFF212121);
  static const Color error = Color(0xFFEF4444);
  static const Color errorDark = Color(0xFFB91C1C);
  static const Color errorContainer = Color(0xFFFEE2E2);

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

  /// Card shadow matching web `--tes-shadow-card`.
  static List<BoxShadow> get cardShadow => [
        BoxShadow(
          color: const Color(0xFF212121).withValues(alpha: 0.06),
          blurRadius: 3,
          offset: const Offset(0, 1),
        ),
        BoxShadow(
          color: primary500.withValues(alpha: 0.06),
          blurRadius: 12,
          offset: const Offset(0, 4),
        ),
      ];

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
      primaryContainer: primary100,
      onPrimaryContainer: primary800,
      secondary: primary700,
      onSecondary: Colors.white,
      surface: Colors.white,
      onSurface: gray800,
      onSurfaceVariant: gray600,
      outline: gray300,
      error: error,
      onError: Colors.white,
      errorContainer: errorContainer,
      onErrorContainer: Color(0xFF991B1B),
    );

    final base = ThemeData(
      useMaterial3: true,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: gray50,
    );

    final promptTheme = GoogleFonts.promptTextTheme(base.textTheme);

    return base.copyWith(
      textTheme: promptTheme,
      appBarTheme: AppBarTheme(
        centerTitle: true,
        elevation: 0,
        scrolledUnderElevation: 1,
        shadowColor: Colors.black26,
        surfaceTintColor: Colors.transparent,
        backgroundColor: primaryContainer,
        foregroundColor: primary800,
        iconTheme: const IconThemeData(color: primary800, size: 22),
        titleTextStyle: GoogleFonts.prompt(
          fontSize: 18,
          fontWeight: FontWeight.w700,
          color: gray800,
        ),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          side: const BorderSide(color: gray200),
        ),
        color: Colors.white,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: gray300, width: 1),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: gray300, width: 1),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: primary500, width: 1.5),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: error, width: 1.5),
        ),
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: primary600,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(radiusMd),
          ),
          textStyle: GoogleFonts.prompt(
            fontSize: 16,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: primary700,
          side: const BorderSide(color: gray300, width: 1.5),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(radiusMd),
          ),
          textStyle: GoogleFonts.prompt(fontWeight: FontWeight.w500),
        ),
      ),
      // Safety net if any legacy SnackBar remains — match bottom floating banners.
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: primary700,
        contentTextStyle: GoogleFonts.prompt(
          fontSize: 14,
          fontWeight: FontWeight.w500,
          color: Colors.white,
        ),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(radiusMd),
        ),
        insetPadding: const EdgeInsets.fromLTRB(
          screenPaddingH,
          0,
          screenPaddingH,
          gapXl,
        ),
      ),
    );
  }
}

/// Gradient presets for home / flow action buttons (web dashboard tones).
class AppGradients {
  AppGradients._();

  static const List<Color> hospital = [
    AppTheme.successDark,
    AppTheme.successLight,
  ];
  static const List<Color> factory = [
    AppTheme.primary800,
    AppTheme.primary500,
  ];
  static const List<Color> checkIn = [
    AppTheme.warningDark,
    AppTheme.warning,
  ];
  static const List<Color> firstWeight = [
    AppTheme.primary800,
    AppTheme.primary400,
  ];
  static const List<Color> position = [
    AppTheme.primary700,
    AppTheme.primary400,
  ];
  static const List<Color> damage = [
    Color(0xFFC62828),
    AppTheme.error,
  ];
  static const List<Color> changeRequest = [
    Color(0xFF6D4C41),
    AppTheme.warning,
  ];
  static const List<Color> map = [
    AppTheme.successDark,
    AppTheme.success,
  ];
  /// ปุ่มแผนที่ (แยกสีจากเช็คอิน)
  static const List<Color> mapNav = [
    AppTheme.primary800,
    AppTheme.primary500,
  ];
  /// ปุ่มแจ้ง "กำลังเดินทาง" (LINE + ติดตามลูกค้า)
  static const List<Color> departure = [
    AppTheme.primary700,
    AppTheme.primary500,
  ];
  static const List<Color> arrived = [
    AppTheme.successDark,
    AppTheme.successLight,
  ];
  static const List<Color> checkout = [
    Color(0xFF0F766E), // teal-700 — CTA ชัด ไม่คล้ายปุ่ม disabled เทา
    Color(0xFF14B8A6), // teal-500
  ];
  static const List<Color> unload = AppGradients.checkIn;
  static const List<Color> scanBin = [
    AppTheme.primary700,
    AppTheme.primary400,
  ];
  static const List<Color> scanQr = AppGradients.checkIn;
  static const List<Color> neutral = [
    AppTheme.gray700,
    AppTheme.gray500,
  ];

  /// Home dashboard menu — softer than [hospital]/[factory] flow CTAs.
  static List<Color> _softMenuPair(Color a, Color b) => [
        Color.lerp(a, Colors.white, 0.24)!,
        Color.lerp(b, Colors.white, 0.30)!,
      ];

  static final List<Color> homeMenuHospital = _softMenuPair(
    AppTheme.successDark,
    AppTheme.successLight,
  );
  static final List<Color> homeMenuFactory = _softMenuPair(
    AppTheme.primary800,
    AppTheme.primary500,
  );
  static final List<Color> homeMenuCheckIn = _softMenuPair(
    AppTheme.warningDark,
    AppTheme.warning,
  );
  static final List<Color> homeMenuChangeRequest = _softMenuPair(
    const Color(0xFF6D4C41),
    AppTheme.warning,
  );
  static final List<Color> homeMenuFirstWeight = _softMenuPair(
    AppTheme.primary800,
    AppTheme.primary400,
  );
}

/// สีหน้าแรก (การ์ดงานถัดไป + เมนูจัดกลุ่ม) — ดู docs/mockups/home-next-action/README.md
class AppHomeColors {
  AppHomeColors._();

  // สีจากโลโก้ TES Group (public/logo.png) — ใช้เป็นสีตกแต่ง/เส้น เท่านั้น
  static const Color logoBlue = Color(0xFF38A3D8);
  static const Color logoGreen = Color(0xFF88C058);
  static const Color logoGreenDeep = Color(0xFF58A860);

  /// ฟ้าโลโก้ทำให้เข้ม — ตัวหนังสือขาวบนพื้นนี้ 5.13:1
  static const Color primary = Color(0xFF1873AD);
  static const Color primarySoft = Color(0xFFE6F4FB);
  static const Color primaryLine = Color(0xFFCDE8F6);

  static const Color greenSoft = Color(0xFFEEF7E6);
  static const Color greenLine = Color(0xFFDCEFCC);
  static const Color greenText = Color(0xFF2F6B1F);
  static const Color greenButton = Color(0xFF2F7D3A);

  static const Color warningSoft = Color(0xFFFBF3E4);
  static const Color warningLine = Color(0xFFECD3A3);
  static const Color warningAccent = Color(0xFFE0A43A);
  static const Color warningText = Color(0xFF7A4E08);

  static const Color ink900 = Color(0xFF161B1A);
  static const Color ink600 = Color(0xFF4B5453);
  static const Color ink500 = Color(0xFF68716F);
  static const Color ink300 = Color(0xFFC3C9C9);
  static const Color ink200 = Color(0xFFDCE0E0);
  static const Color ink50 = Color(0xFFF6F7F7);

  static const Color dangerSoft = Color(0xFFFCEDEC);
  static const Color dangerText = Color(0xFF982C24);
}

/// สีไอคอนต่อเมนู — ชุดเดียวกับหน้าตั้งค่าแอปมือถือบนเว็บ
/// (resources/views/settings/partials/mobile/tab-home.blade.php)
class AppMenuColor {
  const AppMenuColor(this.background, this.foreground);

  final Color background;
  final Color foreground;

  static const collection = AppMenuColor(Color(0xFFF3E8FF), Color(0xFF9333EA));
  static const factory = AppMenuColor(Color(0xFFFFEDD5), Color(0xFFEA580C));
  static const factoryVisit = AppMenuColor(Color(0xFFFFE4E6), Color(0xFFE11D48));
  static const transferHub = AppMenuColor(Color(0xFFEDE9FE), Color(0xFF7C3AED));
  static const transferHaul = AppMenuColor(Color(0xFFE0F2FE), Color(0xFF0284C7));
  static const checkIn = AppMenuColor(Color(0xFFDBEAFE), Color(0xFF2563EB));
  static const tankChange = AppMenuColor(Color(0xFFCCFBF1), Color(0xFF0D9488));
  static const firstWeight = AppMenuColor(Color(0xFFD1FAE5), Color(0xFF059669));
  static const endOfDay = AppMenuColor(Color(0xFFE0E7FF), Color(0xFF4F46E5));
}
