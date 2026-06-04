import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/hospital_proximity.dart';

void main() {
  test('HospitalProximityResult userMessage when too far', () {
    const r = HospitalProximityResult(within: false, distanceKm: 2.5);
    expect(r.userMessage, contains('1.0 กม.'));
    expect(r.userMessage, contains('2.5'));
  });
}
