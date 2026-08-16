import 'package:flutter/foundation.dart';

/// One QR processed during a continuous tank-scan session.
@immutable
class ContinuousTankScanItem {
  const ContinuousTankScanItem({
    required this.qr,
    required this.success,
    this.message = '',
    this.payload,
    this.kind,
  });

  final String qr;
  final bool success;
  final String message;

  /// Caller-specific payload (e.g. [TankChangeModel]).
  final Object? payload;

  /// Optional prepare-scan category: emp / car / equip / tank.
  final String? kind;

  factory ContinuousTankScanItem.ok(
    String qr, {
    String message = '',
    Object? payload,
    String? kind,
  }) {
    return ContinuousTankScanItem(
      qr: qr,
      success: true,
      message: message,
      payload: payload,
      kind: kind,
    );
  }

  factory ContinuousTankScanItem.fail(
    String qr,
    String message, {
    String? kind,
  }) {
    return ContinuousTankScanItem(
      qr: qr,
      success: false,
      message: message,
      kind: kind,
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
