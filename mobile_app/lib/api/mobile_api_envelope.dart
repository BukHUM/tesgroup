import 'dart:convert';

/// Parsed Laravel mobile JSON envelope (`fnsuccess`, `message`/`msg`, `data`).
class MobileApiEnvelope {
  const MobileApiEnvelope({
    required this.httpStatus,
    required this.success,
    required this.message,
    required this.raw,
    this.data,
    this.appVersion,
    this.transportError = false,
  });

  final int httpStatus;
  final bool success;
  final String message;
  final dynamic data;
  final Map<String, dynamic> raw;
  final String? appVersion;
  final bool transportError;

  bool get ok => httpStatus == 200 && !transportError;

  /// User-facing Thai message — prefers server text, then HTTP status fallback.
  String get userMessage {
    if (message.trim().isNotEmpty) {
      return message.trim();
    }
    return userMessageForHttpStatus(httpStatus, transportError: transportError);
  }

  static MobileApiEnvelope fromTransportResult(Map<String, dynamic> transport) {
    final status = _normalizeStatus(transport['statusCode']);
    final bodyText = transport['body']?.toString() ?? '';
    final transportError = status < 0 || status == 408 || bodyText.startsWith('error!!!');

    if (bodyText.isEmpty) {
      return MobileApiEnvelope(
        httpStatus: status,
        success: false,
        message: userMessageForHttpStatus(status, transportError: transportError),
        raw: const {},
        transportError: transportError || status != 200,
      );
    }

    try {
      final decoded = json.decode(bodyText);
      if (decoded is! Map) {
        return MobileApiEnvelope(
          httpStatus: status,
          success: false,
          message: 'รูปแบบข้อมูลจากเซิร์ฟเวอร์ไม่ถูกต้อง',
          raw: const {},
          transportError: transportError || status != 200,
        );
      }
      final map = Map<String, dynamic>.from(decoded);
      return MobileApiEnvelope(
        httpStatus: status,
        success: _readSuccess(map),
        message: _readMessage(map, status, transportError),
        data: map['data'],
        raw: map,
        appVersion: map['appver']?.toString(),
        transportError: transportError || status != 200,
      );
    } catch (_) {
      return MobileApiEnvelope(
        httpStatus: status,
        success: false,
        message: userMessageForHttpStatus(status, transportError: true),
        raw: const {},
        transportError: true,
      );
    }
  }

  static bool _readSuccess(Map<String, dynamic> map) {
    final v = map['fnsuccess'];
    if (v is bool) return v;
    return v?.toString().toLowerCase() == 'true';
  }

  static String _readMessage(
    Map<String, dynamic> map,
    int httpStatus,
    bool transportError,
  ) {
    for (final key in ['message', 'msg']) {
      final text = map[key]?.toString().trim();
      if (text != null && text.isNotEmpty) {
        return text;
      }
    }
    return userMessageForHttpStatus(httpStatus, transportError: transportError);
  }

  static int _normalizeStatus(dynamic statusCode) {
    if (statusCode is int) return statusCode;
    final s = statusCode?.toString() ?? '';
    if (s == 'AppVersion') return 426;
    return int.tryParse(s) ?? -1;
  }

  static String userMessageForHttpStatus(
    int status, {
    bool transportError = false,
  }) {
    if (transportError || status < 0) {
      return 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ — ตรวจสอบอินเทอร์เน็ตแล้วลองใหม่';
    }
    switch (status) {
      case 200:
        return '';
      case 401:
        return 'กรุณาเข้าสู่ระบบใหม่';
      case 403:
        return 'ไม่มีสิทธิ์ใช้งานฟังก์ชันนี้';
      case 404:
        return 'ไม่พบข้อมูลที่ร้องขอ';
      case 408:
        return 'การเชื่อมต่อใช้เวลานานเกินไป — ลองใหม่อีกครั้ง';
      case 426:
        return 'กรุณาอัปเดตแอปเป็นเวอร์ชันล่าสุด';
      case 429:
        return 'มีการใช้งานถี่เกินไป — รอสักครู่แล้วลองใหม่';
      case 500:
      case 502:
      case 503:
      case 504:
        return 'เซิร์ฟเวอร์ไม่พร้อมให้บริการชั่วคราว — ลองใหม่ภายหลัง';
      default:
        return 'เกิดข้อผิดพลาด (รหัส $status)';
    }
  }
}
