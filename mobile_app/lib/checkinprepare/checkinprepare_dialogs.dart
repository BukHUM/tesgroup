import 'package:flutter/material.dart';
import 'package:flutterapp/utils/app_user_alert.dart';

/// Context helpers สำหรับ flow เช็คอินเตรียมงาน — ใช้ [AppUserAlert] มาตรฐานเดียวกันทั้งแอป
BuildContext? resolveCheckInPrepareDialogContext(dynamic context) =>
    AppUserAlert.resolveDialogContext(context);

/// แจ้งเตือนมาตรฐาน (แถบแดงด้านบน + dialog)
Future<void> showCheckInPrepareAlert(
  dynamic context,
  String title,
  String content, {
  bool isError = true,
  int flushDurationSeconds = AppUserAlert.errorBannerSeconds,
}) =>
    AppUserAlert.showAlert(
      context,
      title,
      content,
      isError: isError,
      bannerSeconds: flushDurationSeconds,
    );

BuildContext? refreshCheckInPrepareDialogContext(dynamic context) =>
    AppUserAlert.refreshDialogContext(context);
