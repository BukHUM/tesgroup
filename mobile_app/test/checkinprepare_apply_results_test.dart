import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_apply_results.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/widgets/app_alert_sheet.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  tearDown(() {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig.defaults(),
    );
  });

  test('incremental equip scan does not re-lock isNeedCheckIN after emp', () async {
    final controller = CheckInPrepareController()..isNeedCheckIN = false;

    final results = CheckInPrepareApplyResults(controller);
    await results.applyCheckInList(
      <String, dynamic>{
        'statusCode': 200,
        'body': '''
{
  "fnsuccess": "true",
  "checkin": [
    {"full_name": "UPS-01", "checkin": "10:00", "data_type": "equip", "user_id": "4"}
  ],
  "tankcar": []
}
''',
      },
      null,
      (fn) => fn(),
    );

    expect(controller.isNeedCheckIN, isFalse);
    expect(controller.datas.length, 1);
    expect(controller.datas.first.dataType, 'equip');
  });

  test('silentErrors skips alert on failed pending-shift sync', () async {
    final controller = CheckInPrepareController();
    final results = CheckInPrepareApplyResults(controller);

    await results.applyCheckInList(
      const <String, dynamic>{'statusCode': 500, 'body': '{}'},
      null,
      (fn) => fn(),
      silentErrors: true,
    );

    expect(controller.datas, isEmpty);
  });

  test('outside-factory notice hidden in demo mode', () {
    final base = MobileRemoteConfig.defaults();
    final flagsJson = Map<String, dynamic>.from(base.flags.toJson())
      ..['demo_mode_active'] = true;
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: base.configVersion,
        flags: MobileRemoteConfigFlags.fromJson(flagsJson),
        features: base.features,
        messages: base.messages,
        userOverrides: base.userOverrides,
        homeLayout: base.homeLayout,
        departurePrerequisites: base.departurePrerequisites,
        signModes: base.signModes,
      ),
    );

    expect(
      shouldShowOutsideFactoryCheckinNotice(
        showOutsideFactoryAlert: true,
        outsideFactoryArea: true,
        userinfo: const <String, dynamic>{},
      ),
      isFalse,
    );
  });

  test('outside-factory notice shown for normal field ops', () {
    expect(
      shouldShowOutsideFactoryCheckinNotice(
        showOutsideFactoryAlert: true,
        outsideFactoryArea: true,
        userinfo: const <String, dynamic>{},
      ),
      isTrue,
    );
  });

  test('นอกพื้นที่ tone is warning not error', () {
    expect(
      appAlertToneFromText(
        'เช็คอินนอกพื้นที่',
        'ห่างประมาณ 18.9 กม. — ระบบบันทึกแล้ว',
      ),
      AppAlertSheetTone.warning,
    );
  });
}
