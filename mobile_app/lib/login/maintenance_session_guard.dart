import 'dart:async';
import 'dart:convert';

import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/login/auth_logout.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';

/// Forces logout when backend maintenance mode is active for a signed-in user.
class MaintenanceSessionGuard {
  MaintenanceSessionGuard._();

  static bool _logoutInProgress = false;

  static bool transportIndicatesMaintenance(Map<String, dynamic> transport) {
    final status = transport['statusCode']?.toString() ?? '';
    if (status != '503') {
      return false;
    }
    final body = transport['body']?.toString() ?? '';
    if (body.isEmpty) {
      return false;
    }
    try {
      final decoded = json.decode(body);
      if (decoded is Map) {
        return envelopeIndicatesMaintenance(
          MobileApiEnvelope.fromTransportResult(transport),
        );
      }
    } catch (_) {}
    return false;
  }

  static bool envelopeIndicatesMaintenance(MobileApiEnvelope envelope) {
    final code = envelope.raw['code']?.toString().trim().toLowerCase();
    if (code == 'maintenance') {
      return true;
    }
    return envelope.httpStatus == 503 &&
        envelope.raw['fnsuccess']?.toString().toLowerCase() == 'false' &&
        MobileAppPolicy.isMaintenanceMode();
  }

  /// Refresh remote config then logout if maintenance is on.
  static Future<void> enforceIfNeeded({String? apiMessage}) async {
    if (_logoutInProgress) {
      return;
    }

    final token = await Services().getToken();
    if (token.trim().isEmpty) {
      return;
    }

    await MobileConfigService.instance.refreshPublicFromServer();
    await MobileConfigService.instance.refreshFromServer(force: true);

    if (!MobileAppPolicy.isMaintenanceMode()) {
      return;
    }

    await _logout(apiMessage);
  }

  static Future<void> handleApiTransport(Map<String, dynamic> transport) async {
    if (!transportIndicatesMaintenance(transport)) {
      return;
    }
    final envelope = MobileApiEnvelope.fromTransportResult(transport);
    await enforceIfNeeded(apiMessage: envelope.userMessage);
  }

  static Future<void> _logout(String? apiMessage) async {
    if (_logoutInProgress) {
      return;
    }
    _logoutInProgress = true;
    try {
      final ctx = appRootNavigatorKey.currentContext;
      if (ctx == null || !ctx.mounted) {
        return;
      }
      final message = (apiMessage?.trim().isNotEmpty == true)
          ? apiMessage!.trim()
          : MobileAppPolicy.maintenanceMessage();
      if (message.isNotEmpty) {
        Services().flushBarAlert(
          ctx,
          'ปิดปรับปรุงระบบ',
          message,
          8,
          true,
        );
        await Future<void>.delayed(const Duration(milliseconds: 400));
      }
      if (!ctx.mounted) {
        return;
      }
      await performAppLogout(ctx);
    } finally {
      _logoutInProgress = false;
    }
  }
}
