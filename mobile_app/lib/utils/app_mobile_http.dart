import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:http/http.dart' as http;

typedef AppVersionBlockedHandler = Future<void> Function(
  BuildContext context,
  String serverVersion,
);

/// GET/POST with optional loading dialog, bearer token, and app version gate.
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
    required BuildContext context,
    required bool showLoading,
    Duration? timeout,
  }) async {
    return _request(
      method: 'GET',
      apiUrl: apiUrl,
      context: context,
      showLoading: showLoading,
      body: null,
      timeout: timeout,
    );
  }

  Future<Map<String, dynamic>> post({
    required String apiUrl,
    required BuildContext context,
    required bool showLoading,
    required Object? body,
  }) async {
    return _request(
      method: 'POST',
      apiUrl: apiUrl,
      context: context,
      showLoading: showLoading,
      body: body,
    );
  }

  Future<Map<String, dynamic>> _request({
    required String method,
    required String apiUrl,
    required BuildContext context,
    required bool showLoading,
    required Object? body,
    Duration? timeout,
  }) async {
    var msg = <String, dynamic>{'statusCode': -1, 'body': ''};
    final pr = ProgressDialog(
      context,
      type: ProgressDialogType.plain,
      isDismissible: true,
      showLogs: true,
    );
    if (showLoading) {
      try {
        await pr.show();
      } catch (_) {}
    }

    try {
      final token = await readBearerToken();
      final headers = <String, String>{};
      if (token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
      if (method == 'POST') {
        headers['Content-Type'] =
            'application/x-www-form-urlencoded; charset=utf-8';
      }

      try {
        final http.Response res;
        if (method == 'GET') {
          res = await AppApiClient.instance.get(
            apiUrl,
            headers: headers,
            timeout: timeout,
          );
        } else {
          res = await AppApiClient.instance.post(
            apiUrl,
            headers: headers,
            body: body,
          );
        }

        if (res.statusCode == 200) {
          final parsed = json.decode(res.body.toString());
          final skipVer = _skipAppVersionForUrl(apiUrl);
          if (skipVer || _isClientAppVersionOk(parsed['appver'])) {
            msg = {'statusCode': res.statusCode, 'body': res.body.toString()};
          } else {
            if (showLoading) {
              pr.hide();
            }
            if (context.mounted) {
              await onAppVersionBlocked(
                context,
                parsed['appver']?.toString() ?? '',
              );
            }
            msg = {
              'statusCode': 'AppVersion',
              'body': 'error!!! Status: App Version error!!!',
            };
          }
        } else {
          msg = {'statusCode': res.statusCode, 'body': res.body.toString()};
        }
      } on TimeoutException {
        msg = {'statusCode': 408, 'body': 'error!!! Request timeout'};
      } on http.ClientException catch (e) {
        msg = {'statusCode': -1, 'body': 'error!!! Network: ${e.message}'};
      }
    } finally {
      if (showLoading) {
        pr.hide();
      }
    }

    _logApiResult(method, apiUrl, msg);
    return msg;
  }

  bool _skipAppVersionForUrl(String url) {
    return url == 'api/auth/login' ||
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
    unawaited(
      AppFileLogger.instance.log(
        '$method $apiUrl → $code',
        level: level,
        enqueueRemote: true,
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
}
