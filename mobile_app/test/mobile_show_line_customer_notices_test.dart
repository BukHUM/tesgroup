import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_state.dart';
import 'package:flutterapp/hospitals/hospitals_collection_actions.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

void main() {
  MobileRemoteConfig configWith({required bool showLineNotices}) {
    return MobileRemoteConfig(
      configVersion: 1,
      flags: MobileRemoteConfigFlags.fromJson({
        'show_line_customer_notices': showLineNotices,
      }),
      features: MobileRemoteConfigFeatures.defaults(),
      messages: MobileRemoteConfigMessages.defaults(),
      userOverrides: MobileRemoteConfigUserOverrides.defaults(),
      homeLayout: MobileHomeLayout.defaults(),
      departurePrerequisites: MobileDeparturePrerequisites.defaults(),
      signModes: MobileSignModes.defaults(),
    );
  }

  HospitalsModel readyRow() {
    return HospitalsModel(
      id: '1',
      docdate: '2026-06-04',
      status: 'in_progress',
      checkedInAt: '2026-06-04 10:00',
      sumwg: '10',
      tankhos: '1',
      qty: '1',
      tankcar: '',
      checkoutReady: true,
      checkoutHint: '',
    );
  }

  test('defaults hide LINE customer notices', () {
    expect(MobileRemoteConfigFlags.defaults().showLineCustomerNotices, isFalse);
    expect(
      MobileRemoteConfigFlags.fromJson({}).showLineCustomerNotices,
      isFalse,
    );
  });

  test('policy exposes show_line_customer_notices from remote config', () {
    MobileConfigService.instance.replaceConfigForTesting(
      configWith(showLineNotices: true),
    );
    expect(MobileAppPolicy.showLineCustomerNotices(), isTrue);

    MobileConfigService.instance.replaceConfigForTesting(
      configWith(showLineNotices: false),
    );
    expect(MobileAppPolicy.showLineCustomerNotices(), isFalse);
  });

  test('checkout subtitle omits LINE text when notices disabled', () {
    MobileConfigService.instance.replaceConfigForTesting(
      configWith(showLineNotices: false),
    );
    expect(checkoutSubtitleFor(readyRow()), 'พร้อมเช็คเอาท์');

    MobileConfigService.instance.replaceConfigForTesting(
      configWith(showLineNotices: true),
    );
    expect(checkoutSubtitleFor(readyRow()), 'แจ้ง LINE ประเมิน');
  });

  test('departure success sheet skipped when LINE notices disabled', () {
    expect(
      departureSuccessNoticeDetail(
        showLineCustomerNotices: false,
        serverMessage: 'ส่ง LINE แล้ว',
        lineSent: true,
        trackUrl: 'https://example.com',
      ),
      isNull,
    );
  });

  test('departure success sheet includes LINE detail when notices enabled', () {
    expect(
      departureSuccessNoticeDetail(
        showLineCustomerNotices: true,
        serverMessage: 'บันทึกแล้ว',
        lineSent: true,
        trackUrl: 'https://example.com',
      ),
      contains('ลิงก์ติดตามถูกส่งใน LINE แล้ว'),
    );
    expect(
      departureSuccessNoticeDetail(
        showLineCustomerNotices: true,
        serverMessage: 'บันทึกแล้ว',
        lineSent: false,
      ),
      contains('ลูกค้าอาจยังไม่ได้ผูก LINE'),
    );
  });
}
