import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/utils/services.dart';

/// Dialog context after scanner/GPS — page [context] may be unmounted briefly.
BuildContext? resolveCheckInPrepareDialogContext(dynamic context) {
  if (context is BuildContext && context.mounted) {
    return context;
  }
  final root = appRootNavigatorKey.currentContext;
  if (root != null && root.mounted) {
    return root;
  }
  return null;
}

/// Legacy-style visible alert: red Flushbar + modal OK (must tap to dismiss).
Future<void> showCheckInPrepareAlert(
  dynamic context,
  String title,
  String content, {
  bool isError = true,
  int flushDurationSeconds = 10,
}) async {
  final displayTitle = title.trim().isEmpty ? 'แจ้งเตือน' : title.trim();
  final displayBody = content.trim().isEmpty ? displayTitle : content.trim();

  HapticFeedback.mediumImpact();

  final rootCtx =
      resolveCheckInPrepareDialogContext(context) ??
      appRootNavigatorKey.currentContext;
  if (rootCtx != null && rootCtx.mounted) {
    Services().flushBarAlert(
      rootCtx,
      displayTitle,
      displayBody,
      flushDurationSeconds,
      isError,
    );
  }

  for (var attempt = 0; attempt < 10; attempt++) {
    final ctx = resolveCheckInPrepareDialogContext(context);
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
        duration: const Duration(seconds: 8),
        behavior: SnackBarBehavior.floating,
        backgroundColor: Colors.red.shade800,
      ),
    );
  }
}

/// Re-resolve dialog context after long async work (GPS, HTTP, QR page).
BuildContext? refreshCheckInPrepareDialogContext(dynamic context) {
  return resolveCheckInPrepareDialogContext(context);
}
