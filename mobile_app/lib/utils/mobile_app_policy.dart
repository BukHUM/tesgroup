import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';

/// Central policy for mobile gates (GPS, proximity, check-in, scope).
class MobileAppPolicy {
  MobileAppPolicy._();

  static bool isProfileSuper(dynamic userinfo) =>
      MobileSuperUser.isActive(userinfo);

  static bool isTrainingMode(dynamic userinfo) {
    final v = userinfo?['mobile_training_mode'];
    if (v == null) {
      return MobileConfigService.instance.config.userOverrides.trainingMode;
    }
    if (v is bool) return v;
    final s = v.toString().trim().toLowerCase();
    return s == '1' || s == 'true' || s == 'yes';
  }

  static bool _hasFullBypass(dynamic userinfo) =>
      isProfileSuper(userinfo) || isTrainingMode(userinfo);

  static bool _bypassFromConfig(String flagName, dynamic userinfo) {
    if (_hasFullBypass(userinfo)) {
      return true;
    }
    final flags = MobileConfigService.instance.config.flags;
    return switch (flagName) {
      'gps' => flags.bypassGps,
      'proximity' => flags.bypassProximity,
      'checkin_gate' => flags.bypassCheckinGate,
      'work_route_scope' => flags.bypassWorkRouteScope,
      _ => false,
    };
  }

  static bool bypassGps(dynamic userinfo) => _bypassFromConfig('gps', userinfo);

  static bool bypassProximity(dynamic userinfo) =>
      _bypassFromConfig('proximity', userinfo);

  static bool bypassCheckinGate(dynamic userinfo) =>
      _bypassFromConfig('checkin_gate', userinfo);

  static bool bypassWorkRouteScope(dynamic userinfo) =>
      _bypassFromConfig('work_route_scope', userinfo);

  /// Whether the app should block until GPS is enabled.
  static bool shouldEnforceGps(dynamic userinfo) {
    if (bypassGps(userinfo)) {
      return false;
    }
    return MobileConfigService.instance.config.flags.requireGps;
  }

  static double hospitalCheckinRadiusKm() =>
      MobileConfigService.instance.config.flags.hospitalCheckinRadiusKm;

  static int checkinStaleHours() =>
      MobileConfigService.instance.config.flags.checkinStaleHours;

  static bool effectiveDemo(dynamic userinfo) {
    if (_hasFullBypass(userinfo)) {
      return true;
    }
    return MobileConfigService.instance.config.userOverrides.effectiveDemo;
  }

  static bool isMaintenanceMode() =>
      MobileConfigService.instance.publicConfig.maintenanceEnabled ||
      MobileConfigService.instance.config.flags.maintenanceEnabled;

  static String maintenanceMessage() {
    final public = MobileConfigService.instance.publicConfig.maintenanceMessage
        .trim();
    if (public.isNotEmpty) {
      return public;
    }
    final auth = MobileConfigService.instance.config.messages.maintenance.trim();
    if (auth.isNotEmpty) {
      return auth;
    }
    return 'ระบบปิดปรับปรุงชั่วคราว กรุณาลองใหม่ภายหลัง';
  }

  static bool isMenuEnabled(String menuKey) {
    final features = MobileConfigService.instance.config.features;
    return switch (menuKey) {
      'collection' => features.menuCollection,
      'factory' => features.menuFactory,
      'checkin_prepare' => features.menuCheckinPrepare,
      'tank_change' => features.menuTankChange,
      'first_weight' => features.menuFirstWeight,
      _ => true,
    };
  }
}
