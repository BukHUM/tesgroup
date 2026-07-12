import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('orderHospitalCollectionList keeps today before scheduled and sorts by distance', () {
    final a = HospitalsModel(
      id: '1',
      hospitalname: 'A',
      hosptlat: '13.75',
      hostlong: '100.50',
      listGroup: 'scheduled',
    );
    final b = HospitalsModel(
      id: '2',
      hospitalname: 'B',
      hosptlat: '13.80',
      hostlong: '100.55',
      listGroup: 'scheduled',
    );
    final c = HospitalsModel(
      id: '3',
      hospitalname: 'C',
      hosptlat: '13.76',
      hostlong: '100.51',
      listGroup: 'today',
    );
    final d = HospitalsModel(
      id: '4',
      hospitalname: 'D',
      hosptlat: '13.745',
      hostlong: '100.495',
      listGroup: 'today',
    );

    final ordered = orderHospitalCollectionList(
      [b, c, a, d],
      userLat: 13.74,
      userLng: 100.49,
    );

    // today nearest-first, then scheduled nearest-first
    expect(ordered.map((e) => e.id).toList(), ['4', '3', '1', '2']);
  });

  test('orderHospitalCollectionList puts unknown distance after known', () {
    final near = HospitalsModel(
      id: '1',
      hospitalname: 'Near',
      hosptlat: '13.75',
      hostlong: '100.50',
      listGroup: 'today',
    );
    final far = HospitalsModel(
      id: '2',
      hospitalname: 'Far',
      hosptlat: '14.00',
      hostlong: '101.00',
      listGroup: 'today',
    );
    final unknown = HospitalsModel(
      id: '3',
      hospitalname: 'Unknown',
      listGroup: 'today',
    );

    final ordered = orderHospitalCollectionList(
      [far, unknown, near],
      userLat: 13.74,
      userLng: 100.49,
    );

    expect(ordered.map((e) => e.id).toList(), ['1', '2', '3']);
  });

  test('hospitalDistanceKm returns null without coordinates', () {
    final item = HospitalsModel(id: '1', hospitalname: 'A');
    expect(hospitalDistanceKm(13.74, 100.49, item), isNull);
  });

  test('parseHospitalCoordinate accepts comma decimals and rejects null', () {
    expect(parseHospitalCoordinate('13,75'), 13.75);
    expect(parseHospitalCoordinate(' null '), isNull);
    expect(parseHospitalCoordinate(''), isNull);
  });

  test('filterHospitalsByRadiusKm keeps unknown coords and nearby items', () {
    final near = HospitalsModel(
      id: '1',
      hospitalname: 'Near',
      hosptlat: '13.75',
      hostlong: '100.50',
    );
    final far = HospitalsModel(
      id: '2',
      hospitalname: 'Far',
      hosptlat: '14.50',
      hostlong: '101.50',
    );
    final unknown = HospitalsModel(id: '3', hospitalname: 'Unknown');

    final filtered = filterHospitalsByRadiusKm(
      [near, far, unknown],
      userLat: 13.74,
      userLng: 100.49,
      radiusKm: 50,
    );

    expect(filtered.map((e) => e.id).toList(), ['1', '3']);
  });

  test('formatHospitalDistanceKm uses one decimal for common distances', () {
    expect(formatHospitalDistanceKm(25.34), '25.3 กม.');
    expect(formatHospitalDistanceKm(9.12), '9.1 กม.');
  });
}
