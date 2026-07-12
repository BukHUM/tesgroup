import 'package:another_flushbar/flushbar.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/app_alert_sheet.dart';

/// Visual tone for user alerts (maps to [AppAlertSheetTone]).
enum AppUserAlertTone {
  error,
  info,
  success,
  warning,
}

/// มาตรฐานแจ้งเตือนผู้ใช้ทั้งแอป
///
/// - **ผลลัพธ์ / ข้อผิดพลาด / toast:** [showAlert] / [toast] / [showBanner]
///   → bottom sheet รูปมาตรฐาน (ชื่อ → แถบสถานะ → ข้อความ → ตกลง)
/// - **ยืนยัน:** [Services.showDialogConfirm] → confirm sheet
/// - **กำลังทำงาน (dismiss ได้):** [showProgressBanner] เท่านั้น — Flushbar
///
/// ห้ามใช้ `ScaffoldMessenger.showSnackBar` หรือ Flushbar ผลลัพธ์ตรง ๆ
class AppUserAlert {
  AppUserAlert._();

  static const int errorBannerSeconds = 10;
  static const int infoBannerSeconds = 6;
  static const int toastBannerSeconds = 3;
  static const int snackFallbackSeconds = 8;

  /// Context หลังกล้อง/GPS/async — หน้าเดิมอาจ unmounted ชั่วคราว
  static BuildContext? resolveDialogContext(dynamic context) {
    if (context is BuildContext && context.mounted) {
      return context;
    }
    final root = appRootNavigatorKey.currentContext;
    if (root != null && root.mounted) {
      return root;
    }
    return null;
  }

  /// Re-resolve หลังงาน async ยาว
  static BuildContext? refreshDialogContext(dynamic context) =>
      resolveDialogContext(context);

  static AppUserAlertTone _toneFromFlags({
    required bool isError,
    AppUserAlertTone? tone,
    String title = '',
    String message = '',
  }) {
    if (tone != null) {
      return tone;
    }
    // Prefer wording (e.g. title「สำเร็จ」) over default isError:true —
    // otherwise success flows show a red「ไม่สำเร็จ」pill.
    final inferred = appAlertToneFromText(title, message);
    return switch (inferred) {
      AppAlertSheetTone.success => AppUserAlertTone.success,
      AppAlertSheetTone.warning => AppUserAlertTone.warning,
      AppAlertSheetTone.error => AppUserAlertTone.error,
      AppAlertSheetTone.info =>
        isError ? AppUserAlertTone.error : AppUserAlertTone.info,
    };
  }

  static AppAlertSheetTone _toSheetTone(AppUserAlertTone tone) {
    return switch (tone) {
      AppUserAlertTone.error => AppAlertSheetTone.error,
      AppUserAlertTone.warning => AppAlertSheetTone.warning,
      AppUserAlertTone.success => AppAlertSheetTone.success,
      AppUserAlertTone.info => AppAlertSheetTone.info,
    };
  }

  static Future<BuildContext?> _waitForContext(dynamic context) async {
    for (var attempt = 0; attempt < 10; attempt++) {
      final ctx = resolveDialogContext(context);
      if (ctx != null) {
        return ctx;
      }
      await Future<void>.delayed(Duration(milliseconds: 50 * (attempt + 1)));
    }
    return resolveDialogContext(context) ?? appRootNavigatorKey.currentContext;
  }

  /// ผลลัพธ์ผู้ใช้ — bottom sheet มาตรฐาน (เดิมเป็น Flushbar)
  static Future<bool> showBanner(
    dynamic context,
    String title,
    String message, {
    bool isError = true,
    AppUserAlertTone? tone,
    // Kept for API compatibility with former Flushbar duration.
    int? durationSeconds,
  }) async {
    final resolvedTone = _toneFromFlags(
      isError: isError,
      tone: tone,
      title: title,
      message: message,
    );
    final displayTitle = title.trim().isEmpty ? 'แจ้งเตือน' : title.trim();
    final displayBody = message.trim().isEmpty ? displayTitle : message.trim();
    // Sheet waits for ตกลง; durationSeconds is unused (legacy Flushbar API).
    assert(durationSeconds == null || durationSeconds >= 0);

    final ctx = await _waitForContext(context);
    if (ctx == null || !ctx.mounted) {
      return false;
    }

    return showAppAlertSheet(
      ctx,
      title: displayTitle,
      message: displayBody,
      tone: _toSheetTone(resolvedTone),
    );
  }

  /// Toast สั้น ๆ → sheet เดียวกัน (ปุ่มตกลง)
  static Future<bool> toast(
    dynamic context,
    String message, {
    String title = '',
    AppUserAlertTone tone = AppUserAlertTone.info,
    int durationSeconds = toastBannerSeconds,
  }) async {
    final resolvedTitle = title.trim().isNotEmpty
        ? title.trim()
        : switch (tone) {
            AppUserAlertTone.error => 'ผิดพลาด',
            AppUserAlertTone.warning => 'คำเตือน',
            AppUserAlertTone.success => 'สำเร็จ',
            AppUserAlertTone.info => 'แจ้งเตือน',
          };
    return showBanner(
      context,
      resolvedTitle,
      message,
      tone: tone,
      durationSeconds: durationSeconds,
    );
  }

  /// แจ้งเตือนผลลัพธ์ — sheet อย่างเดียว ([showModal] เก็บไว้เพื่อ API เดิม ไม่มีผล)
  static Future<void> showAlert(
    dynamic context,
    String title,
    String content, {
    bool isError = true,
    AppUserAlertTone? tone,
    int? bannerSeconds,
    bool showModal = true,
  }) async {
    final displayTitle = title.trim().isEmpty ? 'แจ้งเตือน' : title.trim();
    final displayBody = content.trim().isEmpty ? displayTitle : content.trim();
    final resolvedTone = _toneFromFlags(
      isError: isError,
      tone: tone,
      title: displayTitle,
      message: displayBody,
    );
    // showModal / bannerSeconds kept for API compatibility; always use sheet.
    assert(bannerSeconds == null || bannerSeconds >= 0);
    assert(showModal || !showModal);

    if (resolvedTone == AppUserAlertTone.error) {
      HapticFeedback.mediumImpact();
    }

    await showBanner(
      context,
      displayTitle,
      displayBody,
      tone: resolvedTone,
      durationSeconds: bannerSeconds,
    );
  }

  /// แถบสถานะกำลังทำงาน — dismiss ได้ (เช่น กำลังหา GPS)
  /// ห้ามใช้สำหรับข้อความผลลัพธ์ / ข้อผิดพลาด
  static Flushbar? showProgressBanner(
    dynamic context,
    String title,
    String message, {
    int durationSeconds = 60,
  }) {
    final ctx =
        resolveDialogContext(context) ?? appRootNavigatorKey.currentContext;
    if (ctx == null || !ctx.mounted) {
      return null;
    }

    final displayTitle = title.trim().isEmpty ? 'กำลังดำเนินการ' : title.trim();
    final displayBody = message.trim().isEmpty ? displayTitle : message.trim();

    late final Flushbar bar;
    bar = Flushbar(
      backgroundColor: AppTheme.primary700,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      margin: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        AppTheme.gapXl,
      ),
      flushbarPosition: FlushbarPosition.BOTTOM,
      titleText: Text(
        displayTitle,
        style: AppTheme.prompt(
          color: Colors.white,
          fontWeight: FontWeight.w600,
          fontSize: 15,
        ),
      ),
      messageText: Text(
        displayBody,
        style: AppTheme.prompt(color: Colors.white70, fontSize: 13),
      ),
      duration: Duration(seconds: durationSeconds),
      reverseAnimationCurve: Curves.decelerate,
      isDismissible: true,
      mainButton: TextButton(
        onPressed: () => bar.dismiss(true),
        child: Text(
          'ปิด',
          style: AppTheme.prompt(
            color: const Color(0xFFFCD34D),
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
    )..show(ctx);

    return bar;
  }
}
