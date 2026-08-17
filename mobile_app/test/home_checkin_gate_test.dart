import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';

void main() {
  tearDown(() {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig.defaults(),
    );
  });

  group('homeNeedsCheckIn', () {
    test('uses server needs_checkin_gate when present', () {
      expect(
        homeNeedsCheckIn({'needs_checkin_gate': 0, 'checkin_diff_hh': '99'}),
        isFalse,
      );
      // พนักงานขับรถ/เก็บขน — server บังคับล็อก
      expect(
        homeNeedsCheckIn({
          'needs_checkin_gate': 1,
          'requires_trip_checkin_gate': 1,
          'checkin_diff_hh': '0',
        }),
        isTrue,
      );
      // ตำแหน่งอื่น — ไม่บังคับล็อกจาก server flag อย่างเดียว
      expect(
        homeNeedsCheckIn({
          'needs_checkin_gate': 1,
          'requires_trip_checkin_gate': 0,
          'checkin_diff_hh': '0',
        }),
        isFalse,
      );
    });

    test('server needs_checkin_gate locks even when demo bypass is on', () {
      MobileConfigService.instance.replaceConfigForTesting(
        MobileRemoteConfig(
          configVersion: 1,
          flags: const MobileRemoteConfigFlags(
            demoModeActive: true,
            maintenanceEnabled: false,
            requireGps: true,
            hospitalCheckinRadiusKm: 1,
            factoryCheckinRadiusKm: 1,
            checkinStaleHours: 15,
            checkinGateMode: 'last_active_hours',
            showEnvironmentBanner: true,
            bypassGps: true,
            bypassProximity: true,
            allowOutsideFactoryCheckin: false,
            showAllStartWorkFactories: false,
            bypassCheckinGate: true,
            bypassBacklogGate: false,
            bypassScheduledDueGate: false,
            bypassWorkRouteScope: false,
            blockTodayWhenBacklogPending: true,
            blockTodayWhenScheduledDuePending: true,
            skipHospitalTankQrCheck: false,
            requireEquipmentReturnBeforeEndDay: false,
            showCheckinPrepareFactorySelector: true,
            clientLoggingEnabled: true,
          ),
          features: MobileRemoteConfigFeatures.defaults(),
          messages: MobileRemoteConfigMessages.defaults(),
          userOverrides: MobileRemoteConfigUserOverrides.defaults(),
          homeLayout: MobileHomeLayout.defaults(),
          departurePrerequisites: MobileDeparturePrerequisites.defaults(),
          signModes: MobileSignModes.defaults(),
        ),
      );

      expect(
        homeNeedsCheckIn({
          'needs_checkin_gate': 1,
          'requires_trip_checkin_gate': 1,
          'checkin_diff_hh': '0',
        }),
        isTrue,
      );
      // Admin / ตำแหน่งอื่นใน Demo — ไม่บังคับล็อกหลังคืนอุปกรณ์
      expect(
        homeNeedsCheckIn({
          'needs_checkin_gate': 1,
          'requires_trip_checkin_gate': 0,
          'checkin_diff_hh': '0',
        }),
        isFalse,
      );
      expect(
        homeNeedsCheckIn({'needs_checkin_gate': 0, 'checkin_diff_hh': '0'}),
        isFalse,
      );
    });

    test('factory ops user skips gate when setting is off', () {
      MobileConfigService.instance.replaceConfigForTesting(
        MobileRemoteConfig(
          configVersion: 1,
          flags: const MobileRemoteConfigFlags(
            demoModeActive: false,
            maintenanceEnabled: false,
            requireGps: true,
            hospitalCheckinRadiusKm: 1,
            factoryCheckinRadiusKm: 1,
            checkinStaleHours: 15,
            checkinGateMode: 'last_active_hours',
            showEnvironmentBanner: false,
            bypassGps: false,
            bypassProximity: false,
            allowOutsideFactoryCheckin: false,
            showAllStartWorkFactories: false,
            bypassCheckinGate: false,
            bypassBacklogGate: false,
            bypassScheduledDueGate: false,
            bypassWorkRouteScope: false,
            blockTodayWhenBacklogPending: true,
            blockTodayWhenScheduledDuePending: true,
            skipHospitalTankQrCheck: false,
            requireEquipmentReturnBeforeEndDay: false,
            showCheckinPrepareFactorySelector: true,
            clientLoggingEnabled: true,
          ),
          features: MobileRemoteConfigFeatures.defaults(),
          messages: MobileRemoteConfigMessages.defaults(),
          userOverrides: MobileRemoteConfigUserOverrides.defaults(),
          homeLayout: MobileHomeLayout(
            code: 'default',
            name: 'test',
            widgets: const ['menu_tiles'],
            menus: const {
              'collection': true,
              'factory': false,
              'factory_visit': true,
              'checkin_prepare': false,
              'tank_change': false,
              'first_weight': false,
              'end_of_day': false,
            },
          ),
          departurePrerequisites: MobileDeparturePrerequisites.defaults(),
          signModes: MobileSignModes.defaults(),
        ),
      );

      expect(
        homeNeedsCheckIn({
          'is_factory_ops_user': 1,
          'needs_checkin_gate': 1,
        }),
        isFalse,
      );
    });

    test('banner copy uses profile diff and stale hours', () {
      MobileConfigService.instance.replaceConfigForTesting(
        MobileRemoteConfig.defaults(),
      );
      final detail = homeCheckinGateBannerDetail(
        userinfo: {
          'checkin_diff_hh': '6',
          'checkin_stale_hours': 4,
          'checkin_gate_mode': 'last_active_hours',
        },
      );
      expect(detail, contains('6 ชม.'));
      expect(detail, contains('4 ชม.'));
      expect(detail, isNot(contains('15 ชม.')));
    });

    test('first_checkin_today mode uses last_emp_checkin_date fallback', () {
      MobileConfigService.instance.replaceConfigForTesting(
        MobileRemoteConfig(
          configVersion: 1,
          flags: const MobileRemoteConfigFlags(
            demoModeActive: false,
            maintenanceEnabled: false,
            requireGps: true,
            hospitalCheckinRadiusKm: 1,
            factoryCheckinRadiusKm: 1,
            checkinStaleHours: 15,
            checkinGateMode: 'first_checkin_today',
            factoryOpsRequireEmployeeCheckin: false,
            showEnvironmentBanner: false,
            bypassGps: false,
            bypassProximity: false,
            allowOutsideFactoryCheckin: false,
            showAllStartWorkFactories: false,
            bypassCheckinGate: false,
            bypassBacklogGate: false,
            bypassScheduledDueGate: false,
            bypassWorkRouteScope: false,
            blockTodayWhenBacklogPending: true,
            blockTodayWhenScheduledDuePending: true,
            skipHospitalTankQrCheck: false,
            requireEquipmentReturnBeforeEndDay: false,
            showCheckinPrepareFactorySelector: true,
            clientLoggingEnabled: true,
          ),
          features: MobileRemoteConfigFeatures.defaults(),
          messages: MobileRemoteConfigMessages.defaults(),
          userOverrides: MobileRemoteConfigUserOverrides.defaults(),
          homeLayout: MobileHomeLayout.defaults(),
          departurePrerequisites: MobileDeparturePrerequisites.defaults(),
          signModes: MobileSignModes.defaults(),
        ),
      );

      expect(
        homeNeedsCheckIn({
          'last_emp_checkin_date': '1999-01-01',
          'checkin_diff_hh': '1',
        }),
        isTrue,
      );
    });
  });

  group('resolveCheckInAfterPop', () {
    test('null keeps previous gate', () {
      expect(resolveCheckInAfterPop(null, true), isTrue);
      expect(resolveCheckInAfterPop(null, false), isFalse);
    });

    test('bool result overrides', () {
      expect(resolveCheckInAfterPop(false, true), isFalse);
      expect(resolveCheckInAfterPop(true, false), isTrue);
    });

    test('go_collection clears gate', () {
      expect(
        resolveCheckInAfterPop(kCheckInPrepareGoCollection, true),
        isFalse,
      );
    });
  });

  group('resolveCheckInGateFromProfile', () {
    test('local clearance wins over stale profile', () {
      expect(resolveCheckInGateFromProfile(true, true), isFalse);
    });

    test('profile applies when not cleared locally', () {
      expect(resolveCheckInGateFromProfile(false, true), isTrue);
      expect(resolveCheckInGateFromProfile(false, false), isFalse);
    });
  });
}
