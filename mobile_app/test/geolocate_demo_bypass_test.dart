import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

void main() {
  setUp(() {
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
          showEnvironmentBanner: false,
          bypassGps: true,
          bypassProximity: true,
          allowOutsideFactoryCheckin: true,
          showAllStartWorkFactories: false,
          bypassCheckinGate: true,
          bypassBacklogGate: true,
          bypassScheduledDueGate: true,
          bypassWorkRouteScope: true,
          bypassHardwareScan: true,
          bypassManualWeight: true,
          bypassDeparturePrereqs: true,
          bypassTankQr: true,
          forceSignModesNone: true,
          bypassEndDayEquipment: true,
          requireEquipmentReturnBeforeEndDay: false,
          blockTodayWhenBacklogPending: false,
          blockTodayWhenScheduledDuePending: false,
          skipHospitalTankQrCheck: true,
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
  });

  test('demoBangkokPosition is in Bangkok range', () {
    final p = GeoLocateServices.demoBangkokPosition();
    expect(p.latitude, closeTo(13.7563, 0.001));
    expect(p.longitude, closeTo(100.5018, 0.001));
  });

  test('resolveUserLocation uses demo fix when GPS bypass on', () async {
    expect(MobileAppPolicy.bypassGps(), isTrue);
    expect(MobileAppPolicy.useSimulatedGpsLocation(), isTrue);
    final pos = await GeoLocateServices().resolveUserLocation();
    expect(pos.latitude, closeTo(13.7563, 0.001));
  });

  test('demoModeActive alone bypasses GPS and uses simulated location', () {
    final base = MobileConfigService.instance.config;
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 2,
        flags: MobileRemoteConfigFlags(
          demoModeActive: true,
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
          requireEquipmentReturnBeforeEndDay: false,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
          showCheckinPrepareFactorySelector: true,
          clientLoggingEnabled: true,
        ),
        features: base.features,
        messages: base.messages,
        userOverrides: base.userOverrides,
        homeLayout: base.homeLayout,
        departurePrerequisites: base.departurePrerequisites,
        signModes: base.signModes,
      ),
    );
    expect(MobileAppPolicy.isDemoModeActive(), isTrue);
    expect(MobileAppPolicy.bypassGps(), isTrue);
    expect(MobileAppPolicy.useSimulatedGpsLocation(), isTrue);
  });
}
