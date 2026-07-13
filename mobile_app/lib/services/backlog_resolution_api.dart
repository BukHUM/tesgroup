import 'dart:convert';

import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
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
        _log(
          'reasons → ${res.statusCode}',
          detail: res.body.length > 240 ? res.body.substring(0, 240) : res.body,
        );
        return null;
      }
      final decoded = json.decode(res.body);
      if (decoded is! Map<String, dynamic>) {
        return null;
      }
      return BacklogResolutionOptions.fromJson(decoded);
    } catch (e) {
      _log('reasons error', detail: '$e');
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

      if (res.statusCode == 200 &&
          decoded != null &&
          decoded['success'] == true) {
        _log(
          'resolve ok',
          detail:
              'action=$action processed=${decoded['processed']} ids=${ids.length}',
        );
        return BacklogResolutionResult.success(decoded);
      }

      final message = _failureMessage(
        statusCode: res.statusCode,
        decoded: decoded,
        body: res.body,
      );
      _log(
        'resolve fail',
        detail:
            'status=${res.statusCode} action=$action ids=${ids.length} | $message',
      );
      return BacklogResolutionResult.failure(message, decoded);
    } catch (e) {
      _log('resolve error', detail: '$e');
      return BacklogResolutionResult.failure('เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ');
    }
  }

  static String _failureMessage({
    required int statusCode,
    required Map<String, dynamic>? decoded,
    required String body,
  }) {
    final fromJson = decoded?['message']?.toString().trim();
    if (fromJson != null && fromJson.isNotEmpty) {
      return fromJson;
    }

    // Laravel validation HTML/redirect often arrives as 302 without JSON.
    if (statusCode == 302 || statusCode == 301) {
      return 'เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (redirect $statusCode) — '
          'มักเกิดจากเซสชันหมดอายุหรือคำขอไม่เป็น JSON; ลองออกจากระบบแล้วเข้าใหม่';
    }
    if (statusCode == 401) {
      return 'เซสชันหมดอายุหรือยังไม่ได้เข้าสู่ระบบ — ออกจากระบบแล้วเข้าใหม่';
    }
    if (statusCode == 403) {
      return 'ไม่มีสิทธิ์จัดการงานค้าง — ติดต่อเจ้าหน้าที่โรงกำจัดหรือผู้ดูแลระบบ';
    }
    if (statusCode == 422) {
      final errors = decoded?['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) {
          return first.first.toString();
        }
        return first.toString();
      }
      return 'ข้อมูลไม่ถูกต้อง — ตรวจสอบเหตุผล/วันที่แล้วลองใหม่';
    }
    if (statusCode >= 500) {
      return 'เซิร์ฟเวอร์ผิดพลาด ($statusCode) — ลองใหม่อีกครั้งหรือติดต่อผู้ดูแล';
    }
    if (body.trim().isNotEmpty && body.length < 180 && !body.contains('<')) {
      return body.trim();
    }
    return 'ไม่สามารถจัดการงานค้างได้ (รหัส $statusCode)';
  }

  static Future<Map<String, String>> _authHeaders({bool jsonBody = false}) async {
    final token = await TokenSecureStore.instance.readBearerPlain();
    final headers = <String, String>{
      'Accept': 'application/json',
    };
    if (jsonBody) {
      headers['Content-Type'] = 'application/json; charset=utf-8';
    }
    if (token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }
    return headers;
  }

  static void _log(String step, {String? detail}) {
    final line =
        '[BACKLOG] $step${detail == null || detail.isEmpty ? '' : ' | $detail'}';
    appDebugLog(line);
    AppFileLogger.instance.log(line, enqueueRemote: true);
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
      skipped: _skippedFrom(raw),
    );
  }

  static List<BacklogSkippedItem> _skippedFrom(Map<String, dynamic>? raw) {
    if (raw == null) return const [];
    final rawSkipped = raw['skipped'];
    if (rawSkipped is! List) return const [];
    final out = <BacklogSkippedItem>[];
    for (final item in rawSkipped) {
      if (item is Map) {
        out.add(
          BacklogSkippedItem(
            id: int.tryParse(item['id']?.toString() ?? '') ?? 0,
            reason: item['reason']?.toString() ?? '',
          ),
        );
      }
    }
    return out;
  }
}

class BacklogSkippedItem {
  const BacklogSkippedItem({required this.id, required this.reason});

  final int id;
  final String reason;
}
