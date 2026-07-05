import 'package:another_flushbar/flushbar.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';

/// Alerts, confirms, and flush bars (extracted from [Services]).
class ServicesDialogs {
  static Future<bool> alertYesNo(
    BuildContext context,
    String title,
    String content,
  ) async {
    return (await showDialog<bool>(
          barrierDismissible: false,
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: Text(title),
            content: Text(
              content,
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
            ),
            actions: <Widget>[
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(false),
                child: Text('No', style: AppTheme.prompt(color: AppTheme.error)),
              ),
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(true),
                child: const Text('Yes'),
              ),
            ],
          ),
        )) ??
        false;
  }

  static Future<bool> showDialogConfirm(
    BuildContext context,
    String title,
    String content,
  ) async {
    var result = false;
    await showDialog<void>(
      barrierDismissible: false,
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
            child: const Text('ยืนยัน'),
          ),
        ],
      ),
    );
    return result;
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
    return (await showDialog<bool>(
          barrierDismissible: false,
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: Text(title),
            content: Text(
              content,
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
              textAlign: TextAlign.center,
            ),
            actions: <Widget>[
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(true),
                child: const Text('OK'),
              ),
            ],
          ),
        )) ??
        false;
  }

  static Flushbar? flushBarAlert(
    BuildContext context,
    String title,
    String message,
    int duration,
    bool colorRED,
  ) =>
      AppUserAlert.showBanner(
        context,
        title,
        message,
        isError: colorRED,
        durationSeconds: duration,
      );
}
