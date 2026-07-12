import 'dart:async';

import 'package:another_flushbar/flushbar.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/widgets/app_alert_sheet.dart';

/// Alerts, confirms, and flush bars (extracted from [Services]).
class ServicesDialogs {
  static Future<bool> alertYesNo(
    BuildContext context,
    String title,
    String content,
  ) async {
    return showAppConfirmSheet(
      context,
      title: title,
      message: content,
      tone: AppAlertSheetTone.warning,
      cancelLabel: 'No',
      confirmLabel: 'Yes',
    );
  }

  static Future<bool> showDialogConfirm(
    BuildContext context,
    String title,
    String content,
  ) {
    return showAppConfirmSheet(
      context,
      title: title,
      message: content,
      tone: AppAlertSheetTone.warning,
    );
  }

  static Future<String> showDialogEnterData(
    BuildContext context,
    String title,
    String content,
  ) async {
    final editingEnterData = TextEditingController();
    await showDialog<void>(
      barrierDismissible: false,
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(title),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              content,
              textAlign: TextAlign.center,
              style: AppTheme.prompt(color: AppTheme.gray600),
            ),
            TextField(
              controller: editingEnterData,
              decoration: const InputDecoration(labelText: ''),
              keyboardType: TextInputType.number,
            ),
          ],
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () {
              editingEnterData.text = '';
              Navigator.of(dialogContext).pop();
            },
            child: Text('ยกเลิก', style: AppTheme.prompt(color: AppTheme.error)),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text('ยืนยัน'),
          ),
        ],
      ),
    );
    return editingEnterData.text;
  }

  static Future<bool> alertOK(
    BuildContext context,
    String title,
    String content,
  ) async {
    ProgressDialog.dismissAll();
    return showAppAlertSheet(
      context,
      title: title,
      message: content,
      tone: appAlertToneFromText(title, content),
    );
  }

  /// ผลลัพธ์ผู้ใช้ → sheet มาตรฐาน (เดิมเป็น Flushbar)
  /// ข้อความ「กำลัง…」ใช้ progress banner แทน — กันโชว์แดง「ไม่สำเร็จ」ผิด
  /// คืน null เสมอเพื่อให้ caller เดิมที่เก็บ return แล้วยัง compile ได้
  static Flushbar? flushBarAlert(
    BuildContext context,
    String title,
    String message,
    int duration,
    bool colorRED,
  ) {
    final blob = '$title $message';
    final looksBusy = blob.contains('กำลัง') || blob.contains('…') || blob.contains('...');
    if (looksBusy && !blob.contains('ไม่สำเร็จ') && !blob.contains('ผิดพลาด')) {
      return AppUserAlert.showProgressBanner(
        context,
        title,
        message,
        durationSeconds: duration.clamp(1, 60),
      );
    }

    // Fire-and-forget sheet; duration unused (sheet waits for ตกลง).
    unawaited(
      AppUserAlert.showAlert(
        context,
        title,
        message,
        isError: colorRED,
        bannerSeconds: duration,
      ),
    );
    return null;
  }

  /// สถานะกำลังทำงาน (เช่น GPS) — Flushbar ที่ dismiss ได้
  static Flushbar? flushBarProgress(
    BuildContext context,
    String title,
    String message,
    int duration,
  ) =>
      AppUserAlert.showProgressBanner(
        context,
        title,
        message,
        durationSeconds: duration,
      );
}
