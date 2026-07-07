import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';

void main() {
  tearDown(() {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig.defaults(),
    );
  });

  test('parses sign_modes from remote config', () {
    final cfg = MobileRemoteConfig.fromJson({
      'config_version': 3,
      'sign_modes': {
        'tes': 'none',
        'customer': 'signature',
        'fac': 'none',
      },
    });

    expect(cfg.signModes.tes, MobileSignModes.modeNone);
    expect(cfg.signModes.customer, MobileSignModes.modeSignature);
    expect(cfg.signModes.fac, MobileSignModes.modeNone);
  });

  test('policy reflects configured customer pin mode', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: MobileRemoteConfigFlags.defaults(),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: const MobileSignModes(
          tes: MobileSignModes.modeSignature,
          customer: MobileSignModes.modePin,
          fac: MobileSignModes.modeSignature,
        ),
      ),
    );

    expect(MobileSignModePolicy.requiresPin(SignSection.customer), isTrue);
    expect(MobileSignModePolicy.customerActionLabel(complete: false), 'ลูกค้า PIN');
  });

  test('policy none mode uses auto confirm labels', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: MobileRemoteConfigFlags.defaults(),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: const MobileSignModes(
          tes: MobileSignModes.modeNone,
          customer: MobileSignModes.modeNone,
          fac: MobileSignModes.modeSignature,
        ),
      ),
    );

    expect(MobileSignModePolicy.isAutoConfirm(SignSection.tes), isTrue);
    expect(MobileSignModePolicy.tesActionLabel(complete: false), 'ยืนยัน TES');
    expect(MobileSignModePolicy.customerActionLabel(complete: false), 'ยืนยันลูกค้า');
  });

  test('customer step complete when confirmed legacy marker or hos signature', () {
    final emp = ResultTransectionEMP();
    expect(MobileSignModePolicy.customerStepComplete(emp), isFalse);

    emp.customerConfirmed = true;
    expect(MobileSignModePolicy.customerStepComplete(emp), isTrue);

    emp.customerConfirmed = false;
    emp.hossign = 'Y';
    expect(MobileSignModePolicy.customerStepComplete(emp), isTrue);

    emp.hossign = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    expect(MobileSignModePolicy.customerStepComplete(emp), isTrue);
  });

  test('per-hospital customer sign mode overrides global config', () {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: MobileRemoteConfigFlags.defaults(),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: const MobileSignModes(
          tes: MobileSignModes.modeSignature,
          customer: MobileSignModes.modePin,
          fac: MobileSignModes.modeSignature,
        ),
      ),
    );

    final emp = ResultTransectionEMP(customerSignMode: 'signature');
    expect(MobileSignModePolicy.requiresPin(SignSection.customer, emp: emp), isFalse);
    expect(
      MobileSignModePolicy.customerActionLabel(complete: false, emp: emp),
      'ลงชื่อ รพ.',
    );
    expect(
      MobileSignModePolicy.modeFor(SignSection.customer, emp: emp),
      MobileSignModes.modeSignature,
    );
  });
}
