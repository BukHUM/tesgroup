import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';

void main() {
  group('resolveCheckInAfterPop', () {
    test('null keeps previous gate', () {
      expect(resolveCheckInAfterPop(null, true), isTrue);
      expect(resolveCheckInAfterPop(null, false), isFalse);
    });

    test('bool result overrides', () {
      expect(resolveCheckInAfterPop(false, true), isFalse);
      expect(resolveCheckInAfterPop(true, false), isTrue);
    });
  });

  group('resolveCheckInGateFromProfile', () {
    test('local clearance wins over stale profile', () {
      expect(resolveCheckInGateFromProfile(true, true), isFalse);
    });

    test('profile applies when not cleared locally', () {
      expect(resolveCheckInGateFromProfile(false, true), isTrue);
      expect(resolveCheckInGateFromProfile(false, false), isFalse);
    });
  });
}
