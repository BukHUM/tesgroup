import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_list_filter.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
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

    expect(out.length, 1);
    expect(out.first.id, '1');
    expect(out.first.listGroup, 'today');
  });

  test('buddhist doc_date stays in today when it is the same civil day', () {
    final items = [
      HospitalsModel(
        id: 'be',
        docdate: '2569-11-09',
        listGroup: 'today',
      ),
    ];

    final out = filterHospitalCollectionByServerToday(items, '2026-11-09');

    expect(out.map((e) => e.id), ['be']);
  });

  test('scheduled includes all backlog before server today', () {
    final items = [
      HospitalsModel(
        id: '4',
        docdate: '2026-05-22',
        listGroup: 'scheduled',
        scheduleTimeLabel: '09:00, 14:00',
      ),
      HospitalsModel(
        id: '5',
        docdate: '2026-05-22',
        listGroup: '',
        scheduleTimeLabel: '',
      ),
    ];

    final out = filterHospitalCollectionByServerToday(items, '2026-06-03');

    expect(out.length, 2);
    expect(out.map((e) => e.id).toList(), ['4', '5']);
    expect(out.every((e) => e.listGroup == 'scheduled'), isTrue);
  });

  test('scheduledDue filter uses scheduled_due flag from API', () {
    final items = [
      HospitalsModel(
        id: '10',
        docdate: '2026-06-01',
        listGroup: 'scheduled',
        scheduleTimeLabel: '',
        scheduledDueStat: true,
      ),
      HospitalsModel(
        id: '11',
        docdate: '2026-06-01',
        listGroup: 'scheduled',
        scheduleTimeLabel: '',
        scheduledDueStat: false,
      ),
    ];

    final due = applyHospitalStatsFilter(
      items,
      '2026-06-04',
      HospitalStatsFilter.scheduledDue,
    );

    expect(due.map((e) => e.id).toList(), ['10']);
  });
}
