import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/api/mobile_api_body_codec.dart';
import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/api/mobile_api_retry.dart';
import 'package:flutterapp/login/maintenance_session_guard.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:http/http.dart' as http;

typedef AppVersionBlockedHandler = Future<void> Function(
  BuildContext context,
  String serverVersion,
);

/// GET/POST with optional loading dialog, bearer token, app version gate, JSON POST.
class AppMobileHttp {
  AppMobileHttp({
    required this.clientAppVersion,
    required this.readBearerToken,
    required this.onAppVersionBlocked,
  });

  final String clientAppVersion;
  final Future<String> Function() readBearerToken;
  final AppVersionBlockedHandler onAppVersionBlocked;

  Future<void> resolveHost() async {
    // Kept for API compatibility; base URL comes from ApiConfig per request.
  }

  Future<Map<String, dynamic>> get({
    required String apiUrl,
    required BuildContext? context,
    required bool showLoading,
    Duration? timeout,
    bool retry = true,
  }) async {
    return _request(
      method: 'GET',
      apiUrl: apiUrl,
      context: context,
      showLoading: showLoading,
      body: null,
      timeout: timeout,
      retry: retry,
    );
  }

  Future<Map<String, dynamic>> post({
    required String apiUrl,
    required BuildContext? context,
    required bool showLoading,
    required Object? body,
    String? idempotencyKey,
    bool retry = false,
  }) async {
    return _request(
      method: 'POST',
      apiUrl: apiUrl,
      context: context,
      showLoading: showLoading,
      body: body,
      idempotencyKey: idempotencyKey,
      retry: retry || (idempotencyKey != null && idempotencyKey.isNotEmpty),
    );
  }

  Future<MobileApiEnvelope> getEnvelope({
    required String apiUrl,
    required BuildContext? context,
    required bool showLoading,
    Duration? timeout,
    bool retry = true,
  }) async {
    final transport = await get(
      apiUrl: apiUrl,
      context: context,
      showLoading: showLoading,
      timeout: timeout,
      retry: retry,
    );
    return MobileApiEnvelope.fromTransportResult(transport);
  }

  Future<MobileApiEnvelope> postEnvelope({
    required String apiUrl,
    required BuildContext? context,
    required bool showLoading,
    required Object? body,
    String? idempotencyKey,
    bool retry = false,
  }) async {
    final transport = await post(
      apiUrl: apiUrl,
      context: context,
      showLoading: showLoading,
      body: body,
      idempotencyKey: idempotencyKey,
      retry: retry || (idempotencyKey != null && idempotencyKey.isNotEmpty),
    );
    return MobileApiEnvelope.fromTransportResult(transport);
  }

  Future<Map<String, dynamic>> _request({
    required String method,
    required String apiUrl,
    required BuildContext? context,
    required bool showLoading,
    required Object? body,
    Duration? timeout,
    String? idempotencyKey,
    bool retry = false,
  }) async {
    var msg = <String, dynamic>{'statusCode': -1, 'body': ''};
    ProgressDialog? pr;
    final canShowDialog = showLoading && _isMountedContext(context);
    if (canShowDialog) {
      pr = ProgressDialog(
        context!,
        type: ProgressDialogType.plain,
        isDismissible: true,
        showLogs: true,
      );
      try {
        await pr.show();
      } catch (_) {}
    }

    try {
      String token = '';
      try {
        token = await readBearerToken();
      } catch (_) {
        token = '';
      }
      final headers = MobileApiBodyCodec.buildHeaders(
        bearerToken: token,
        postJson: method == 'POST',
        idempotencyKey: idempotencyKey,
      );

      try {
        Future<http.Response> send() => _sendOnce(
              method: method,
              apiUrl: apiUrl,
              headers: headers,
              body: body,
              timeout: timeout,
            );

        http.Response res;
        if (retry) {
          res = await MobileApiRetry.run(send, enabled: true);
        } else {
          res = await send();
        }

        if (retry && !_responseIsMaintenanceShutdown(res)) {
          var attempt = 1;
          while (attempt < MobileApiRetry.defaultMaxAttempts &&
              MobileApiRetry.retryableHttpStatuses.contains(res.statusCode)) {
            await Future<void>.delayed(
              Duration(milliseconds: attempt == 1 ? 400 : 1200),
            );
            attempt++;
            res = await _sendOnce(
              method: method,
              apiUrl: apiUrl,
              headers: headers,
              body: body,
              timeout: timeout,
            );
          }
        }

        if (res.statusCode == 200) {
          final parsed = _tryDecodeMap(res.body);
          final skipVer = _skipAppVersionForUrl(apiUrl);
          if (skipVer || _isClientAppVersionOk(parsed?['appver'])) {
            msg = {'statusCode': res.statusCode, 'body': res.body};
          } else {
            if (canShowDialog) {
              await pr?.hideAsync();
            }
            if (_isMountedContext(context)) {
              await onAppVersionBlocked(
                context!,
                parsed?['appver']?.toString() ?? '',
              );
            }
            msg = {
              'statusCode': 'AppVersion',
              'body': 'error!!! Status: App Version error!!!',
            };
          }
        } else {
          msg = {'statusCode': res.statusCode, 'body': res.body};
        }
      } on TimeoutException {
        msg = {'statusCode': 408, 'body': 'error!!! Request timeout'};
      } on HandshakeException catch (e) {
        msg = {
          'statusCode': -1,
          'body': 'error!!! TLS_HANDSHAKE: ${e.message}',
        };
      } on TlsException catch (e) {
        msg = {
          'statusCode': -1,
          'body': 'error!!! TLS_HANDSHAKE: ${e.message}',
        };
      } on SocketException catch (e) {
        msg = {'statusCode': -1, 'body': 'error!!! Network: ${e.message}'};
      } on http.ClientException catch (e) {
        final raw = e.message;
        final isTls = raw.contains('HandshakeException') ||
            raw.contains('Handshake error') ||
            raw.contains('CERTIFICATE_VERIFY_FAILED') ||
            raw.contains('TlsException');
        msg = {
          'statusCode': -1,
          'body': isTls ? 'error!!! TLS_HANDSHAKE: $raw' : 'error!!! Network: $raw',
        };
      }
    } finally {
      if (canShowDialog) {
        await pr?.hideAsync();
      }
    }

    _logApiResult(method, apiUrl, msg);
    if (MaintenanceSessionGuard.transportIndicatesMaintenance(msg)) {
      unawaited(MaintenanceSessionGuard.handleApiTransport(msg));
    }
    return msg;
  }

  bool _responseIsMaintenanceShutdown(http.Response res) {
    if (res.statusCode != 503) {
      return false;
    }
    final parsed = _tryDecodeMap(res.body);
    return parsed?['code']?.toString().trim().toLowerCase() == 'maintenance';
  }

  Future<http.Response> _sendOnce({
    required String method,
    required String apiUrl,
    required Map<String, String> headers,
    required Object? body,
    Duration? timeout,
  }) {
    if (method == 'GET') {
      return AppApiClient.instance.get(
        apiUrl,
        headers: headers,
        timeout: timeout,
      );
    }
    return AppApiClient.instance.post(
      apiUrl,
      headers: headers,
      body: MobileApiBodyCodec.encodePostBody(body),
      timeout: timeout,
    );
  }

  Map<String, dynamic>? _tryDecodeMap(String body) {
    try {
      final decoded = json.decode(body);
      if (decoded is Map<String, dynamic>) return decoded;
      if (decoded is Map) return Map<String, dynamic>.from(decoded);
    } catch (_) {}
    return null;
  }

  bool _isMountedContext(BuildContext? context) {
    return context is BuildContext && context.mounted;
  }

  bool _skipAppVersionForUrl(String url) {
    return url == 'api/auth/login' ||
        url == 'api/auth/login-imei' ||
        url == 'api/auth/device-registration-request' ||
        url == 'api/auth/device-registration-status' ||
        url == 'api/auth/getUserLogin' ||
        url == 'api/getdatetime' ||
        url == 'api/gethomecollectionstats' ||
        url == 'api/mobile/sync/master-data' ||
        url.startsWith('api/mobile/documents/') ||
        url == 'api/mobile/logs';
  }

  static bool isClientVersionOk(String clientVersion, dynamic serverAppVer) {
    if (serverAppVer == null) return true;
    final s = serverAppVer.toString().trim();
    if (s.isEmpty) return true;
    return !_isVersionStringGreater(s, clientVersion);
  }

  bool _isClientAppVersionOk(dynamic serverAppVer) =>
      isClientVersionOk(clientAppVersion, serverAppVer);

  static bool _isVersionStringGreater(String a, String b) {
    final pa = a.split('.').map((e) => int.tryParse(e.trim()) ?? 0).toList();
    final pb = b.split('.').map((e) => int.tryParse(e.trim()) ?? 0).toList();
    final len = pa.length > pb.length ? pa.length : pb.length;
    while (pa.length < len) {
      pa.add(0);
    }
    while (pb.length < len) {
      pb.add(0);
    }
    for (var i = 0; i < len; i++) {
      if (pa[i] > pb[i]) return true;
      if (pa[i] < pb[i]) return false;
    }
    return false;
  }

  void _logApiResult(String method, String apiUrl, Map<String, dynamic> msg) {
    final code = msg['statusCode'];
    final ok = code == 200 || code == '200';
    final level = ok ? 'I' : 'W';
    final isMaintenance = MaintenanceSessionGuard.transportIndicatesMaintenance(msg);
    var line = '$method $apiUrl → $code';
    if (!ok) {
      final snippet = _remoteErrorSnippet(msg['body']);
      if (snippet.isNotEmpty) {
        line = '$line | $snippet';
      }
    }
    unawaited(
      AppFileLogger.instance.log(
        line,
        level: level,
        enqueueRemote: ok || !isMaintenance,
      ),
    );
    if (!ok) {
      var s = msg['body'] is String ? msg['body'] as String : msg['body'].toString();
      if (s.length > 600) s = '${s.substring(0, 600)}…';
      s = redactSensitiveLogText(s);
      unawaited(
        AppFileLogger.instance.log(
          '  body: $s',
          level: 'W',
          enqueueRemote: false,
        ),
      );
    }
  }

  /// Compact server error text for remote mobile logs (status alone is not enough).
  String _remoteErrorSnippet(dynamic body) {
    final text = body is String ? body : body?.toString() ?? '';
    if (text.isEmpty || text.startsWith('error!!!')) {
      return '';
    }
    try {
      final decoded = json.decode(text);
      if (decoded is Map) {
        for (final key in ['message', 'msg']) {
          final m = decoded[key]?.toString().trim() ?? '';
          if (m.isNotEmpty) {
            return redactSensitiveLogText(m.length > 180 ? '${m.substring(0, 180)}…' : m);
          }
        }
        final errors = decoded['errors'];
        if (errors is Map && errors.isNotEmpty) {
          final first = errors.values.first;
          final detail = first is List && first.isNotEmpty
              ? first.first.toString()
              : first.toString();
          final clipped = detail.trim();
          if (clipped.isNotEmpty) {
            return redactSensitiveLogText(
              clipped.length > 180 ? '${clipped.substring(0, 180)}…' : clipped,
            );
          }
        }
      }
    } catch (_) {}
    return '';
  }
}
