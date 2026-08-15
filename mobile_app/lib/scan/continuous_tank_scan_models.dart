import 'package:flutter/foundation.dart';

/// One QR processed during a continuous tank-scan session.
@immutable
class ContinuousTankScanItem {
  const ContinuousTankScanItem({
    required this.qr,
    required this.success,
    this.message = '',
    this.payload,
  });

  final String qr;
  final bool success;
  final String message;

  /// Caller-specific payload (e.g. [TankChangeModel]).
  final Object? payload;

  factory ContinuousTankScanItem.ok(
    String qr, {
    String message = '',
    Object? payload,
  }) {
    return ContinuousTankScanItem(
      qr: qr,
      success: true,
      message: message,
      payload: payload,
    );
  }

  factory ContinuousTankScanItem.fail(String qr, String message) {
    return ContinuousTankScanItem(
      qr: qr,
      success: false,
      message: message,
    );
  }
}

/// Session result returned when the continuous scan page closes.
@immutable
class ContinuousTankScanSessionResult {
  const ContinuousTankScanSessionResult({
    required this.items,
  });

  final List<ContinuousTankScanItem> items;

  int get successCount => items.where((e) => e.success).length;

  int get failCount => items.where((e) => !e.success).length;

  List<ContinuousTankScanItem> get successes =>
      items.where((e) => e.success).toList(growable: false);

  List<ContinuousTankScanItem> get failures =>
      items.where((e) => !e.success).toList(growable: false);
}

/// Processes one QR; must not show blocking success dialogs.
typedef ContinuousTankScanProcessor = Future<ContinuousTankScanItem> Function(
  String qr,
);
