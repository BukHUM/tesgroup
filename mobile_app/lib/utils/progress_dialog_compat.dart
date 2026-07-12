import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/app_root_navigator.dart';

/// Drop-in style replacement for deprecated `progress_dialog`.
///
/// Uses an [OverlayEntry] (not [showDialog]) so a fast API error cannot leave
/// a modal route stuck when hide races with show.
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
  static OverlayEntry? _entry;

  Future<void> show() async {
    final isFirst = _openCount == 0;
    _openCount++;
    if (!isFirst) {
      return;
    }

    final overlay = appRootNavigatorKey.currentState?.overlay;
    OverlayState? overlayState = overlay;
    if (overlayState == null && context.mounted) {
      try {
        overlayState = Overlay.of(context, rootOverlay: true);
      } catch (_) {
        overlayState = null;
      }
    }
    if (overlayState == null) {
      return;
    }

    _entry = OverlayEntry(
      builder: (ctx) {
        return Stack(
          children: [
            Positioned.fill(
              child: ModalBarrier(
                dismissible: isDismissible,
                color: Colors.black54,
                onDismiss: isDismissible ? dismissAll : null,
              ),
            ),
            Center(
              child: Card(
                elevation: 8,
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: CircularProgressIndicator(
                    color: Theme.of(ctx).colorScheme.primary,
                  ),
                ),
              ),
            ),
          ],
        );
      },
    );
    overlayState.insert(_entry!);
    // Do not await endOfFrame — in tests it can hang if no further pump is scheduled.
  }

  /// Fire-and-forget for legacy call sites.
  void hide() {
    unawaited(hideAsync());
  }

  Future<void> hideAsync() async {
    if (_openCount <= 0) {
      return;
    }
    _openCount--;
    if (_openCount > 0) {
      return;
    }
    _removeEntry();
  }

  static void _removeEntry() {
    _entry?.remove();
    _entry = null;
  }

  /// Clears loading overlay when leaving a screen mid-request.
  static void dismissAll() {
    unawaited(dismissAllAsync());
  }

  static Future<void> dismissAllAsync() async {
    _openCount = 0;
    _removeEntry();
  }
}
