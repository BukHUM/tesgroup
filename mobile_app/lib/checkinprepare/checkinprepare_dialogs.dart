import 'package:flutter/material.dart';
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

Future<void> showCheckInPrepareAlert(
  dynamic context,
  String title,
  String content,
) async {
  for (var attempt = 0; attempt < 8; attempt++) {
    final ctx = resolveCheckInPrepareDialogContext(context);
    if (ctx != null) {
      await Services().alertOK(ctx, title, content);
      return;
    }
    await Future<void>.delayed(Duration(milliseconds: 40 * (attempt + 1)));
  }

  final root = appRootNavigatorKey.currentContext;
  if (root != null && root.mounted) {
    final messenger = ScaffoldMessenger.maybeOf(root);
    if (messenger != null) {
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            title.trim().isEmpty ? content : '$title\n$content',
          ),
          duration: const Duration(seconds: 5),
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }
}
