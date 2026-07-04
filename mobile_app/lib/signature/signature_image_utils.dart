import 'dart:convert';
import 'dart:typed_data';

/// Helpers for signature markers (`Y`) vs actual base64 PNG payloads.
class SignatureImageUtils {
  static bool isRecorded(String value) {
    final v = value.trim();
    return v.isNotEmpty && v != '-';
  }

  static bool isMarkerOnly(String value) {
    final v = value.trim();
    return v == 'Y' || v == 'y';
  }

  static bool looksLikeBase64Image(String value) {
    final v = value.trim();
    if (v.isEmpty || isMarkerOnly(v)) {
      return false;
    }
    if (v.length < 64) {
      return false;
    }
    return RegExp(r'^[A-Za-z0-9+/=\s]+$').hasMatch(v);
  }

  static Uint8List? tryDecode(String value) {
    if (!looksLikeBase64Image(value)) {
      return null;
    }
    try {
      final bytes = base64.decode(value.replaceAll(RegExp(r'\s'), ''));
      return bytes.isEmpty ? null : bytes;
    } catch (_) {
      return null;
    }
  }
}
