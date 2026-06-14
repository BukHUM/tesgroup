import 'dart:convert';

import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/token_secure_store.dart';

/// จัดการงานค้าง — GET reasons / POST batch resolve (Phase 2 mobile UI).
class BacklogResolutionApi {
  BacklogResolutionApi._();

  static const String _reasonsPath = 'api/mobile/transactions/backlog-reasons';
  static const String _resolvePath = 'api/mobile/transactions/resolve-backlog';

  static Future<BacklogResolutionOptions?> fetchOptions() async {
    final headers = await _authHeaders();
    try {
      final res = await AppApiClient.instance.get(
        _reasonsPath,
        headers: headers,
        timeout: AppApiClient.defaultGetTimeout,
      );
      if (res.statusCode != 200) {
        appDebugLog('BacklogResolutionApi reasons → ${res.statusCode}');
        return null;
      }
      final decoded = json.decode(res.body);
      if (decoded is! Map<String, dynamic>) {
        return null;
      }
      return BacklogResolutionOptions.fromJson(decoded);
    } catch (e) {
      appDebugLog('BacklogResolutionApi reasons error: $e');
      return null;
    }
  }

  static Future<BacklogResolutionResult> resolve({
    required List<int> ids,
    required String action,
    required String reasonCode,
    String? reasonNote,
    String? targetDocDate,
  }) async {
    final headers = await _authHeaders(jsonBody: true);
    final payload = <String, dynamic>{
      'ids': ids,
      'action': action,
      'reason_code': reasonCode,
      if (reasonNote != null && reasonNote.trim().isNotEmpty)
        'reason_note': reasonNote.trim(),
      if (targetDocDate != null && targetDocDate.isNotEmpty)
        'target_doc_date': targetDocDate,
    };

    try {
      final res = await AppApiClient.instance.post(
        _resolvePath,
        headers: headers,
        body: json.encode(payload),
      );
      Map<String, dynamic>? decoded;
      try {
        final raw = json.decode(res.body);
        if (raw is Map<String, dynamic>) {
          decoded = raw;
        }
      } catch (_) {}

      if (res.statusCode == 200 && decoded != null && decoded['success'] == true) {
        return BacklogResolutionResult.success(decoded);
      }

      final message = decoded?['message']?.toString() ??
          'ไม่สามารถจัดการงานค้างได้ (${res.statusCode})';
      return BacklogResolutionResult.failure(message, decoded);
    } catch (e) {
      appDebugLog('BacklogResolutionApi resolve error: $e');
      return BacklogResolutionResult.failure('เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ');
    }
  }

  static Future<Map<String, String>> _authHeaders({bool jsonBody = false}) async {
    final token = await TokenSecureStore.instance.readBearerPlain();
    final headers = <String, String>{};
    if (jsonBody) {
      headers['Content-Type'] = 'application/json; charset=utf-8';
    }
    if (token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }
    return headers;
  }
}

class BacklogResolutionOptions {
  BacklogResolutionOptions({
    required this.reasons,
    required this.actions,
  });

  final List<BacklogCodeLabel> reasons;
  final List<BacklogCodeLabel> actions;

  factory BacklogResolutionOptions.fromJson(Map<String, dynamic> json) {
    return BacklogResolutionOptions(
      reasons: _parseList(json['reasons']),
      actions: _parseList(json['actions']),
    );
  }

  static List<BacklogCodeLabel> _parseList(dynamic raw) {
    if (raw is! List) {
      return const [];
    }
    return raw
        .whereType<Map>()
        .map(
          (e) => BacklogCodeLabel(
            code: e['code']?.toString() ?? '',
            label: e['label']?.toString() ?? '',
          ),
        )
        .where((e) => e.code.isNotEmpty)
        .toList();
  }
}

class BacklogCodeLabel {
  const BacklogCodeLabel({required this.code, required this.label});

  final String code;
  final String label;
}

class BacklogResolutionResult {
  BacklogResolutionResult._({
    required this.ok,
    required this.message,
    this.processed = 0,
    this.skipped = const [],
    this.raw,
  });

  final bool ok;
  final String message;
  final int processed;
  final List<BacklogSkippedItem> skipped;
  final Map<String, dynamic>? raw;

  factory BacklogResolutionResult.success(Map<String, dynamic> json) {
    final skipped = <BacklogSkippedItem>[];
    final rawSkipped = json['skipped'];
    if (rawSkipped is List) {
      for (final item in rawSkipped) {
        if (item is Map) {
          skipped.add(
            BacklogSkippedItem(
              id: int.tryParse(item['id']?.toString() ?? '') ?? 0,
              reason: item['reason']?.toString() ?? '',
            ),
          );
        }
      }
    }
    return BacklogResolutionResult._(
      ok: true,
      message: json['message']?.toString() ?? 'จัดการงานค้างสำเร็จ',
      processed: int.tryParse(json['processed']?.toString() ?? '') ?? 0,
      skipped: skipped,
      raw: json,
    );
  }

  factory BacklogResolutionResult.failure(
    String message, [
    Map<String, dynamic>? raw,
  ]) {
    return BacklogResolutionResult._(
      ok: false,
      message: message,
      raw: raw,
    );
  }
}

class BacklogSkippedItem {
  const BacklogSkippedItem({required this.id, required this.reason});

  final int id;
  final String reason;
}
