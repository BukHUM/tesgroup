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
  BuildContext? ctx = resolveCheckInPrepareDialogContext(context);
  if (ctx == null) {
    await Future<void>.delayed(const Duration(milliseconds: 80));
    ctx = resolveCheckInPrepareDialogContext(context);
  }
  if (ctx == null) {
    return;
  }
  await Services().alertOK(ctx, title, content);
}
