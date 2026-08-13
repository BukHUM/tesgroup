import 'dart:async';
import 'dart:convert';

import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/login/login_imei.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/app_version_info.dart';
import 'package:flutterapp/utils/token_secure_store.dart';
import 'package:geolocator/geolocator.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Keys must stay in sync with [Services.keyLogIdentity].
const String _prefLogIdentityKey = 'LocalLogIdentity';

/// Batched upload to Laravel `POST api/mobile/logs` (Sanctum). Does not use
/// [Services.postData] to avoid recursion when logging HTTP results.
class MobileServerLogSink {
  MobileServerLogSink._();
  static final MobileServerLogSink instance = MobileServerLogSink._();

  static const int _maxBatch = 25;
  static const int _maxQueue = 400;
  static const Duration _debounce = Duration(seconds: 3);

  final List<Map<String, dynamic>> _queue = [];
  Timer? _debounceTimer;
  bool _flushing = false;

  Map<String, dynamic>? _deviceCache;
  DateTime? _deviceCacheAt;
  Map<String, dynamic>? _locationCache;
  DateTime? _locationCacheAt;
  PackageInfo? _packageInfo;

  /// Fire-and-forget: local file log should run separately.
  void enqueue(
    String message, {
    String level = 'I',
    Map<String, dynamic>? extra,
  }) {
    if (!_clientLoggingEnabled()) {
      return;
    }
    var m = message;
    if (m.length > 8000) {
      m = '${m.substring(0, 8000)}…';
    }
    _queue.add({
      'level': _normalizeLevel(level),
      'message': m,
      'occurred_at': DateTime.now().toIso8601String(),
      if (extra != null && extra.isNotEmpty) 'extra': extra,
    });
    while (_queue.length > _maxQueue) {
      _queue.removeAt(0);
    }
    if (_queue.length >= _maxBatch) {
      unawaited(_flush());
      return;
    }
    _debounceTimer?.cancel();
    _debounceTimer = Timer(_debounce, () {
      _debounceTimer = null;
      unawaited(_flush());
    });
  }

  String _normalizeLevel(String l) {
    final u = l.toUpperCase();
    if (u == 'E' || u == 'ERROR') return 'error';
    if (u == 'W' || u == 'WARN' || u == 'WARNING') return 'warning';
    if (u == 'D' || u == 'DEBUG') return 'debug';
    return 'info';
  }

  /// ส่งคิว log ทันที (ใช้หลังเหตุการณ์สำคัญ เช่น ชั่งน้ำหนัก)
  Future<void> flushPending() async {
    _debounceTimer?.cancel();
    _debounceTimer = null;
    for (var i = 0; i < 20 && _queue.isNotEmpty; i++) {
      await _flush();
    }
  }

  bool _clientLoggingEnabled() {
    try {
      return MobileConfigService.instance.config.flags.clientLoggingEnabled;
    } catch (_) {
      return true;
    }
  }

  Future<String?> _bearerToken() async {
    final t = await TokenSecureStore.instance.readBearerPlain();
    if (t.isEmpty) return null;
    return t;
  }

  Future<Map<String, dynamic>> _deviceBlock() async {
    final now = DateTime.now();
    if (_deviceCache != null &&
        _deviceCacheAt != null &&
        now.difference(_deviceCacheAt!) < const Duration(hours: 1)) {
      return Map<String, dynamic>.from(_deviceCache!);
    }

    final plugin = DeviceInfoPlugin();
    Map<String, dynamic> map;

    if (kIsWeb) {
      final w = await plugin.webBrowserInfo;
      map = {
        'platform': 'web',
        'browser': w.browserName.name,
        'vendor': w.vendor,
        'user_agent': _short(w.userAgent, 240),
      };
    } else {
      switch (defaultTargetPlatform) {
        case TargetPlatform.android:
          final a = await plugin.androidInfo;
          map = {
            'platform': 'android',
            'brand': a.brand,
            'model': a.model,
            'manufacturer': a.manufacturer,
            'sdk_int': a.version.sdkInt,
            'release': a.version.release,
          };
          break;
        case TargetPlatform.iOS:
          final i = await plugin.iosInfo;
          map = {
            'platform': 'ios',
            'model': i.utsname.machine,
            'system_version': i.systemVersion,
            'name': i.name,
          };
          break;
        case TargetPlatform.windows:
          final win = await plugin.windowsInfo;
          map = {
            'platform': 'windows',
            'computer_name': win.computerName,
            'display_version': win.displayVersion,
          };
          break;
        default:
          map = {'platform': defaultTargetPlatform.name};
      }
      try {
        final identity = await readMobileDeviceIdentity();
        final id = identity?.deviceId.trim() ?? '';
        if (id.isNotEmpty) {
          map['device_id'] = id;
        }
      } catch (_) {}
    }

    _deviceCache = map;
    _deviceCacheAt = now;
    return Map<String, dynamic>.from(map);
  }

  String? _short(String? s, int max) {
    if (s == null) return null;
    if (s.length <= max) return s;
    return '${s.substring(0, max)}…';
  }

  Future<Map<String, dynamic>> _locationBlock() async {
    final now = DateTime.now();
    if (_locationCache != null &&
        _locationCacheAt != null &&
        now.difference(_locationCacheAt!) < const Duration(minutes: 10)) {
      return Map<String, dynamic>.from(_locationCache!);
    }

    Map<String, dynamic> block;
    try {
      if (kIsWeb) {
        block = {'available': false, 'reason': 'web_skip'};
      } else {
        final serviceEnabled = await Geolocator.isLocationServiceEnabled();
        if (!serviceEnabled) {
          block = {'available': false, 'reason': 'service_disabled'};
        } else {
          final permission = await Geolocator.checkPermission();
          if (permission == LocationPermission.denied ||
              permission == LocationPermission.deniedForever) {
            block = {'available': false, 'reason': 'permission_denied'};
          } else {
            final p = await Geolocator.getCurrentPosition(
              locationSettings: const LocationSettings(
                accuracy: LocationAccuracy.low,
                timeLimit: Duration(seconds: 8),
              ),
            );
            block = {
              'available': true,
              'lat': p.latitude,
              'lng': p.longitude,
              'accuracy_m': p.accuracy,
              'ts': DateTime.now().toIso8601String(),
            };
          }
        }
      }
    } catch (e) {
      block = {'available': false, 'reason': e.toString()};
    }

    _locationCache = block;
    _locationCacheAt = now;
    return Map<String, dynamic>.from(block);
  }

  Future<void> _flush() async {
    if (_flushing || _queue.isEmpty) return;
    final token = await _bearerToken();
    if (token == null || token.isEmpty) {
      return;
    }

    _flushing = true;
    try {
      final take = _queue.length > _maxBatch ? _maxBatch : _queue.length;
      final batch = List<Map<String, dynamic>>.from(_queue.sublist(0, take));
      _queue.removeRange(0, take);

      _packageInfo ??= await PackageInfo.fromPlatform();
      final prefs = await SharedPreferences.getInstance();
      final uname = prefs.getString(_prefLogIdentityKey) ?? '';

      final payload = <String, dynamic>{
        'events': batch,
        'client': <String, dynamic>{
          'app_version': AppVersionInfo.formatDisplayLabel(
            _packageInfo!.version,
            _packageInfo!.buildNumber,
          ),
          'app_build': _packageInfo!.buildNumber,
          'package_name': _packageInfo!.packageName,
          'uname': uname,
          'device': await _deviceBlock(),
          'location': await _locationBlock(),
        },
      };

      final res = await AppApiClient.instance.post(
        'api/mobile/logs',
        headers: {
          'Content-Type': 'application/json; charset=utf-8',
          'Authorization': 'Bearer $token',
        },
        body: json.encode(payload),
        timeout: const Duration(seconds: 25),
      );

      if (res.statusCode == 401 || res.statusCode == 419) {
        return;
      }
      if (res.statusCode != 200) {
        debugPrint('MobileServerLogSink: HTTP ${res.statusCode}');
      }
    } on TimeoutException {
      debugPrint('MobileServerLogSink: timeout');
    } catch (e) {
      debugPrint('MobileServerLogSink: $e');
    } finally {
      _flushing = false;
    }
  }
}
