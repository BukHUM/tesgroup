import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/cache/hospital_list_cache.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/home/home1.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/services/mobile_master_sync_service.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/services.dart';

/// Clears bearer token, profile, and per-user mobile caches after logout.
Future<void> clearLocalAuthSession({String? userKey}) async {
  DriverLocationTrackService.instance.stop();
  final sv = Services();
  sv.showLoading = false;
  await sv.revokeAuthTokenOnServer();
  await MobileConfigService.instance.clearAuthConfig();
  await sv.setGlobalVariable(sv.keyUserProfile, '');
  await sv.setGlobalVariable(sv.keyToken, '');
  await sv.setGlobalVariable(sv.keyLogIdentity, '');

  final trimmedKey = userKey?.trim() ?? '';
  if (trimmedKey.isNotEmpty) {
    await CheckInPrepareSessionCache.clear(userKey: trimmedKey);
    await HospitalListCache.dropLegacySharedCaches(userKey: trimmedKey);
    await HomeStatsCache.instance.clear(userKey: trimmedKey);
  }
}

/// Whether an HTTP status means the mobile session is no longer valid.
bool isUnauthorizedHttpStatus(dynamic statusCode) {
  final code = statusCode?.toString() ?? '';
  return code == '401' || code == '419';
}

/// Parses cached auth payload (`LocalUserProfile`) from login or token restore.
Map<String, dynamic>? loginParseCachedAuthBody(String raw) {
  if (raw.trim().isEmpty) return null;
  try {
    final decoded = json.decode(raw);
    if (decoded is! Map) return null;
    final map = Map<String, dynamic>.from(decoded);
    if (map.containsKey('body') && map['fnsuccess'] == null) {
      final inner = json.decode(map['body'].toString());
      if (inner is Map) {
        return Map<String, dynamic>.from(inner);
      }
      return null;
    }
    return map;
  } catch (_) {
    return null;
  }
}

Map<String, dynamic>? loginUserinfoFromAuthBody(Map<String, dynamic> body) {
  if (body['fnsuccess']?.toString() != 'true') return null;
  final users = body['user'];
  if (users is! List || users.isEmpty) return null;
  final first = users.first;
  if (first is Map) return Map<String, dynamic>.from(first);
  return null;
}

/// โปรไฟล์ล่าสุดจาก cache หลัง [loginRefreshSessionInBackground].
Future<Map<String, dynamic>?> loginLoadCachedUserinfo() async {
  final cached = await Services().getGlobalVariable(Services().keyUserProfile);
  final body = loginParseCachedAuthBody(cached);
  if (body == null) return null;
  return loginUserinfoFromAuthBody(body);
}

Future<void> loginPersistAuthBody(Map<String, dynamic> body) async {
  await MobileMasterSyncService.instance.applyAuthPayload(body);
  final userinfo = loginUserinfoFromAuthBody(body);
  if (userinfo == null) return;
  final sv = Services();
  await sv.setGlobalVariable(
    sv.keyLogIdentity,
    (userinfo['uname'] ?? '').toString(),
  );
  await sv.setGlobalVariable(sv.keyUserProfile, json.encode(body));
}

Future<void> loginClearPerUserCaches(Map<String, dynamic> userinfo) async {
  final cacheKey = MobileCacheUserKey.fromUserinfo(userinfo);
  await HospitalListCache.dropLegacySharedCaches(userKey: cacheKey);
  await HomeStatsCache.instance.clear(userKey: cacheKey);
  await MobileConfigService.instance.clearAuthConfig();
  await MobileConfigService.instance.loadCached();
}

/// Navigates to [MyHome]. When [reuseGps] is true, skips dialog if GPS was OK moments ago.
Future<bool> loginNavigateToHome(
  BuildContext context,
  Map<String, dynamic> userinfo, {
  bool reuseGps = false,
  bool clearPerUserCaches = false,
  bool deferHeavyPrep = false,
}) async {
  if (!context.mounted) return false;

  if (clearPerUserCaches && !deferHeavyPrep) {
    await loginClearPerUserCaches(userinfo);
  }

  await MobileConfigService.instance.loadCached();

  if (!context.mounted) return false;
  final route = MaterialPageRoute(
    builder: (BuildContext context) => MyHome(userinfo: userinfo),
  );
  Navigator.of(context).pushAndRemoveUntil(
    route,
    (Route<dynamic> route) => false,
  );
  unawaited(
    MobileMasterSyncService.instance.syncFromServerIfStale(context),
  );
  return true;
}

/// Token + cached profile → Home without waiting on [getUserLogin].
Future<bool> loginTryFastRestore(BuildContext context) async {
  final sv = Services();
  final token = await sv.getGlobalVariable(sv.keyToken);
  if (token.trim().isEmpty) return false;
  if (!context.mounted) return false;

  final cached = await sv.getGlobalVariable(sv.keyUserProfile);
  final body = loginParseCachedAuthBody(cached);
  if (body == null) return false;
  final userinfo = loginUserinfoFromAuthBody(body);
  if (userinfo == null) return false;

  await MobileConfigService.instance.loadCached();
  if (!context.mounted) return false;

  await MobileMasterSyncService.instance.applyAuthPayload(body);
  return loginNavigateToHome(context, userinfo, reuseGps: true);
}

/// Validates token and refreshes profile/master in the background.
Future<void> loginRefreshSessionInBackground([BuildContext? context]) async {
  final ctx = appRootNavigatorKey.currentContext ?? context;
  if (ctx == null || !ctx.mounted) return;
  final sv = Services();
  sv.showLoading = false;
  try {
    final res = await sv.accessAuthToken(ctx);
    if (!ctx.mounted) return;
    if (res == null) return;
    if (res['statusCode'].toString() != '200') return;
    final body = json.decode(res['body'].toString());
    if (body is! Map || body['fnsuccess']?.toString() != 'true') return;
    await loginPersistAuthBody(Map<String, dynamic>.from(body));
  } catch (e, st) {
    assert(() {
      debugPrint('loginRefreshSessionInBackground: $e\n$st');
      return true;
    }());
  }
  if (!ctx.mounted) return;
  unawaited(loginSendEnterDataManual(ctx));
}

Future<bool> loginSendEnterDataManual(BuildContext context) async {
  var succ = false;
  final sv1 = Services();
  sv1.showLoading = false;
  final datas = await sv1.getGlobalVariable(sv1.keyManualAddQRCODE);
  if (!context.mounted) return false;
  if (datas == '') return true;

  final sv = Services();
  sv.showLoading = false;
  sv.apiUrl = 'api/localstorage/data/save';
  try {
    final res = await sv.postData({'data': datas}, context, null);
    if (!context.mounted) return false;
    succ = true;
    if (res['statusCode'] == 200) {
      final body = json.decode(res['body'].toString());
      if (body['fnsuccess'] == 'true') {
        await Services().setGlobalVariable(sv1.keyManualAddQRCODE, '');
      }
    }
  } catch (_) {
    succ = true;
  }
  return succ;
}
