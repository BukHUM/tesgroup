import 'package:another_flushbar/flushbar.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

/// มาตรฐานแจ้งเตือนผู้ใช้ทั้งแอป — แถบด้านบน (Flushbar) + dialog + fallback
class AppUserAlert {
  AppUserAlert._();

  static const int errorBannerSeconds = 10;
  static const int infoBannerSeconds = 6;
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

  /// แถบแจ้งเตือนด้านบน — ใช้ทั้งแอป (error = แดง, info = น้ำเงิน TES)
  static Flushbar? showBanner(
    dynamic context,
    String title,
    String message, {
    bool isError = true,
    int? durationSeconds,
  }) {
    final ctx = resolveDialogContext(context) ?? appRootNavigatorKey.currentContext;
    if (ctx == null || !ctx.mounted) {
      return null;
    }

    final displayTitle = title.trim().isEmpty ? 'แจ้งเตือน' : title.trim();
    final displayBody = message.trim().isEmpty ? displayTitle : message.trim();
    final seconds = durationSeconds ??
        (isError ? errorBannerSeconds : infoBannerSeconds);
    final background = isError ? AppTheme.errorDark : AppTheme.primary700;

    late final Flushbar bar;
    bar = Flushbar(
      backgroundColor: background,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      margin: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.topBarPaddingT,
        AppTheme.screenPaddingH,
        0,
      ),
      flushbarPosition: FlushbarPosition.TOP,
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
      duration: Duration(seconds: seconds),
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

  /// แจ้งเตือน: แถบด้านบนเสมอ; dialog เมื่อ [showModal] เป็น true (เช่น เซสชันหมดอายุ)
  static Future<void> showAlert(
    dynamic context,
    String title,
    String content, {
    bool isError = true,
    int? bannerSeconds,
    bool showModal = true,
  }) async {
    final displayTitle = title.trim().isEmpty ? 'แจ้งเตือน' : title.trim();
    final displayBody = content.trim().isEmpty ? displayTitle : content.trim();

    if (isError) {
      HapticFeedback.mediumImpact();
    }

    showBanner(
      context,
      displayTitle,
      displayBody,
      isError: isError,
      durationSeconds: bannerSeconds,
    );

    if (!showModal) {
      return;
    }

    for (var attempt = 0; attempt < 10; attempt++) {
      final ctx = resolveDialogContext(context);
      if (ctx != null) {
        await Services().alertOK(ctx, displayTitle, displayBody);
        return;
      }
      await Future<void>.delayed(Duration(milliseconds: 50 * (attempt + 1)));
    }

    final root = appRootNavigatorKey.currentContext;
    if (root != null && root.mounted) {
      await Services().alertOK(root, displayTitle, displayBody);
      return;
    }

    final messenger = root != null ? ScaffoldMessenger.maybeOf(root) : null;
    if (messenger != null) {
      messenger.showSnackBar(
        SnackBar(
          content: Text('$displayTitle\n$displayBody'),
          duration: const Duration(seconds: snackFallbackSeconds),
          behavior: SnackBarBehavior.floating,
          backgroundColor: isError ? AppTheme.errorDark : AppTheme.primary700,
        ),
      );
    }
  }
}
