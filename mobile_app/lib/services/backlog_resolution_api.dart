import 'dart:convert';
import 'dart:math' as math;

import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/token_secure_store.dart';

/// จัดการงานค้าง — GET reasons / POST batch resolve (Phase 2 mobile UI).
class BacklogResolutionApi {
  BacklogResolutionApi._();

  // ใช้ path แบบ mobiletransection/* ให้สอดคล้อง endpoint อื่นที่ staging รับ POST ได้
  // fallback เป็น path เดิมถ้าเซิร์ฟเวอร์ยังไม่ deploy alias
  static const String _reasonsPath = 'api/mobiletransection/backlog-reasons';
  static const String _reasonsPathLegacy = 'api/mobile/transactions/backlog-reasons';
  static const String _resolvePath = 'api/mobiletransection/resolve-backlog';
  static const String _resolvePathLegacy = 'api/mobile/transactions/resolve-backlog';

  /// Fallback เมื่อเซิร์ฟเวอร์ยังไม่ส่ง [max_batch] (ต้องสอดคล้อง TransactionBacklogScope::MAX_BATCH)
  static const int defaultMaxBatch = 500;

  static Future<BacklogResolutionOptions?> fetchOptions() async {
    final headers = await _authHeaders();
    try {
      var res = await AppApiClient.instance.get(
        _reasonsPath,
        headers: headers,
        timeout: AppApiClient.defaultGetTimeout,
      );
      if (res.statusCode == 404) {
        res = await AppApiClient.instance.get(
          _reasonsPathLegacy,
          headers: headers,
          timeout: AppApiClient.defaultGetTimeout,
        );
      }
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

  /// ส่ง resolve — ถ้าเกิน max_batch จะแบ่งเป็นหลายคำขออัตโนมัติ
  static Future<BacklogResolutionResult> resolve({
    required List<int> ids,
    required String action,
    required String reasonCode,
    String? reasonNote,
    String? targetDocDate,
    int? maxBatch,
  }) async {
    final uniqueIds = ids.where((id) => id > 0).toSet().toList();
    if (uniqueIds.isEmpty) {
      return BacklogResolutionResult.failure('ไม่พบรหัสรายการที่เลือก');
    }

    final chunkSize = math.max(1, maxBatch ?? defaultMaxBatch);
    if (uniqueIds.length <= chunkSize) {
      return _resolveOnce(
        ids: uniqueIds,
        action: action,
        reasonCode: reasonCode,
        reasonNote: reasonNote,
        targetDocDate: targetDocDate,
      );
    }

    final chunks = <List<int>>[];
    for (var i = 0; i < uniqueIds.length; i += chunkSize) {
      final end = math.min(i + chunkSize, uniqueIds.length);
      chunks.add(uniqueIds.sublist(i, end));
    }

    _log(
      'resolve chunked',
      detail:
          'action=$action total=${uniqueIds.length} chunks=${chunks.length} size=$chunkSize',
    );

    var processed = 0;
    final skipped = <BacklogSkippedItem>[];
    String? lastBatchId;
    final failMessages = <String>[];

    for (var i = 0; i < chunks.length; i++) {
      final chunk = chunks[i];
      final part = await _resolveOnce(
        ids: chunk,
        action: action,
        reasonCode: reasonCode,
        reasonNote: reasonNote,
        targetDocDate: targetDocDate,
      );
      if (part.ok) {
        processed += part.processed;
        skipped.addAll(part.skipped);
        lastBatchId = part.raw?['batch_id']?.toString() ?? lastBatchId;
      } else {
        failMessages.add('ชุด ${i + 1}/${chunks.length}: ${part.message}');
        skipped.addAll(part.skipped);
      }
    }

    if (processed > 0 && failMessages.isEmpty) {
      var message = 'จัดการงานค้างสำเร็จ $processed รายการ';
      if (skipped.isNotEmpty) {
        message += ' · ข้าม ${skipped.length} รายการ';
      }
      if (chunks.length > 1) {
        message += ' (แบ่ง ${chunks.length} ชุด)';
      }
      return BacklogResolutionResult._(
        ok: true,
        message: message,
        processed: processed,
        skipped: skipped,
        raw: {
          'success': true,
          'processed': processed,
          'skipped': skipped
              .map((s) => {'id': s.id, 'reason': s.reason})
              .toList(),
          if (lastBatchId != null) 'batch_id': lastBatchId,
        },
      );
    }

    if (processed > 0) {
      return BacklogResolutionResult._(
        ok: false,
        message:
            'จัดการได้บางส่วน $processed/${uniqueIds.length} รายการ\n${failMessages.join('\n')}',
        processed: processed,
        skipped: skipped,
      );
    }

    return BacklogResolutionResult.failure(
      failMessages.isNotEmpty
          ? failMessages.first
          : 'ไม่สามารถจัดการงานค้างได้',
    );
  }

  static Future<BacklogResolutionResult> _resolveOnce({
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
      var res = await AppApiClient.instance.post(
        _resolvePath,
        headers: headers,
        body: json.encode(payload),
      );
      if (res.statusCode == 404) {
        _log('resolve alias 404 — fallback legacy path');
        res = await AppApiClient.instance.post(
          _resolvePathLegacy,
          headers: headers,
          body: json.encode(payload),
        );
      }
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
        idsCount: ids.length,
      );

      // Staging/เก่าอาจยังจำกัด 50 รายการ — แบ่งชุดแล้วลองใหม่
      if (res.statusCode == 422 &&
          ids.length > 50 &&
          _looksLikeMaxArrayError(message, decoded)) {
        _log(
          'resolve retry chunked',
          detail: 'server max likely 50; retry ids=${ids.length}',
        );
        return resolve(
          ids: ids,
          action: action,
          reasonCode: reasonCode,
          reasonNote: reasonNote,
          targetDocDate: targetDocDate,
          maxBatch: 50,
        );
      }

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

  static bool _looksLikeMaxArrayError(
    String message,
    Map<String, dynamic>? decoded,
  ) {
    final blob = '$message ${_firstValidationError(decoded) ?? ''}'.toLowerCase();
    return blob.contains('validation.max.array') ||
        blob.contains('สูงสุด') ||
        (blob.contains('more than') && blob.contains('item'));
  }

  static String _failureMessage({
    required int statusCode,
    required Map<String, dynamic>? decoded,
    required String body,
    required int idsCount,
  }) {
    final fromErrors = _firstValidationError(decoded);
    if (fromErrors != null) {
      return _humanizeValidationText(fromErrors, idsCount: idsCount);
    }

    final fromJson = decoded?['message']?.toString().trim();
    if (fromJson != null && fromJson.isNotEmpty) {
      return _humanizeValidationText(fromJson, idsCount: idsCount);
    }

    if (statusCode >= 300 && statusCode < 400) {
      return 'เซิร์ฟเวอร์เปลี่ยนเส้นทางคำขอ (redirect $statusCode) — '
          'ตรวจสอบ URL เซิร์ฟเวอร์ในแอปว่าตรงกับที่ระบบใช้จริง (http/https) '
          'แล้วลองใหม่';
    }
    if (statusCode == 405 ||
        (statusCode == 502 &&
            body.contains('GET method is not supported') &&
            body.contains('resolve-backlog'))) {
      return 'เซิร์ฟเวอร์ยังไม่รับคำขอนี้ (502/405) — ต้อง deploy โค้ดล่าสุดบน staging '
          'แล้ว hot restart แอป; ถ้ายังไม่หาย แจ้งผู้ดูแลระบบตรวจ proxy';
    }
    if (statusCode == 401) {
      return 'เซสชันหมดอายุหรือยังไม่ได้เข้าสู่ระบบ — ออกจากระบบแล้วเข้าใหม่';
    }
    if (statusCode == 403) {
      return 'ไม่มีสิทธิ์จัดการงานค้าง — ติดต่อเจ้าหน้าที่โรงกำจัดหรือผู้ดูแลระบบ';
    }
    if (statusCode == 422) {
      return 'ข้อมูลไม่ถูกต้อง — ตรวจสอบเหตุผล/วันที่แล้วลองใหม่';
    }
    if (statusCode >= 500) {
      return 'เซิร์ฟเวอร์ผิดพลาด ($statusCode) — ลองใหม่อีกครั้งหรือติดต่อผู้ดูแล';
    }
    if (body.trim().isNotEmpty && body.length < 180 && !body.contains('<')) {
      return _humanizeValidationText(body.trim(), idsCount: idsCount);
    }
    return 'ไม่สามารถจัดการงานค้างได้ (รหัส $statusCode)';
  }

  static String? _firstValidationError(Map<String, dynamic>? decoded) {
    final errors = decoded?['errors'];
    if (errors is! Map || errors.isEmpty) {
      return null;
    }
    final first = errors.values.first;
    if (first is List && first.isNotEmpty) {
      return first.first.toString().trim();
    }
    return first.toString().trim();
  }

  static String _humanizeValidationText(String raw, {required int idsCount}) {
    final key = raw.trim();
    if (key == 'validation.max.array' ||
        key.contains('validation.max.array') ||
        (key.contains('may not have more than') && key.contains('items'))) {
      return 'เลือกได้สูงสุด $defaultMaxBatch รายการต่อครั้ง '
          '(ตอนนี้เลือก $idsCount) — ระบบจะแบ่งชุดให้อัตโนมัติหลังอัปเดตแอป '
          'หรือลดจำนวนที่เลือกแล้วลองใหม่';
    }
    if (key.startsWith('validation.') || key == 'The given data was invalid.') {
      return 'ข้อมูลไม่ถูกต้อง — ตรวจสอบเหตุผล/จำนวนรายการแล้วลองใหม่';
    }
    return key;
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
    this.maxBatch = BacklogResolutionApi.defaultMaxBatch,
  });

  final List<BacklogCodeLabel> reasons;
  final List<BacklogCodeLabel> actions;
  final int maxBatch;

  factory BacklogResolutionOptions.fromJson(Map<String, dynamic> json) {
    final parsedMax = int.tryParse(json['max_batch']?.toString() ?? '') ??
        BacklogResolutionApi.defaultMaxBatch;
    return BacklogResolutionOptions(
      reasons: _parseList(json['reasons']),
      actions: _parseList(json['actions']),
      maxBatch: parsedMax > 0 ? parsedMax : BacklogResolutionApi.defaultMaxBatch,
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
