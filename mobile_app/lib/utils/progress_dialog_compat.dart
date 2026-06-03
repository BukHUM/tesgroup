import 'package:flutter/material.dart';
import 'package:flutter/scheduler.dart';
import 'package:flutterapp/app_root_navigator.dart';

/// Drop-in style replacement for deprecated `progress_dialog` (non-blocking [show]).
enum ProgressDialogType { plain }

class ProgressDialog {
  ProgressDialog(
    this.context, {
    this.type = ProgressDialogType.plain,
    this.isDismissible = true,
    this.showLogs = true,
  });

  final BuildContext context;
  final ProgressDialogType type;
  final bool isDismissible;
  final bool showLogs;

  static int _openCount = 0;

  Future<void> show() async {
    if (_openCount == 0) {
      final nav = appRootNavigatorKey.currentState;
      final dialogContext = nav?.context ?? context;
      if (dialogContext.mounted) {
        showDialog<void>(
          context: dialogContext,
          barrierDismissible: isDismissible,
          useRootNavigator: true,
          builder: (ctx) => PopScope(
            canPop: isDismissible,
            child: Center(
              child: Card(
                elevation: 8,
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: CircularProgressIndicator(
                    color: Theme.of(dialogContext).colorScheme.primary,
                  ),
                ),
              ),
            ),
          ),
        );
      }
    }
    _openCount++;
    await SchedulerBinding.instance.endOfFrame;
  }

  void hide() {
    if (_openCount <= 0) {
      return;
    }
    _openCount--;
    if (_openCount > 0) {
      return;
    }
    SchedulerBinding.instance.addPostFrameCallback((_) {
      final nav = appRootNavigatorKey.currentState;
      if (nav != null && nav.canPop()) {
        nav.pop();
        return;
      }
      if (!context.mounted) {
        return;
      }
      final fallback = Navigator.of(context, rootNavigator: true);
      if (fallback.canPop()) {
        fallback.pop();
      }
    });
  }

  /// Clears loading overlay when leaving a screen mid-request.
  static void dismissAll() {
    _openCount = 0;
    SchedulerBinding.instance.addPostFrameCallback((_) {
      final nav = appRootNavigatorKey.currentState;
      if (nav != null && nav.canPop()) {
        nav.pop();
      }
    });
  }
}
