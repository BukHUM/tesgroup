import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

void main() {
  group('MobileRemoteConfig', () {
    test('fromJson parses flags and overrides', () {
      final cfg = MobileRemoteConfig.fromJson({
        'config_version': 2,
        'flags': {
          'demo_mode_active': true,
          'require_gps': false,
          'hospital_checkin_radius_km': 2.5,
          'checkin_stale_hours': 20,
          'show_environment_banner': true,
          'bypass_gps': true,
          'bypass_proximity': true,
          'bypass_checkin_gate': false,
          'bypass_work_route_scope': true,
        },
        'messages': {
          'environment_banner': 'Staging',
        },
        'user_overrides': {
          'effective_demo': true,
          'training_mode': true,
          'mobile_super_user': false,
        },
        'features': {
          'menu_collection': true,
          'menu_factory': false,
          'menu_checkin_prepare': true,
          'menu_tank_change': true,
          'menu_first_weight': false,
          'home_employee_profile': false,
        },
      });

      expect(cfg.configVersion, 2);
      expect(cfg.flags.hospitalCheckinRadiusKm, 2.5);
      expect(cfg.flags.checkinStaleHours, 20);
      expect(cfg.features.menuFactory, isFalse);
      expect(cfg.features.homeEmployeeProfile, isFalse);
      expect(cfg.userOverrides.trainingMode, isTrue);
      expect(cfg.userOverrides.canResolveBacklog, isFalse);
      expect(cfg.shouldShowBanner, isTrue);
      expect(cfg.bannerText, 'Staging');
    });

    test('banner hidden when show_environment_banner is false', () {
      final cfg = MobileRemoteConfig.fromJson({
        'config_version': 1,
        'flags': {
          'demo_mode_active': true,
          'show_environment_banner': false,
        },
        'messages': {
          'environment_banner': 'โหมดทดสอบ',
        },
        'user_overrides': {
          'effective_demo': true,
          'training_mode': false,
          'mobile_super_user': true,
        },
      });

      expect(cfg.shouldShowBanner, isFalse);
      expect(cfg.bannerText, isEmpty);
    });

    test('show_checkin_prepare_factory_selector defaults true', () {
      final cfg = MobileRemoteConfig.fromJson({
        'config_version': 1,
        'flags': <String, dynamic>{},
      });

      expect(cfg.flags.showCheckinPrepareFactorySelector, isTrue);
    });

    test('show_checkin_prepare_factory_selector parses false', () {
      final cfg = MobileRemoteConfig.fromJson({
        'config_version': 1,
        'flags': {
          'show_checkin_prepare_factory_selector': false,
        },
      });

      expect(cfg.flags.showCheckinPrepareFactorySelector, isFalse);
    });
  });

  group('MobileAppPolicy defaults without loaded config', () {
    test('training mode user bypasses gates', () {
      final user = {'mobile_training_mode': 1};
      expect(MobileAppPolicy.shouldEnforceGps(user), isFalse);
      expect(MobileAppPolicy.bypassProximity(user), isTrue);
      expect(MobileAppPolicy.effectiveDemo(user), isTrue);
      expect(MobileAppPolicy.bypassHardwareScan(user), isTrue);
      expect(MobileAppPolicy.useManualWeightEntry(user), isTrue);
    });

    test('regular user requires gps by default', () {
      final user = {'mobile_super_user': 0};
      expect(MobileAppPolicy.shouldEnforceGps(user), isTrue);
      expect(MobileAppPolicy.bypassProximity(user), isFalse);
    });

    test('admin bypasses gps and checkin gate but not proximity or scope without config', () {
      final user = {'mobile_super_user': 1};
      expect(MobileAppPolicy.shouldEnforceGps(user), isFalse);
      expect(MobileAppPolicy.bypassCheckinGate(user), isTrue);
      expect(MobileAppPolicy.bypassBacklogGate(user), isTrue);
      expect(MobileAppPolicy.enforceBacklogGate(user), isFalse);
      expect(MobileAppPolicy.bypassProximity(user), isFalse);
      expect(MobileAppPolicy.bypassWorkRouteScope(user), isFalse);
    });
  });

  test('parses allow_outside_hospital_checkin flag', () {
    final cfg = MobileRemoteConfig.fromJson({
      'config_version': 1,
      'flags': {
        'allow_outside_hospital_checkin': true,
        'hospital_checkin_radius_km': 0.2,
      },
    });
    expect(cfg.flags.allowOutsideHospitalCheckin, isTrue);
    expect(cfg.flags.hospitalCheckinRadiusKm, 0.2);
  });
}
