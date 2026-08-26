import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Persists the login token JSON under the same key as legacy [SharedPreferences]
/// (`LocalToken`), using encrypted storage with one-time migration from prefs.
///
/// Kept separate from [Services] so [MobileServerLogSink] can read the bearer
/// without creating an import cycle with [AppFileLogger].
class TokenSecureStore {
  TokenSecureStore._();
  static final TokenSecureStore instance = TokenSecureStore._();

  static const String storageKey = 'LocalToken';

  /// flutter_secure_storage 11 always uses encrypted SharedPreferences and
  /// migrates entries written by older algorithms on first read.
  static const FlutterSecureStorage _secure = FlutterSecureStorage(
    aOptions: AndroidOptions(),
  );

  /// Android EncryptedSharedPreferences can throw [PlatformException] on read
  /// after keystore changes, backup restore, or app reinstall (BAD_DECRYPT).
  static bool isCorruptSecureReadError(PlatformException error) {
    final code = error.code.toLowerCase();
    final blob = '${error.message ?? ''} ${error.details ?? ''}'.toLowerCase();
    return code == 'read' &&
        (blob.contains('bad_decrypt') ||
            blob.contains('badpadding') ||
            blob.contains('cipher'));
  }

  Future<String> readJsonPayload() async {
    var v = '';
    try {
      v = await _secure.read(key: storageKey) ?? '';
    } on PlatformException catch (e) {
      if (isCorruptSecureReadError(e)) {
        await _purgeCorruptSecureEntry();
        v = '';
      } else {
        rethrow;
      }
    }
    if (v.isNotEmpty) {
      return v;
    }
    final prefs = await SharedPreferences.getInstance();
    final legacy = prefs.getString(storageKey) ?? '';
    if (legacy.isNotEmpty) {
      try {
        await _secure.write(key: storageKey, value: legacy);
        await prefs.remove(storageKey);
      } on PlatformException {
        // Keep legacy in prefs if secure write fails — login can still work.
        return legacy;
      }
    }
    return legacy;
  }

  Future<void> writeJsonPayload(String value) async {
    final prefs = await SharedPreferences.getInstance();
    if (value.isEmpty) {
      await _purgeCorruptSecureEntry();
      await prefs.remove(storageKey);
      return;
    }
    try {
      await _secure.write(key: storageKey, value: value);
      await prefs.remove(storageKey);
    } on PlatformException {
      await _purgeCorruptSecureEntry();
      await prefs.setString(storageKey, value);
    }
  }

  Future<void> _purgeCorruptSecureEntry() async {
    try {
      await _secure.delete(key: storageKey);
    } on PlatformException {
      // Ignore — entry may already be unreadable.
    }
  }

  /// Sanctum bearer string for `Authorization: Bearer …`.
  Future<String> readBearerPlain() async {
    try {
      final localToken = await readJsonPayload();
      if (localToken.isEmpty) return '';
      Map<String, dynamic> jsonToken;
      try {
        jsonToken = json.decode(localToken) as Map<String, dynamic>;
      } catch (_) {
        return '';
      }
      final plain = jsonToken['original_token'];
      if (plain != null && plain.toString().trim().isNotEmpty) {
        return plain.toString();
      }
      final token = jsonToken['tes_token']?.toString() ?? '';
      final secret = jsonToken['secret']?.toString() ?? '';
      try {
        return _decryptToken(token, secret);
      } catch (_) {
        return '';
      }
    } on PlatformException {
      await _purgeCorruptSecureEntry();
      return '';
    }
  }

  String _decryptToken(String token, String secret) {
    if (token.isEmpty || secret.isEmpty) return '';
    final decode = secret.substring(secret.length - 6, secret.length);
    final int secret1 = int.parse(decode.substring(0, 2)) + 10;
    final String tmp1 = (int.parse(decode.substring(decode.length - 3, decode.length)) / 2)
        .toString()
        .replaceAll('.0', '');
    final int secret2 = int.parse(tmp1) - secret1;
    final token2 = secret.substring(secret2, secret2 + secret2);
    final token1 = token.substring(0, secret1);
    final token3 = token.substring(secret1 + secret2, token.length);
    return token1 + token2 + token3;
  }
}
