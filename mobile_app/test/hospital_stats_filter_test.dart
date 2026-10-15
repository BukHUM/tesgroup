import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  const today = '2026-06-03';

  HospitalsModel row({
    required String id,
    required String docdate,
    String status = 'pending',
    String timeout = '',
    String listGroup = '',
  }) {
    return HospitalsModel(
      id: id,
      docdate: docdate,
      status: status,
      timeout: timeout,
      listGroup: listGroup,
    );
  }

  test('allToday only doc_date today', () {
    final items = [
      row(id: '1', docdate: today),
      row(id: '2', docdate: '2026-06-01'),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.allToday,
    );
    expect(out.length, 1);
    expect(out.first.id, '1');
  });

  test('overdue excludes today and checked in', () {
    final items = [
      row(id: '1', docdate: '2026-06-01', status: 'pending'),
      row(id: '2', docdate: '2026-06-01', status: 'in_progress'),
      row(id: '3', docdate: today, status: 'pending'),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.overdue,
    );
    expect(out.length, 1);
    expect(out.first.id, '1');
  });

  test('inProgress includes departing and en route factory', () {
    final items = [
      row(id: '1', docdate: today, status: 'departing'),
      row(id: '2', docdate: today, status: 'in_progress'),
      row(id: '3', docdate: today, status: 'en_route_factory'),
      row(id: '4', docdate: today, status: 'pending'),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.inProgress,
    );
    expect(out.map((e) => e.id).toList(), ['1', '2', '3']);
  });

  test('inProgress uses departureStartedAt even when status still pending', () {
    final started = HospitalsModel(
      id: '9',
      docdate: today,
      status: 'pending',
      departureStartedAt: '2026-06-03 08:00:00',
    );
    final out = applyHospitalStatsFilter(
      [started],
      today,
      HospitalStatsFilter.inProgress,
    );
    expect(out.map((e) => e.id).toList(), ['9']);
  });

  test('inProgress excludes factory weighing complete', () {
    final weighed = row(id: '3', docdate: today, status: 'en_route_factory');
    weighed.factoryWeighingComplete = true;
    final items = [
      row(id: '1', docdate: today, status: 'departing'),
      weighed,
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.inProgress,
    );
    expect(out.map((e) => e.id).toList(), ['1']);
  });

  test('completed includes factory weighing complete', () {
    final weighed = row(id: '3', docdate: today, status: 'en_route_factory');
    weighed.factoryWeighingComplete = true;
    final items = [
      row(id: '1', docdate: today, status: 'completed'),
      weighed,
      row(id: '4', docdate: today, status: 'en_route_factory'),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.completed,
    );
    expect(out.map((e) => e.id).toList(), ['1', '3']);
  });

  test('remaining excludes started jobs', () {
    final items = [
      row(id: '1', docdate: today, status: 'pending'),
      row(id: '2', docdate: today, status: 'departing'),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.remaining,
    );
    expect(out.length, 1);
    expect(out.first.id, '1');
  });

  test('isTodayStatsFilter', () {
    expect(isTodayStatsFilter(HospitalStatsFilter.remaining), isTrue);
    expect(isTodayStatsFilter(HospitalStatsFilter.overdue), isFalse);
  });

  test('scheduledDue only scheduled open before today with slot today', () {
    final withSlot = row(
      id: '2',
      docdate: '2026-05-22',
      status: 'pending',
      listGroup: 'scheduled',
    );
    withSlot.scheduleTimeLabel = '08:00';
    final items = [
      row(id: '1', docdate: today, status: 'pending'),
      withSlot,
      row(
        id: '4',
        docdate: '2026-05-20',
        status: 'pending',
        listGroup: 'today',
      ),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.scheduledDue,
    );
    expect(out.length, 1);
    expect(out.first.id, '2');
  });

  test('scheduledDue includes rows with planned time_out from web form', () {
    final withPlan = row(
      id: '7',
      docdate: '2026-05-22',
      status: 'pending',
      listGroup: 'scheduled',
      timeout: '11:00',
    );
    withPlan.scheduledDueStat = true;
    withPlan.scheduleTimeLabel = '09:00–11:00';

    final out = applyHospitalStatsFilter(
      [withPlan],
      today,
      HospitalStatsFilter.scheduledDue,
    );

    expect(out.map((e) => e.id).toList(), ['7']);
  });

  test('pendingBacklog all open before today not only scheduled', () {
    final items = [
      row(id: '1', docdate: today, status: 'pending'),
      row(
        id: '2',
        docdate: '2026-05-22',
        status: 'pending',
        listGroup: 'scheduled',
      ),
      row(id: '3', docdate: '2026-05-22', status: 'completed', listGroup: 'scheduled'),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.pendingBacklog,
    );
    expect(out.map((e) => e.id).toList(), ['2']);
  });

  test('pendingBacklog drops rows the driver already started', () {
    final checkedOut = row(
      id: '4',
      docdate: '2026-05-20',
      status: 'en_route_factory',
      listGroup: 'scheduled',
    );
    checkedOut.pendingBacklogStat = true;

    final out = applyHospitalStatsFilter(
      [checkedOut],
      today,
      HospitalStatsFilter.pendingBacklog,
    );

    expect(out, isEmpty);
  });

  test('scheduledDue drops rows the driver already started', () {
    final checkedOut = row(
      id: '5',
      docdate: '2026-05-20',
      status: 'en_route_factory',
      listGroup: 'scheduled',
    );
    checkedOut.scheduledDueStat = true;
    checkedOut.scheduleTimeLabel = '09:00–11:00';

    final out = applyHospitalStatsFilter(
      [checkedOut],
      today,
      HospitalStatsFilter.scheduledDue,
    );

    expect(out, isEmpty);
  });

  test('inProgress carries over started backlog rows', () {
    final checkedOut = row(
      id: '6',
      docdate: '2026-05-20',
      status: 'en_route_factory',
      listGroup: 'scheduled',
    );
    checkedOut.pendingBacklogStat = true;

    final items = [
      row(id: '1', docdate: today, status: 'pending'),
      checkedOut,
    ];

    expect(
      applyHospitalStatsFilter(items, today, HospitalStatsFilter.inProgress)
          .map((e) => e.id)
          .toList(),
      ['6'],
    );
    // ต้องนับใน「ทั้งหมด」ด้วย ไม่งั้นผลรวมกล่องย่อยจะไม่ตรง
    expect(
      applyHospitalStatsFilter(items, today, HospitalStatsFilter.allToday)
          .map((e) => e.id)
          .toList(),
      ['1', '6'],
    );
  });

  test('untouched backlog row is not carried into inProgress', () {
    final items = [
      row(id: '7', docdate: '2026-05-20', status: 'pending'),
    ];

    expect(
      applyHospitalStatsFilter(items, today, HospitalStatsFilter.inProgress),
      isEmpty,
    );
    expect(
      applyHospitalStatsFilter(items, today, HospitalStatsFilter.allToday),
      isEmpty,
    );
    expect(
      applyHospitalStatsFilter(items, today, HospitalStatsFilter.pendingBacklog)
          .map((e) => e.id)
          .toList(),
      ['7'],
    );
  });

  test('normalizeDocYmd converts Buddhist era year to gregorian', () {
    expect(normalizeDocYmd('2569-06-04'), '2026-06-04');
    expect(
      matchesHospitalStatsFilter(
        row(id: '1', docdate: '2569-06-04'),
        '2026-06-04',
        HospitalStatsFilter.allToday,
      ),
      isTrue,
    );
  });

  test('pendingBacklog includes time_out rows aligned with server', () {
    final items = [
      row(
        id: '1',
        docdate: '2026-05-20',
        status: 'pending',
        timeout: '10:00',
      ),
      row(id: '2', docdate: '2026-05-20', status: 'pending'),
    ];
    final out = applyHospitalStatsFilter(
      items,
      today,
      HospitalStatsFilter.pendingBacklog,
    );
    expect(out.length, 2);
  });
}
