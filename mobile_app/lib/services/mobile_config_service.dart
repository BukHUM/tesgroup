import 'dart:convert';

import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/models/mobile_public_config.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Loads and caches remote config from `GET /api/mobile/config`.
class MobileConfigService {
  MobileConfigService._();
  static final MobileConfigService instance = MobileConfigService._();

  static const String _prefsKey = 'mobile_remote_config_v1';
  static const String _publicPrefsKey = 'mobile_public_config_v1';

  MobileRemoteConfig _current = MobileRemoteConfig.defaults();
  MobilePublicConfig _public = MobilePublicConfig.defaults();
  bool _loadedFromDisk = false;
  bool _publicLoadedFromDisk = false;

  MobileRemoteConfig get config => _current;
  MobilePublicConfig get publicConfig => _public;

  Future<void> loadCached() async {
    if (_loadedFromDisk) return;
    _loadedFromDisk = true;
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_prefsKey);
    if (raw == null || raw.trim().isEmpty) {
      return;
    }
    try {
      final decoded = json.decode(raw);
      if (decoded is Map) {
        _current = MobileRemoteConfig.fromJson(
          Map<String, dynamic>.from(decoded),
        );
      }
    } catch (_) {}
  }

  Future<void> loadPublicCached() async {
    if (_publicLoadedFromDisk) return;
    _publicLoadedFromDisk = true;
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_publicPrefsKey);
    if (raw == null || raw.trim().isEmpty) {
      return;
    }
    try {
      final decoded = json.decode(raw);
      if (decoded is Map) {
        _public = MobilePublicConfig.fromJson(
          Map<String, dynamic>.from(decoded),
        );
      }
    } catch (_) {}
  }

  Future<MobilePublicConfig> refreshPublicFromServer() async {
    await loadPublicCached();
    try {
      final res = await AppApiClient.instance.get(
        'api/mobile/config/public',
        timeout: AppApiClient.authGetTimeout,
      );
      if (res.statusCode != 200) {
        return _public;
      }
      final body = json.decode(res.body);
      if (body is! Map || body['fnsuccess']?.toString() != 'true') {
        return _public;
      }
      _public = MobilePublicConfig.fromJson(Map<String, dynamic>.from(body));
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_publicPrefsKey, json.encode(body));
      return _public;
    } catch (_) {
      return _public;
    }
  }

  Future<bool> refreshFromServer() async {
    await loadCached();
    final token = await Services().getToken();
    if (token.trim().isEmpty) {
      return false;
    }

    try {
      final res = await AppApiClient.instance.get(
        'api/mobile/config',
        headers: {'Authorization': 'Bearer $token'},
        timeout: AppApiClient.authGetTimeout,
      );
      if (res.statusCode != 200) {
        return false;
      }
      final body = json.decode(res.body);
      if (body is! Map || body['fnsuccess']?.toString() != 'true') {
        return false;
      }
      _current = MobileRemoteConfig.fromJson(Map<String, dynamic>.from(body));
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_prefsKey, json.encode(_current.toJson()));
      return true;
    } catch (_) {
      return false;
    }
  }

  /// Clears authenticated config only (keeps pre-login public config).
  Future<void> clearAuthConfig() async {
    _current = MobileRemoteConfig.defaults();
    _loadedFromDisk = false;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_prefsKey);
  }

  Future<void> clearCache() async {
    await clearAuthConfig();
    _public = MobilePublicConfig.defaults();
    _publicLoadedFromDisk = false;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_publicPrefsKey);
  }
}
