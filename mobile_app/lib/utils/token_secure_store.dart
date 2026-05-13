import 'dart:convert';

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

  static const FlutterSecureStorage _secure = FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
  );

  Future<String> readJsonPayload() async {
    var v = await _secure.read(key: storageKey) ?? '';
    if (v.isNotEmpty) return v;
    final prefs = await SharedPreferences.getInstance();
    final legacy = prefs.getString(storageKey) ?? '';
    if (legacy.isNotEmpty) {
      await _secure.write(key: storageKey, value: legacy);
      await prefs.remove(storageKey);
    }
    return legacy;
  }

  Future<void> writeJsonPayload(String value) async {
    final prefs = await SharedPreferences.getInstance();
    if (value.isEmpty) {
      await _secure.delete(key: storageKey);
      await prefs.remove(storageKey);
      return;
    }
    await _secure.write(key: storageKey, value: value);
    await prefs.remove(storageKey);
  }

  /// Sanctum bearer string for `Authorization: Bearer …`.
  Future<String> readBearerPlain() async {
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
