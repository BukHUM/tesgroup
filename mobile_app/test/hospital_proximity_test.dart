import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/hospital_proximity.dart';
import 'package:geolocator/geolocator.dart';

void main() {
  test('HospitalProximityResult userMessage when too far', () {
    const r = HospitalProximityResult(within: false, distanceKm: 2.5);
    expect(r.userMessage, contains('1.0 กม.'));
    expect(r.userMessage, contains('2.5'));
  });

  test('evaluateFromPosition marks within radius', () {
    final pos = Position(
      latitude: 13.7563,
      longitude: 100.5018,
      timestamp: DateTime(2026, 7, 8, 9, 0),
      accuracy: 5,
      altitude: 0,
      altitudeAccuracy: 0,
      heading: 0,
      headingAccuracy: 0,
      speed: 0,
      speedAccuracy: 0,
    );
    final r = HospitalProximity.evaluateFromPosition(
      position: pos,
      hosLat: '13.7564',
      hosLng: '100.5019',
      maxKm: 1.0,
    );
    expect(r.within, isTrue);
    expect(r.distanceKm, isNotNull);
    expect(r.distanceKm!, lessThan(0.1));
  });
}
