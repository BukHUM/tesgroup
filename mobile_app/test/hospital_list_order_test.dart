import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('orderHospitalCollectionList keeps scheduled before today and sorts by distance', () {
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

    final ordered = orderHospitalCollectionList(
      [b, c, a],
      userLat: 13.74,
      userLng: 100.49,
    );

    expect(ordered.map((e) => e.id).toList(), ['1', '2', '3']);
  });
}
