import 'package:flutter/foundation.dart';

/// Notifies widgets (e.g. pending banner) to refresh counts after draft/outbox changes.
class OfflinePendingNotifier {
  OfflinePendingNotifier._();

  static final OfflinePendingNotifier instance = OfflinePendingNotifier._();

  final ValueNotifier<int> revision = ValueNotifier<int>(0);

  void bump() {
    revision.value++;
  }
}
