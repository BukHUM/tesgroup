import 'package:flutter/material.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/offline/offline_flush_result.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

/// User feedback for offline draft save / sync (UAT cases 1.3, 2.4).
class OfflineSyncFeedback {
  OfflineSyncFeedback._();

  static void showDraftSaved(BuildContext context) {
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          'บันทึกในเครื่อง — รอส่งเมื่อมีเน็ต',
          style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
        ),
        behavior: SnackBarBehavior.floating,
        backgroundColor: AppTheme.warningDark,
        duration: const Duration(seconds: 3),
      ),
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

    ScaffoldMessenger.of(ctx).showSnackBar(
      SnackBar(
        content: Text(
          label,
          style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
        ),
        behavior: SnackBarBehavior.floating,
        backgroundColor: AppTheme.primary700,
        duration: const Duration(seconds: 3),
      ),
    );
  }

  static void showSyncSuccessFromResult(
    BuildContext? context,
    OfflineFlushResult result,
  ) {
    showSyncSuccess(context, syncedDraftCount: result.draftsSynced);
  }
}
