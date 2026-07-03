import 'dart:convert';

import 'package:flutterapp/api/mobile_api_body_codec.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/cache/mobile_outbox_store.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/token_secure_store.dart';

/// Flushes pending outbox rows when the app is online (FIFO).
class MobileOutboxSyncService {
  MobileOutboxSyncService._();
  static final MobileOutboxSyncService instance = MobileOutboxSyncService._();

  bool _flushing = false;

  Future<int> flushPending() async {
    if (_flushing) return 0;
    _flushing = true;
    var sent = 0;
    try {
      await MobileOutboxStore.instance.requeueFailed();
      final rows = await MobileOutboxStore.instance.pendingRows(limit: 30);
      final token = await TokenSecureStore.instance.readBearerPlain();
      for (final row in rows) {
        final headers = MobileApiBodyCodec.buildHeaders(
          bearerToken: token.isNotEmpty ? token : null,
          postJson: true,
          idempotencyKey: row.idempotencyKey,
        );
        try {
          final res = await AppApiClient.instance.post(
            row.apiPath,
            headers: headers,
            body: MobileApiBodyCodec.encodePostBody(row.body),
            timeout: const Duration(seconds: 45),
          );
          if (res.statusCode != 200) {
            await MobileOutboxStore.instance.markFailed(
              row.id,
              'HTTP ${res.statusCode}',
            );
            continue;
          }
          final decoded = json.decode(res.body);
          if (decoded is Map &&
              decoded['fnsuccess']?.toString() == 'true') {
            await MobileOutboxStore.instance.markDone(row.id);
            sent++;
          } else {
            await MobileOutboxStore.instance.markFailed(
              row.id,
              decoded is Map
                  ? decoded['message']?.toString() ?? 'failed'
                  : 'failed',
            );
          }
        } catch (e) {
          appDebugLog('OutboxSync ${row.apiPath}: $e');
          await MobileOutboxStore.instance.markFailed(row.id, e.toString());
          break;
        }
      }
    } finally {
      _flushing = false;
    }
    return sent;
  }

  Future<int> pendingCount() => MobileOutboxStore.instance.pendingCount();
}
