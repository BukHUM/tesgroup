import 'package:flutter/material.dart';
import 'package:flutterapp/utils/app_user_alert.dart';

/// Context helpers สำหรับ flow เช็คอินเตรียมงาน — ใช้ [AppUserAlert] มาตรฐานเดียวกันทั้งแอป
BuildContext? resolveCheckInPrepareDialogContext(dynamic context) =>
    AppUserAlert.resolveDialogContext(context);

/// แจ้งเตือนมาตรฐาน — bottom sheet (ชื่อ → แถบสถานะ → ข้อความ → ตกลง)
Future<void> showCheckInPrepareAlert(
  dynamic context,
  String title,
  String content, {
  bool isError = true,
  AppUserAlertTone? tone,
  int flushDurationSeconds = AppUserAlert.errorBannerSeconds,
  bool showModal = true,
}) =>
    AppUserAlert.showAlert(
      context,
      title,
      content,
      isError: isError,
      tone: tone,
      bannerSeconds: flushDurationSeconds,
      showModal: showModal,
    );

BuildContext? refreshCheckInPrepareDialogContext(dynamic context) =>
    AppUserAlert.refreshDialogContext(context);
