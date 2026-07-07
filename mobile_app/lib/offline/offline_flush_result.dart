/// Result of flushing offline emergency outbox to the server.
class OfflineFlushResult {
  const OfflineFlushResult({
    required this.outboxRequestsSent,
    required this.draftsSynced,
  });

  final int outboxRequestsSent;
  final int draftsSynced;
}
