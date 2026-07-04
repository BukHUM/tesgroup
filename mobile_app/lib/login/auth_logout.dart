import 'package:flutter/material.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';

/// Full logout: revoke token, clear caches, return to login (no auto-restore).
Future<void> performAppLogout(
  BuildContext context, {
  dynamic userinfo,
  String? cacheUserKey,
}) async {
  final cacheKey = cacheUserKey?.trim().isNotEmpty == true
      ? cacheUserKey!.trim()
      : MobileCacheUserKey.fromUserinfo(userinfo);
  await clearLocalAuthSession(userKey: cacheKey);
  await MobileConfigService.instance.refreshPublicFromServer();
  if (!context.mounted) return;
  Navigator.of(context).pushAndRemoveUntil(
    MaterialPageRoute(builder: (_) => const Login(skipAutoImeiLogin: true)),
    (Route<dynamic> route) => false,
  );
}

/// When API returns 401/419, clear session and send user back to login.
Future<void> handleUnauthorizedApiResponse(
  BuildContext context,
  dynamic statusCode, {
  dynamic userinfo,
  String? cacheUserKey,
}) async {
  if (!isUnauthorizedHttpStatus(statusCode)) return;
  await performAppLogout(
    context,
    userinfo: userinfo,
    cacheUserKey: cacheUserKey,
  );
}
