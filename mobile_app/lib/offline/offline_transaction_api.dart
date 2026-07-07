import 'dart:convert';

import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/api/mobile_api_body_codec.dart';
import 'package:flutterapp/cache/mobile_outbox_store.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/token_secure_store.dart';

/// HTTP client for offline transaction ingest endpoints (§2.2).
class OfflineTransactionApi {
  OfflineTransactionApi._();

  static const String _createPath = 'api/mobile/offline-transactions';

  static String _weightsPath(String clientTxnId) =>
      'api/mobile/offline-transactions/$clientTxnId/weights';

  static Future<Map<String, dynamic>?> create({
    required Map<String, dynamic> body,
    required String idempotencyKey,
    bool queueOnFailure = true,
  }) {
    return _post(_createPath, body, idempotencyKey, queueOnFailure);
  }

  static Future<Map<String, dynamic>?> saveWeights({
    required String clientTxnId,
    required Map<String, dynamic> body,
    required String idempotencyKey,
    bool queueOnFailure = true,
  }) {
    return _post(_weightsPath(clientTxnId), body, idempotencyKey, queueOnFailure);
  }

  static Future<Map<String, dynamic>?> _post(
    String path,
    Map<String, dynamic> body,
    String idempotencyKey,
    bool queueOnFailure,
  ) async {
    final token = await TokenSecureStore.instance.readBearerPlain();
    final headers = MobileApiBodyCodec.buildHeaders(
      bearerToken: token.isNotEmpty ? token : null,
      postJson: true,
      idempotencyKey: idempotencyKey,
    );

    try {
      final res = await AppApiClient.instance.post(
        path,
        headers: headers,
        body: MobileApiBodyCodec.encodePostBody(body),
        timeout: const Duration(seconds: 45),
      );
      if (res.statusCode != 200) {
        appDebugLog('OfflineTransactionApi $path → ${res.statusCode}');
        if (queueOnFailure) {
          return _enqueue(path, body, idempotencyKey);
        }
        return null;
      }
      final decoded = json.decode(res.body);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
      return null;
    } catch (e) {
      appDebugLog('OfflineTransactionApi $path error: $e');
      if (queueOnFailure) {
        return _enqueue(path, body, idempotencyKey);
      }
      return null;
    }
  }

  static Future<Map<String, dynamic>> _enqueue(
    String path,
    Map<String, dynamic> body,
    String idempotencyKey,
  ) async {
    await MobileOutboxStore.instance.enqueue(
      apiPath: path,
      body: body,
      idempotencyKey: idempotencyKey,
    );
    return {
      'fnsuccess': 'true',
      'queued': true,
      'message': 'บันทึกชั่วคราวในเครื่อง — จะส่งเมื่อมีอินเทอร์เน็ต',
    };
  }
}
