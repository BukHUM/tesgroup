import 'dart:convert';

/// Encodes mobile API POST bodies and standard headers.
class MobileApiBodyCodec {
  static const String jsonContentType = 'application/json; charset=utf-8';

  /// Laravel accepts JSON objects via [Request::input] when Content-Type is JSON.
  static String encodePostBody(Object? body) {
    if (body == null) {
      return '{}';
    }
    if (body is String) {
      final trimmed = body.trim();
      if (trimmed.isEmpty) {
        return '{}';
      }
      return trimmed;
    }
    if (body is Map || body is List) {
      return jsonEncode(body);
    }
    return jsonEncode(body);
  }

  static Map<String, String> buildHeaders({
    String? bearerToken,
    bool postJson = false,
    String? idempotencyKey,
  }) {
    final headers = <String, String>{
      'Accept': 'application/json',
    };
    if (bearerToken != null && bearerToken.isNotEmpty) {
      headers['Authorization'] = 'Bearer $bearerToken';
    }
    if (postJson) {
      headers['Content-Type'] = jsonContentType;
    }
    if (idempotencyKey != null && idempotencyKey.isNotEmpty) {
      headers['Idempotency-Key'] = idempotencyKey;
    }
    return headers;
  }
}
