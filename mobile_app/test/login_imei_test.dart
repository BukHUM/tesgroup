import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/login_imei.dart';

void main() {
  group('pickAndroidDeviceId', () {
    test('prefers ANDROID_ID over emulator build serial', () {
      expect(
        pickAndroidDeviceId(
          androidId: 'a1b2c3d4e5f67890',
          serialNumber: 'BP2A.250605.031.A3',
          buildId: 'BP2A.250605.031.A3',
        ),
        'a1b2c3d4e5f67890',
      );
    });

    test('rejects build-id-shaped serial when ANDROID_ID missing', () {
      expect(
        pickAndroidDeviceId(
          androidId: '',
          serialNumber: 'BP2A.250605.031.A3',
          buildId: 'BP2A.250605.031.A3',
        ),
        isNull,
      );
    });

    test('uses hardware serial when ANDROID_ID unavailable', () {
      expect(
        pickAndroidDeviceId(
          androidId: '',
          serialNumber: 'R58M90ABCDE',
          buildId: 'BP2A.250605.031.A3',
        ),
        'R58M90ABCDE',
      );
    });

    test('rejects serial equal to build display', () {
      expect(
        pickAndroidDeviceId(
          androidId: '',
          serialNumber: 'BP2A.250605.031',
          buildDisplay: 'BP2A.250605.031',
        ),
        isNull,
      );
    });
  });

  group('loginDeviceMetaParams', () {
    test('sends device id brand and model for password login', () async {
      TestWidgetsFlutterBinding.ensureInitialized();
      final params = await loginDeviceMetaParams(
        identity: const MobileDeviceIdentity(
          deviceId: 'a1b2c3d4e5f67890',
          platform: 'android',
          osVersion: '14',
          osSdk: 34,
          deviceModel: 'V2302A',
          deviceBrand: 'vivo',
        ),
      );

      expect(params['device_id'], 'a1b2c3d4e5f67890');
      expect(params['device_platform'], 'android');
      expect(params['os_version'], '14');
      expect(params['os_sdk'], '34');
      expect(params['device_model'], 'V2302A');
      expect(params['device_brand'], 'vivo');
    });
  });

  group('formatDeviceIdForDisplay', () {
    test('shortens long ids for display', () {
      expect(
        formatDeviceIdForDisplay('a1b2c3d4e5f67890'),
        'a1b2…7890',
      );
    });
  });
}
