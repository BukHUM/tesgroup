import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// Tone for shared alert / confirm bottom sheets (matches equipment scan UI).
enum AppAlertSheetTone {
  error,
  warning,
  info,
  success,
}

/// Bottom sheet แจ้งเตือนมาตรฐานทั้งแอป
/// (ชื่อเรื่อง → แถบสถานะ → ข้อความ → ปุ่มเต็มความกว้าง)
Future<bool> showAppAlertSheet(
  BuildContext context, {
  required String title,
  required String message,
  String? statusLabel,
  AppAlertSheetTone tone = AppAlertSheetTone.error,
  String okLabel = 'ตกลง',
}) async {
  if (!context.mounted) {
    return false;
  }

  final colors = _AppAlertSheetColors.of(tone);
  final pill = (statusLabel?.trim().isNotEmpty ?? false)
      ? statusLabel!.trim()
      : colors.defaultStatusLabel;

  final result = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    isDismissible: false,
    enableDrag: false,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) {
      return Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          16,
          20,
          16 + MediaQuery.paddingOf(ctx).bottom,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              title.trim().isEmpty ? 'แจ้งเตือน' : title.trim(),
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray900,
              ),
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: colors.pillBackground,
                borderRadius: BorderRadius.circular(999),
              ),
              child: Text(
                pill,
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                  color: colors.pillForeground,
                ),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              message.trim().isEmpty ? title.trim() : message.trim(),
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 14,
                color: AppTheme.gray800,
                height: 1.45,
              ),
            ),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              style: FilledButton.styleFrom(
                backgroundColor: colors.buttonBackground,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: Text(okLabel),
            ),
          ],
        ),
      );
    },
  );

  return result ?? false;
}

/// Bottom sheet ยืนยัน — ยกเลิก / ยืนยัน
Future<bool> showAppConfirmSheet(
  BuildContext context, {
  required String title,
  required String message,
  String? statusLabel,
  AppAlertSheetTone tone = AppAlertSheetTone.warning,
  String cancelLabel = 'ยกเลิก',
  String confirmLabel = 'ยืนยัน',
}) async {
  if (!context.mounted) {
    return false;
  }

  final colors = _AppAlertSheetColors.of(tone);
  final pill = (statusLabel?.trim().isNotEmpty ?? false)
      ? statusLabel!.trim()
      : 'โปรดยืนยัน';

  final result = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    isDismissible: false,
    enableDrag: false,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) {
      return Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          16,
          20,
          16 + MediaQuery.paddingOf(ctx).bottom,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              title.trim().isEmpty ? 'ยืนยัน' : title.trim(),
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray900,
              ),
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: colors.pillBackground,
                borderRadius: BorderRadius.circular(999),
              ),
              child: Text(
                pill,
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                  color: colors.pillForeground,
                ),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              message.trim().isEmpty ? title.trim() : message.trim(),
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 14,
                color: AppTheme.gray800,
                height: 1.45,
              ),
            ),
            const SizedBox(height: 20),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => Navigator.of(ctx).pop(false),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(cancelLabel),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: FilledButton(
                    onPressed: () => Navigator.of(ctx).pop(true),
                    style: FilledButton.styleFrom(
                      backgroundColor: colors.buttonBackground,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    child: Text(confirmLabel),
                  ),
                ),
              ],
            ),
          ],
        ),
      );
    },
  );

  return result ?? false;
}

/// Heuristic tone จากชื่อ/ข้อความ (ใช้กับ [ServicesDialogs.alertOK] เดิม)
AppAlertSheetTone appAlertToneFromText(String title, String message) {
  final blob = '$title $message'.toLowerCase();
  // Check failure phrases before success — "ไม่สำเร็จ" contains "สำเร็จ".
  if (blob.contains('ผิดพลาด') ||
      blob.contains('ไม่สำเร็จ') ||
      blob.contains('ไม่พบ') ||
      blob.contains('ไม่สามารถ') ||
      blob.contains('error')) {
    return AppAlertSheetTone.error;
  }
  if (blob.contains('คำเตือน') ||
      blob.contains('warning') ||
      blob.contains('นอกพื้นที่')) {
    return AppAlertSheetTone.warning;
  }
  if (blob.contains('สำเร็จ') ||
      blob.contains('เรียบร้อย') ||
      blob.contains('คัดลอกแล้ว')) {
    return AppAlertSheetTone.success;
  }
  return AppAlertSheetTone.info;
}

class _AppAlertSheetColors {
  const _AppAlertSheetColors({
    required this.pillBackground,
    required this.pillForeground,
    required this.buttonBackground,
    required this.defaultStatusLabel,
  });

  final Color pillBackground;
  final Color pillForeground;
  final Color buttonBackground;
  final String defaultStatusLabel;

  factory _AppAlertSheetColors.of(AppAlertSheetTone tone) {
    return switch (tone) {
      AppAlertSheetTone.error => const _AppAlertSheetColors(
          pillBackground: AppTheme.errorContainer,
          pillForeground: AppTheme.errorDark,
          buttonBackground: AppTheme.errorDark,
          defaultStatusLabel: 'ไม่สำเร็จ',
        ),
      AppAlertSheetTone.warning => const _AppAlertSheetColors(
          pillBackground: AppTheme.warningContainer,
          pillForeground: AppTheme.warningDark,
          buttonBackground: AppTheme.warningDark,
          defaultStatusLabel: 'คำเตือน',
        ),
      AppAlertSheetTone.success => const _AppAlertSheetColors(
          pillBackground: AppTheme.successContainer,
          pillForeground: AppTheme.successDark,
          buttonBackground: AppTheme.successDark,
          defaultStatusLabel: 'สำเร็จ',
        ),
      AppAlertSheetTone.info => const _AppAlertSheetColors(
          pillBackground: AppTheme.primary100,
          pillForeground: AppTheme.primary800,
          buttonBackground: AppTheme.primary700,
          defaultStatusLabel: 'แจ้งเตือน',
        ),
    };
  }
}
