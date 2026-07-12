import 'package:flutter/material.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/offline/offline_flush_result.dart';
import 'package:flutterapp/utils/app_user_alert.dart';

/// User feedback for offline draft save / sync (UAT cases 1.3, 2.4).
class OfflineSyncFeedback {
  OfflineSyncFeedback._();

  static void showDraftSaved(BuildContext context) {
    if (!context.mounted) return;
    AppUserAlert.toast(
      context,
      'บันทึกในเครื่อง — รอส่งเมื่อมีเน็ต',
      title: 'ออฟไลน์',
      tone: AppUserAlertTone.warning,
    );
  }

  static void showSyncSuccess(
    BuildContext? context, {
    required int syncedDraftCount,
  }) {
    if (syncedDraftCount <= 0) return;

    final ctx = (context != null && context.mounted)
        ? context
        : appRootNavigatorKey.currentContext;
    if (ctx == null || !ctx.mounted) return;

    final label = syncedDraftCount == 1
        ? 'ส่งสำเร็จ 1 รายการ'
        : 'ส่งสำเร็จ $syncedDraftCount รายการ';

    AppUserAlert.toast(
      ctx,
      label,
      title: 'ซิงก์สำเร็จ',
      tone: AppUserAlertTone.success,
    );
  }

  static void showSyncSuccessFromResult(
    BuildContext? context,
    OfflineFlushResult result,
  ) {
    showSyncSuccess(context, syncedDraftCount: result.draftsSynced);
  }
}
