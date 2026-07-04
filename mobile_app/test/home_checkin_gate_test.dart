import 'package:flutter_test/flutter_test.dart';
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
      expect(
        homeNeedsCheckIn({'needs_checkin_gate': 1, 'checkin_diff_hh': '0'}),
        isTrue,
      );
    });

    test('banner copy explains scan requirement', () {
      expect(
        homeCheckinGateBannerTitle(),
        'กรุณาสแกนบัตรพนักงานเพื่อทำงานต่อ',
      );
      expect(homeCheckinGateBannerDetail(), isNotEmpty);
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
            requireEquipmentReturnBeforeEndDay: false,
            showCheckinPrepareFactorySelector: true,
          ),
          features: MobileRemoteConfigFeatures.defaults(),
          messages: MobileRemoteConfigMessages.defaults(),
          userOverrides: MobileRemoteConfigUserOverrides.defaults(),
          homeLayout: MobileHomeLayout.defaults(),
          departurePrerequisites: MobileDeparturePrerequisites.defaults(),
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
