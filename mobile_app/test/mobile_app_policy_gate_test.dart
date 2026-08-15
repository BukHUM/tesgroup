import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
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
          bypassBacklogGate: false,
          bypassScheduledDueGate: false,
          bypassWorkRouteScope: true,
          requireEquipmentReturnBeforeEndDay: false,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
          showCheckinPrepareFactorySelector: true,
          clientLoggingEnabled: true,
          bypassHardwareScan: true,
          bypassManualWeight: true,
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

  test('demo mode bypasses all field gates including backlog', () {
    const user = {'mobile_super_user': 0};
    expect(MobileAppPolicy.isDemoModeActive(), isTrue);
    expect(MobileAppPolicy.bypassHospitalUnloadRequirement(user), isTrue);
    expect(MobileAppPolicy.enforceBacklogGate(user), isFalse);
    expect(MobileAppPolicy.enforceScheduledDueGate(user), isFalse);
    expect(MobileAppPolicy.bypassGps(user), isTrue);
    expect(MobileAppPolicy.bypassProximity(user), isTrue);
    expect(MobileAppPolicy.bypassHardwareScan(user), isTrue);
    expect(MobileAppPolicy.useManualWeightEntry(user), isTrue);
    expect(MobileAppPolicy.skipHospitalTankQrCheck(), isTrue);
    // Demo / ฝึกอบรมไม่ขยายรายการทุกสายงาน
    expect(MobileAppPolicy.bypassWorkRouteScope(user), isFalse);
  });

  test('demo mode keeps work route scope when remote flag is off', () {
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
          bypassBacklogGate: false,
          bypassScheduledDueGate: false,
          bypassWorkRouteScope: false,
          requireEquipmentReturnBeforeEndDay: false,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
          showCheckinPrepareFactorySelector: true,
          clientLoggingEnabled: true,
          bypassHardwareScan: true,
          bypassManualWeight: true,
        ),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );

    const user = {'mobile_super_user': 0};
    expect(MobileAppPolicy.isDemoModeActive(), isTrue);
    expect(MobileAppPolicy.bypassWorkRouteScope(user), isFalse);
    expect(MobileAppPolicy.bypassGps(user), isTrue);
  });

  test('per-user training mode never bypasses work route scope', () {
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
          bypassGps: true,
          bypassProximity: true,
          allowOutsideFactoryCheckin: true,
          showAllStartWorkFactories: false,
          bypassCheckinGate: true,
          bypassBacklogGate: true,
          bypassScheduledDueGate: true,
          bypassWorkRouteScope: true,
          requireEquipmentReturnBeforeEndDay: false,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
          showCheckinPrepareFactorySelector: true,
          clientLoggingEnabled: true,
          bypassHardwareScan: true,
          bypassManualWeight: true,
        ),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: const MobileRemoteConfigUserOverrides(
          trainingMode: true,
          effectiveDemo: true,
          mobileSuperUser: false,
          canResolveBacklog: false,
          allowOutsideFactoryCheckin: 'inherit',
          showAllStartWorkFactories: 'inherit',
        ),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );

    const user = {'mobile_super_user': 0, 'mobile_training_mode': 1};
    expect(MobileAppPolicy.isTrainingMode(user), isTrue);
    expect(MobileAppPolicy.bypassGps(user), isTrue);
    expect(MobileAppPolicy.bypassWorkRouteScope(user), isFalse);
  });

  test('without demo, bypass backlog disables only backlog gate', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 2,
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
          bypassBacklogGate: true,
          bypassScheduledDueGate: false,
          bypassWorkRouteScope: false,
          requireEquipmentReturnBeforeEndDay: false,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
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
    const user = {'mobile_super_user': 0};
    expect(MobileAppPolicy.bypassHospitalUnloadRequirement(user), isFalse);
    expect(MobileAppPolicy.enforceBacklogGate(user), isFalse);
    expect(MobileAppPolicy.enforceScheduledDueGate(user), isTrue);
  });

  test('factory_visit hidden when role layout disables it', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 3,
        flags: MobileRemoteConfigFlags.defaults(),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout(
          code: 'default',
          name: 'test',
          widgets: const ['menu_tiles'],
          menus: const {
            'collection': true,
            'factory': true,
            'factory_visit': false,
            'checkin_prepare': true,
            'end_of_day': true,
          },
        ),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );
    expect(MobileAppPolicy.isMenuEnabled('factory'), isTrue);
    expect(MobileAppPolicy.isMenuEnabled('factory_visit'), isFalse);
    expect(MobileAppPolicy.canResolveBacklog(null), isFalse);
  });

  test('canResolveBacklog follows user override', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 4,
        flags: MobileRemoteConfigFlags.defaults(),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: const MobileRemoteConfigUserOverrides(
          trainingMode: false,
          effectiveDemo: false,
          mobileSuperUser: false,
          canResolveBacklog: true,
          allowOutsideFactoryCheckin: 'inherit',
          showAllStartWorkFactories: 'inherit',
        ),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );
    expect(MobileAppPolicy.canResolveBacklog({}), isTrue);
  });

  test('departure blocked when prerequisites missing', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 5,
        flags: MobileRemoteConfigFlags.defaults(),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: const MobileDeparturePrerequisites(
          canDepart: false,
          missing: [
            MobileDepartureMissingItem(
              code: 'car',
              label: 'สแกนรถ (หน้าเช็คอินเตรียมงาน)',
            ),
          ],
          requirements: MobileDepartureRequirements.defaults(),
        ),
        signModes: MobileSignModes.defaults(),
      ),
    );
    expect(MobileAppPolicy.canStartDeparture({}), isFalse);
    expect(
      MobileAppPolicy.departureBlockMessage({}),
      allOf(contains('สแกนรถ'), contains('•')),
    );
    expect(
      MobileAppPolicy.departureMissingButtonSubtitle(),
      contains('สแกนรถ'),
    );
  });

  test('demo bypass hardware and weight without training mode', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 6,
        flags: const MobileRemoteConfigFlags(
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
          requireEquipmentReturnBeforeEndDay: true,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
          showCheckinPrepareFactorySelector: true,
          clientLoggingEnabled: true,
          bypassHardwareScan: true,
          bypassManualWeight: true,
          bypassDeparturePrereqs: true,
          bypassTankQr: true,
          forceSignModesNone: true,
          bypassEndDayEquipment: true,
        ),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );
    const user = {'mobile_super_user': 0, 'mobile_training_mode': 0};
    expect(MobileAppPolicy.bypassHardwareScan(user), isTrue);
    expect(MobileAppPolicy.useManualWeightEntry(user), isTrue);
    expect(MobileAppPolicy.bypassDeparturePrerequisites(user), isTrue);
    expect(MobileAppPolicy.skipHospitalTankQrCheck(), isTrue);
    expect(MobileAppPolicy.requireEquipmentReturnBeforeEndDay(), isFalse);
    expect(MobileAppPolicy.forceSignModesNone(), isTrue);
  });

  test('factory ops user bypasses departure and backlog resolve', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 7,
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
          requireEquipmentReturnBeforeEndDay: true,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
          showCheckinPrepareFactorySelector: true,
          clientLoggingEnabled: true,
          bypassDeparturePrereqs: false,
        ),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: const MobileDeparturePrerequisites(
          canDepart: false,
          missing: [
            MobileDepartureMissingItem(
              code: 'employee',
              label: 'สแกนบัตรพนักงาน',
            ),
          ],
          requirements: MobileDepartureRequirements.defaults(),
        ),
        signModes: MobileSignModes.defaults(),
      ),
    );

    const factoryOps = {'is_factory_ops_user': 1};
    expect(MobileAppPolicy.isCollectionMonitorReadOnly(factoryOps), isTrue);
    expect(MobileAppPolicy.bypassDeparturePrerequisites(factoryOps), isTrue);
    expect(MobileAppPolicy.canStartDeparture(factoryOps), isTrue);
    expect(MobileAppPolicy.departureBlockMessage(factoryOps), isNull);
    expect(MobileAppPolicy.canResolveBacklog(factoryOps), isTrue);
    expect(MobileAppPolicy.enforceBacklogGate(factoryOps), isTrue);
  });

  test('demo mode respects manual-weight and hardware-scan toggles', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 8,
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
          requireEquipmentReturnBeforeEndDay: false,
          blockTodayWhenBacklogPending: true,
          blockTodayWhenScheduledDuePending: true,
          skipHospitalTankQrCheck: false,
          showCheckinPrepareFactorySelector: true,
          clientLoggingEnabled: true,
          bypassHardwareScan: false,
          bypassManualWeight: false,
        ),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );
    const user = {'mobile_super_user': 0, 'mobile_training_mode': 0};
    expect(MobileAppPolicy.isDemoModeActive(), isTrue);
    expect(MobileAppPolicy.bypassHardwareScan(user), isFalse);
    expect(MobileAppPolicy.useManualWeightEntry(user), isFalse);
    expect(MobileAppPolicy.bypassHospitalUnloadRequirement(user), isTrue);
  });
}
