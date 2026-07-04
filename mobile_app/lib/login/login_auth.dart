import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/services.dart';

/// Maps API login errors to Thai messages for the login form.
String loginFailureMessage(dynamic res) {
  final code = res['statusCode'];
  if (code == 408 || code == -1) {
    return '* เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบอินเทอร์เน็ตหรือว่า Laravel เปิดที่ ${ApiConfig.normalizedRoot()}';
  }
  if (code.toString() == 'AppVersion') {
    return '* เวอร์ชันแอปไม่ตรงกับเซิร์ฟเวอร์ โปรดอัปเดตแอป';
  }

  final raw = res['body']?.toString() ?? '';
  if (raw.isEmpty) {
    return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง (HTTP $code)';
  }

  try {
    final body = json.decode(raw);
    if (body is Map) {
      final serverMsg = body['message']?.toString().trim() ?? '';
      if (serverMsg.contains('ไม่ได้รับอนุญาต')) {
        return '* $serverMsg';
      }
      if (serverMsg.contains('inactive')) {
        return '* บัญชีถูกปิดใช้งาน โปรดติดต่อผู้ดูแลระบบ';
      }
      if (serverMsg.contains('User not found') ||
          serverMsg.contains('Invalid password')) {
        return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง';
      }
      if (serverMsg.isNotEmpty) {
        return '* $serverMsg';
      }
      if (body['fnsuccess']?.toString() == 'false') {
        return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง';
      }
    }
  } catch (_) {
    if (raw.contains('ไม่ได้รับอนุญาต')) {
      return '* บัญชีนี้ไม่ได้รับอนุญาตให้เข้าสู่ระบบผ่านแอปมือถือ';
    }
  }

  return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง';
}

Future<bool> loginSaveTokenAndNavigate(
  BuildContext context,
  dynamic res, {
  required void Function(String message) onAlert,
  required VoidCallback onPasswordCleared,
}) async {
  final body = json.decode(res['body'].toString());
  if (body['fnsuccess'].toString() != 'true') {
    if (context.mounted) {
      onAlert(
        '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง ${body['message'] != null ? '[${body['message']}]' : ''}',
      );
    }
    onPasswordCleared();
    return false;
  }

  final users = body['user'];
  if (users is! List || users.isEmpty) {
    if (context.mounted) {
      onAlert('* เข้าสู่ระบบแล้วแต่ไม่พบข้อมูลผู้ใช้ โปรดติดต่อผู้ดูแลระบบ');
    }
    return false;
  }

  final sv = Services();
  sv.showLoading = false;
  final bodyMap = Map<String, dynamic>.from(body as Map);
  final userinfo = Map<String, dynamic>.from(users[0] as Map);
  final tokenMap = <String, dynamic>{
    'tes_token': body['tes_token'],
    'secret': body['secret'],
  };
  final orig = body['original_token'];
  if (orig != null && orig.toString().trim().isNotEmpty) {
    tokenMap['original_token'] = orig.toString();
  }
  await sv.setGlobalVariable(sv.keyToken, json.encode(tokenMap));
  await _awaitBearerTokenReady(sv);

  if (!context.mounted) return false;
  Services().loadingService(context).hide();

  final navigated = await loginNavigateToHome(
    context,
    userinfo,
    clearPerUserCaches: true,
    deferHeavyPrep: true,
  );
  if (!navigated) return false;

  unawaited(_finishLoginSessionInBackground(bodyMap, userinfo));
  return true;
}

/// Encrypted storage may lag one frame behind write on some devices.
Future<void> _awaitBearerTokenReady(Services sv) async {
  for (var attempt = 0; attempt < 8; attempt++) {
    final bearer = await sv.getToken();
    if (bearer.trim().isNotEmpty) return;
    await Future<void>.delayed(const Duration(milliseconds: 40));
  }
}

Future<void> _finishLoginSessionInBackground(
  Map<String, dynamic> bodyMap,
  Map<String, dynamic> userinfo,
) async {
  await loginPersistAuthBody(bodyMap);
  await loginClearPerUserCaches(userinfo);
  await MobileConfigService.instance.refreshFromServer(force: true);
  final ctx = appRootNavigatorKey.currentContext;
  if (ctx != null && ctx.mounted) {
    unawaited(loginSendEnterDataManual(ctx));
  }
}

Future<void> loginFinishTokenRestore(
  BuildContext context,
  dynamic body,
) async {
  final bodyMap = Map<String, dynamic>.from(body as Map);
  await loginPersistAuthBody(bodyMap);
  final userinfo = loginUserinfoFromAuthBody(bodyMap);
  if (userinfo == null) return;
  if (!context.mounted) return;
  unawaited(MobileConfigService.instance.refreshFromServer(force: true));
  unawaited(loginSendEnterDataManual(context));
  await loginNavigateToHome(context, userinfo, reuseGps: true);
}
