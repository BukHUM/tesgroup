import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';

void main() {
  group('MobileTrainingMocks', () {
    test('employeeQr prefers user_code then uname', () {
      expect(
        MobileTrainingMocks.employeeQr({'user_code': 'tesd196'}),
        'TESD196',
      );
      expect(
        MobileTrainingMocks.employeeQr({'uname': 'driver01'}),
        'DRIVER01',
      );
      expect(MobileTrainingMocks.employeeQr(null), 'TESM518');
    });

    test('forCheckinPrepareType returns expected mock codes', () {
      expect(
        MobileTrainingMocks.forCheckinPrepareType(
          'checkin_emp',
          userinfo: {'uname': 'TESM518'},
        ),
        'TESM518',
      );
      expect(
        MobileTrainingMocks.forCheckinPrepareType('checkin_car'),
        MobileTrainingMocks.defaultCarQr,
      );
      expect(
        MobileTrainingMocks.forCheckinPrepareType('tanktocar'),
        isIn(MobileTrainingMocks.binOntoCarQrCodes),
      );
      expect(
        MobileTrainingMocks.forCheckinPrepareType('checkin_equip'),
        isIn(MobileTrainingMocks.equipmentQrCodes),
      );
    });
  });

  group('MobileAppPolicy training hardware bypass', () {
    test('training user skips hardware scan and uses manual weight', () {
      final user = {'mobile_training_mode': 1};
      expect(MobileAppPolicy.bypassHardwareScan(user), isTrue);
      expect(MobileAppPolicy.useManualWeightEntry(user), isTrue);
    });

    test('regular user still requires hardware scan and bluetooth weigh', () {
      final user = {'mobile_training_mode': 0};
      expect(MobileAppPolicy.bypassHardwareScan(user), isFalse);
      expect(MobileAppPolicy.useManualWeightEntry(user), isFalse);
    });
  });
}
