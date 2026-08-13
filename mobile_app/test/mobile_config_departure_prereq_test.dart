import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

void main() {
  late MobileRemoteConfig staleMissing;

  setUp(() {
    staleMissing = MobileRemoteConfig(
      configVersion: 1,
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
          MobileDepartureMissingItem(
            code: 'tank_on_truck',
            label: 'สแกนถังขึ้นรถ (หน้าเช็คอินเตรียมงาน)',
          ),
        ],
        requirements: MobileDepartureRequirements(
          employee: true,
          car: true,
          equipment: false,
          tankOnTruck: true,
        ),
      ),
      signModes: MobileSignModes.defaults(),
    );
    MobileConfigService.instance.replaceConfigForTesting(staleMissing);
  });

  test('markDepartureItemsSatisfied clears scanned car and tank from banner', () {
    expect(MobileAppPolicy.canStartDeparture({}), isFalse);
    expect(
      MobileAppPolicy.departureMissingItems().map((e) => e.code),
      ['car', 'tank_on_truck'],
    );

    MobileConfigService.instance.markDepartureItemsSatisfied(const [
      'car',
      'tank_on_truck',
    ]);

    expect(MobileAppPolicy.canStartDeparture({}), isTrue);
    expect(MobileAppPolicy.departureMissingItems(), isEmpty);
  });

  test('markDepartureItemsSatisfied ignores unknown codes', () {
    MobileConfigService.instance.markDepartureItemsSatisfied(const ['employee']);

    expect(MobileAppPolicy.canStartDeparture({}), isFalse);
    expect(
      MobileAppPolicy.departureMissingItems().map((e) => e.code),
      ['car', 'tank_on_truck'],
    );
  });
}
