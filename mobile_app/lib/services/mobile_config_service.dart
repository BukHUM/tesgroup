import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/api/mobile_api_retry.dart';
import 'package:flutterapp/models/mobile_public_config.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/login/maintenance_session_guard.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Loads and caches remote config from `GET /api/mobile/config`.
class MobileConfigService extends ChangeNotifier {
  MobileConfigService._();
  static final MobileConfigService instance = MobileConfigService._();

  static const String _prefsKey = 'mobile_remote_config_v1';
  static const String _publicPrefsKey = 'mobile_public_config_v1';

  MobileRemoteConfig _current = MobileRemoteConfig.defaults();
  MobilePublicConfig _public = MobilePublicConfig.defaults();
  bool _loadedFromDisk = false;
  bool _publicLoadedFromDisk = false;
  DateTime? _lastAuthRefreshAt;
  DateTime? _lastPublicRefreshAt;
  static const Duration _authRefreshDebounce = Duration(seconds: 5);
  static const Duration _publicRefreshDebounce = Duration(seconds: 3);

  MobileRemoteConfig get config => _current;
  MobilePublicConfig get publicConfig => _public;

  /// ใช้ใน unit test เท่านั้น
  @visibleForTesting
  void replaceConfigForTesting(MobileRemoteConfig config) {
    _current = config;
    notifyListeners();
  }

  /// ใช้ใน unit test เท่านั้น
  @visibleForTesting
  void replacePublicConfigForTesting(MobilePublicConfig config) {
    _public = config;
    notifyListeners();
  }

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

  /// Apply maintenance flag from a 503 API body so logout is not blocked on cache.
  Future<void> applyMaintenanceHintFromTransport(
    Map<String, dynamic> transport,
  ) async {
    if (!MaintenanceSessionGuard.transportIndicatesMaintenance(transport)) {
      return;
    }
    try {
      final decoded = json.decode(transport['body']?.toString() ?? '');
      if (decoded is! Map) {
        return;
      }
      final map = Map<String, dynamic>.from(decoded);
      final msg = map['message']?.toString().trim() ?? '';
      _public = MobilePublicConfig(
        maintenanceEnabled: true,
        maintenanceMessage: msg.isNotEmpty
            ? msg
            : _public.maintenanceMessage,
        requireGps: _public.requireGps,
        loginEmergencyEnabled: _public.loginEmergencyEnabled,
      );
      notifyListeners();
    } catch (_) {}
  }

  Future<MobilePublicConfig> refreshPublicFromServer({bool force = false}) async {
    await loadPublicCached();
    if (!force) {
      final at = _lastPublicRefreshAt;
      if (at != null &&
          DateTime.now().difference(at) < _publicRefreshDebounce) {
        return _public;
      }
    }
    try {
      final res = await AppApiClient.instance.get(
        'api/mobile/config/public',
        timeout: AppApiClient.authGetTimeout,
      );
      await _logConfigFetch('GET api/mobile/config/public', res.statusCode);
      if (res.statusCode != 200) {
        return _public;
      }
      final body = json.decode(res.body);
      if (body is! Map || body['fnsuccess']?.toString() != 'true') {
        return _public;
      }
      _public = MobilePublicConfig.fromJson(Map<String, dynamic>.from(body));
      final prefs = await SharedPreferences.getInstance();
      _lastPublicRefreshAt = DateTime.now();
      await prefs.setString(_publicPrefsKey, json.encode(body));
      notifyListeners();
      return _public;
    } catch (e) {
      _lastPublicRefreshAt = DateTime.now();
      await _logConfigFetch('GET api/mobile/config/public', -1, error: e);
      return _public;
    }
  }

  Future<bool> refreshFromServer({bool force = false}) async {
    await loadCached();
    final token = await Services().getToken();
    if (token.trim().isEmpty) {
      await _logConfigFetch('GET api/mobile/config', 0, error: 'no token');
      return false;
    }

    if (!force) {
      final at = _lastAuthRefreshAt;
      if (at != null &&
          DateTime.now().difference(at) < _authRefreshDebounce) {
        return true;
      }
    }

    try {
      final res = await AppApiClient.instance.get(
        'api/mobile/config',
        headers: {'Authorization': 'Bearer $token'},
        timeout: AppApiClient.authGetTimeout,
      );
      await _logConfigFetch('GET api/mobile/config', res.statusCode);
      if (res.statusCode != 200) {
        return false;
      }
      final body = json.decode(res.body);
      if (body is! Map || body['fnsuccess']?.toString() != 'true') {
        await _logConfigFetch(
          'GET api/mobile/config',
          res.statusCode,
          error: 'fnsuccess not true',
        );
        return false;
      }
      _current = MobileRemoteConfig.fromJson(Map<String, dynamic>.from(body));
      _loadedFromDisk = true;
      _lastAuthRefreshAt = DateTime.now();
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_prefsKey, json.encode(_persistableConfigJson()));
      notifyListeners();
      return true;
    } catch (e) {
      _lastAuthRefreshAt = DateTime.now();
      await _logConfigFetch('GET api/mobile/config', -1, error: e);
      return false;
    }
  }

  /// Persist flags/requirements but not live scan-missing — กันแบนเนอร์ค้างหลังสแกนแล้ว.
  Map<String, dynamic> _persistableConfigJson() {
    final jsonMap = _current.toJson();
    final prereq = _current.departurePrerequisites;
    jsonMap['departure_prerequisites'] = <String, dynamic>{
      'can_depart': true,
      'missing': <dynamic>[],
      'requirements': prereq.requirements.toJson(),
    };
    return jsonMap;
  }

  /// หลังสแกนสำเร็จ — ลบรายการที่ขาดในเครื่องทันที ไม่รอ config รอบใหม่
  void markDepartureItemsSatisfied(Iterable<String> codes) {
    final wanted = codes.where((c) => c.trim().isNotEmpty).toSet();
    if (wanted.isEmpty) {
      return;
    }
    final prereq = _current.departurePrerequisites;
    final missing = prereq.missing
        .where((item) => !wanted.contains(item.code))
        .toList(growable: false);
    if (missing.length == prereq.missing.length) {
      return;
    }
    _current = MobileRemoteConfig(
      configVersion: _current.configVersion,
      flags: _current.flags,
      features: _current.features,
      messages: _current.messages,
      userOverrides: _current.userOverrides,
      homeLayout: _current.homeLayout,
      departurePrerequisites: MobileDeparturePrerequisites(
        canDepart: missing.isEmpty,
        missing: missing,
        requirements: prereq.requirements,
      ),
      signModes: _current.signModes,
    );
    notifyListeners();
  }

  /// Clears authenticated config only (keeps pre-login public config).
  Future<void> clearAuthConfig() async {
    _current = MobileRemoteConfig.defaults();
    _loadedFromDisk = false;
    _lastAuthRefreshAt = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_prefsKey);
    notifyListeners();
  }

  Future<void> clearCache() async {
    await clearAuthConfig();
    _public = MobilePublicConfig.defaults();
    _publicLoadedFromDisk = false;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_publicPrefsKey);
    notifyListeners();
  }

  Future<void> _logConfigFetch(
    String label,
    int statusCode, {
    Object? error,
  }) async {
    // Transport/DNS/offline stays info — still uploaded, but not Warning spam.
    final level = statusCode == 200 ||
            (error != null && MobileApiRetry.isTransportFailure(error))
        ? 'I'
        : 'W';
    var msg = '$label → $statusCode';
    if (error != null) {
      msg = '$msg ($error)';
    }
    if (statusCode == 200 && label.contains('/config') && !label.contains('public')) {
      final cfg = _current;
      msg =
          '$msg banner=${cfg.flags.showEnvironmentBanner} demo=${cfg.flags.demoModeActive}';
    }
    unawaited(AppFileLogger.instance.log(msg, level: level));
  }
}
