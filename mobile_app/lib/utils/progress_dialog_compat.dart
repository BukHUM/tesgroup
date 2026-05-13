import 'package:flutter/material.dart';
import 'package:flutter/scheduler.dart';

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

  Future<void> show() async {
    showDialog<void>(
      context: context,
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
                color: Theme.of(context).colorScheme.primary,
              ),
            ),
          ),
        ),
      ),
    );
    await SchedulerBinding.instance.endOfFrame;
  }

  void hide() {
    final ctx = context;
    SchedulerBinding.instance.addPostFrameCallback((_) {
      if (!ctx.mounted) return;
      final nav = Navigator.of(ctx, rootNavigator: true);
      if (nav.canPop()) {
        nav.pop();
      }
    });
  }
}
