import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// Alert dialogs for QR scan / save flows.
class ScanQrBinDialogs {
  static void showDuplicateQr(BuildContext context) {
    showAlert(
      context,
      'คิวอาร์โค้ดซ้ำ!!!',
      'คิวอาร์โค้ดเบอร์นี้ถูกสแกนไปแล้ว\nโปรดตรวจสอบโค้ดหรือลบรายการเก่า\nแล้วสแกนโค้ดใหม่อีกครั้ง!!!',
    );
  }

  static Future<bool> confirmSave(
    BuildContext context,
    String title,
    String content,
  ) async {
    var result = false;
    await showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(title),
        content: Text(
          content,
          textAlign: TextAlign.center,
          style: AppTheme.prompt(color: AppTheme.gray600),
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () {
              result = false;
              Navigator.of(dialogContext).pop();
            },
            child: Text('ยกเลิก', style: AppTheme.prompt(color: AppTheme.error)),
          ),
          TextButton(
            onPressed: () {
              result = true;
              Navigator.of(dialogContext).pop();
            },
            child: const Text('ตกลง'),
          ),
        ],
      ),
    );
    return result;
  }

  static void showAlert(BuildContext context, String title, String content) {
    showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(title),
        content: Text(
          content,
          textAlign: TextAlign.center,
          style: AppTheme.prompt(
            color: AppTheme.error,
            fontWeight: FontWeight.w600,
          ),
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text('ตกลง'),
          ),
        ],
      ),
    );
  }
}
