import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

void main() {
  test('parses skip_hospital_tank_qr_check from remote config', () {
    final flags = MobileRemoteConfigFlags.fromJson({
      'skip_hospital_tank_qr_check': true,
    });
    expect(flags.skipHospitalTankQrCheck, isTrue);

    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: flags,
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );

    expect(MobileAppPolicy.skipHospitalTankQrCheck(), isTrue);
  });
}
