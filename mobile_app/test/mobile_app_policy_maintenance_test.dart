import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_public_config.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

void main() {
  setUp(() {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig.defaults(),
    );
  });

  test('maintenance mode follows public config only', () {
    MobileConfigService.instance.replacePublicConfigForTesting(
      const MobilePublicConfig(
        maintenanceEnabled: false,
        maintenanceMessage: '',
        requireGps: true,
        loginEmergencyEnabled: true,
      ),
    );
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: const MobileRemoteConfigFlags(
          demoModeActive: false,
          maintenanceEnabled: true,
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
        messages: const MobileRemoteConfigMessages(
          maintenance: 'ปิดชั่วคราว',
          environmentBanner: '',
        ),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );

    expect(MobileAppPolicy.isMaintenanceMode(), isFalse);
    expect(MobileAppPolicy.maintenanceMessage(), isEmpty);
  });

  test('maintenance message empty when maintenance disabled', () {
    MobileConfigService.instance.replacePublicConfigForTesting(
      const MobilePublicConfig(
        maintenanceEnabled: false,
        maintenanceMessage: 'ข้อความเก่าค้าง',
        requireGps: true,
        loginEmergencyEnabled: true,
      ),
    );

    expect(MobileAppPolicy.isMaintenanceMode(), isFalse);
    expect(MobileAppPolicy.maintenanceMessage(), isEmpty);
  });

  test('showLoginEmergencyManual follows public config', () {
    MobileConfigService.instance.replacePublicConfigForTesting(
      const MobilePublicConfig(
        maintenanceEnabled: false,
        maintenanceMessage: '',
        requireGps: true,
        loginEmergencyEnabled: false,
      ),
    );

    expect(MobileAppPolicy.showLoginEmergencyManual(), isFalse);
    expect(MobileAppPolicy.showOfflinePendingQueue(), isFalse);
  });

  test('showOfflinePendingQueue follows login emergency flag', () {
    MobileConfigService.instance.replacePublicConfigForTesting(
      const MobilePublicConfig(
        maintenanceEnabled: false,
        maintenanceMessage: '',
        requireGps: true,
        loginEmergencyEnabled: true,
      ),
    );

    expect(MobileAppPolicy.showOfflinePendingQueue(), isTrue);
  });
}
