import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_list_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('today section only doc_date matching server_today', () {
    final items = [
      HospitalsModel(
        id: '1',
        docdate: '2026-06-03',
        hospitalname: 'Today',
        listGroup: '',
      ),
      HospitalsModel(
        id: '2',
        docdate: '2027-04-16',
        hospitalname: 'Future',
        listGroup: 'today',
      ),
      HospitalsModel(
        id: '3',
        docdate: '2026-06-01',
        hospitalname: 'Overdue',
        listGroup: 'today',
      ),
    ];

    final out = filterHospitalCollectionByServerToday(items, '2026-06-03');

    expect(out.length, 2);
    expect(out.any((e) => e.id == '2'), isFalse);
    expect(out.firstWhere((e) => e.id == '1').listGroup, 'today');
    expect(out.firstWhere((e) => e.id == '3').listGroup, 'scheduled');
  });
}
