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
  static bool _enforceInProgress = false;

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
        final code = decoded['code']?.toString().trim().toLowerCase();
        if (code == 'maintenance') {
          return true;
        }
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

  /// Refresh public config then logout if maintenance is on.
  ///
  /// When [confirmedByApi] is true (503 + `code: maintenance`), logout without
  /// waiting on a second round of authenticated config calls.
  static Future<void> enforceIfNeeded({
    String? apiMessage,
    bool confirmedByApi = false,
  }) async {
    if (_logoutInProgress || _enforceInProgress) {
      return;
    }

    final token = await Services().getToken();
    if (token.trim().isEmpty) {
      return;
    }

    _enforceInProgress = true;
    try {
      if (!MobileAppPolicy.isMaintenanceMode()) {
        await MobileConfigService.instance.refreshPublicFromServer(force: true);
      }

      if (!confirmedByApi && !MobileAppPolicy.isMaintenanceMode()) {
        return;
      }

      await _logout(apiMessage);
    } finally {
      _enforceInProgress = false;
    }
  }

  static Future<void> handleApiTransport(Map<String, dynamic> transport) async {
    if (!transportIndicatesMaintenance(transport)) {
      return;
    }
    await MobileConfigService.instance.applyMaintenanceHintFromTransport(
      transport,
    );
    final envelope = MobileApiEnvelope.fromTransportResult(transport);
    final apiMessage = envelope.raw['message']?.toString().trim();
    await enforceIfNeeded(
      apiMessage: apiMessage?.isNotEmpty == true ? apiMessage : null,
      confirmedByApi: true,
    );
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
