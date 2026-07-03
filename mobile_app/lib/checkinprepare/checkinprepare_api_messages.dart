/// Extract user-facing error text from mobile API JSON bodies.
String checkInPrepareApiMessage(
  dynamic body, {
  String fallback = 'ดำเนินการไม่สำเร็จ',
}) {
  if (body is! Map) {
    return fallback;
  }
  final raw = body['message'] ?? body['msg'];
  if (raw != null && raw.toString().trim().isNotEmpty) {
    return raw.toString().trim();
  }
  final errors = body['errors'];
  if (errors is Map) {
    for (final value in errors.values) {
      if (value is List && value.isNotEmpty) {
        final text = value.first?.toString().trim() ?? '';
        if (text.isNotEmpty) {
          return text;
        }
      } else if (value != null && value.toString().trim().isNotEmpty) {
        return value.toString().trim();
      }
    }
  }
  return fallback;
}

bool checkInPrepareApiSuccess(dynamic body) {
  if (body is! Map) {
    return false;
  }
  return body['fnsuccess']?.toString() == 'true';
}
