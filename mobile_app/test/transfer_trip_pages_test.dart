import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_haul_page.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_trip_page.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_actions.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_card.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_format.dart';

Map<String, dynamic> _trip({
  String status = 'departed',
  bool canHandover = true,
  Map<String, dynamic>? visit,
  Object? nonTotal,
  Object? diff,
}) {
  return <String, dynamic>{
    'shipment_id': 9,
    'trip_label': 'TS-2610270001',
    'status': status,
    'status_label': 'x',
    'head_car_no': '70-1234',
    'trailer_car_no': '70-5678',
    'driver_name': 'นายคนขับ คนที่หนึ่ง',
    'transfer_hub': 'ศูนย์พักทดสอบ',
    'destination': 'ศูนย์กำจัดมูลฝอยติดเชื้อ อบจ.นนทบุรี 1',
    'manifest_total_kg': 230.5,
    'non_total_kg': nonTotal,
    'diff_kg': diff,
    'departed_at': '2026-10-27T08:30:00+07:00',
    'arrived_at': status == 'draft' || status == 'departed'
        ? null
        : '2026-10-27T10:05:00+07:00',
    'completed_at': status == 'completed' ? '2026-10-27T11:40:00+07:00' : null,
    'can_handover': canHandover,
    'factory_visit': visit,
    'items': [
      {
        'transaction_id': 1,
        'ref_no': 'TN-2610270011',
        'hospital_name': 'ศูนย์สุขภาพเมืองพิษณุโลก',
        'weight_kg': 150.0,
      },
      {
        'transaction_id': 2,
        'ref_no': 'TN-2610270012',
        'hospital_name': 'โรงพยาบาลสมุทรปราการ',
        'weight_kg': 80.5,
      },
    ],
  };
}

void main() {
  Future<void> pumpCard(
    WidgetTester tester,
    Map<String, dynamic> trip, {
    void Function(TransferTripAction)? onAction,
    VoidCallback? onOpen,
  }) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: SingleChildScrollView(
            child: TransferTripCard(
              trip: trip,
              onOpen: onOpen ?? () {},
              onAction: onAction ?? (_) {},
            ),
          ),
        ),
      ),
    );
  }

  testWidgets('draft trip offers depart', (tester) async {
    TransferTripAction? picked;
    await pumpCard(
      tester,
      _trip(status: 'draft', canHandover: false),
      onAction: (a) => picked = a,
    );
    expect(find.text('รอออกเดินทาง'), findsOneWidget);
    expect(find.text('ออกเดินทาง'), findsOneWidget);
    expect(find.text('ส่งมอบโรงกำจัด'), findsNothing);
    await tester.tap(find.text('ออกเดินทาง'));
    expect(picked, TransferTripAction.depart);
  });

  testWidgets('departed trip offers handover and shows trip facts', (
    tester,
  ) async {
    TransferTripAction? picked;
    await pumpCard(tester, _trip(), onAction: (a) => picked = a);
    expect(find.text('TS-2610270001'), findsOneWidget);
    expect(find.text('กำลังเดินทาง'), findsOneWidget);
    expect(find.text('หัว 70-1234 · พ่วง 70-5678'), findsOneWidget);
    expect(find.text('ทีมงาน นายคนขับ คนที่หนึ่ง'), findsOneWidget);
    expect(find.text('2 รายการ · 230.50 กก.'), findsOneWidget);
    await tester.tap(find.text('ส่งมอบโรงกำจัด'));
    expect(picked, TransferTripAction.handover);
  });

  testWidgets('open visit shows handing-over status', (tester) async {
    await pumpCard(
      tester,
      _trip(
        status: 'arrived',
        visit: {'id': 5, 'status': 'arrived', 'is_open': true},
      ),
    );
    expect(find.text('กำลังส่งมอบ'), findsOneWidget);
    expect(find.text('ส่งมอบโรงกำจัด'), findsOneWidget);
  });

  testWidgets('weigh-complete trip awaits factory approval without handover', (
    tester,
  ) async {
    final trip = _trip(
      status: 'arrived',
      canHandover: false,
      visit: {
        'id': 5,
        'status': 'pending_approval',
        'is_open': true,
        'tare_weight_kg': 30.0,
        'net_weight_kg': 90.0,
      },
    );
    expect(tripDriverWeighComplete(trip), isTrue);
    expect(tripNeedsDriverAction(trip), isFalse);
    expect(tripAwaitingFactoryApproval(trip), isTrue);
    expect(tripIsFinished(trip), isFalse);
    expect(tripStatusStyle(trip).label, 'ส่งมอบแล้ว (รออนุมัติ)');

    await pumpCard(tester, trip);
    expect(find.text('ส่งมอบแล้ว (รออนุมัติ)'), findsOneWidget);
    expect(find.text('ส่งมอบโรงกำจัด'), findsNothing);
    expect(find.textContaining('ชั่งได้ 90.00 กก.'), findsOneWidget);
  });

  testWidgets('completed trip has no action and shows weighed weight', (
    tester,
  ) async {
    await pumpCard(
      tester,
      _trip(status: 'completed', canHandover: false, nonTotal: 240.5, diff: 10),
    );
    expect(find.text('ส่งมอบแล้ว'), findsOneWidget);
    expect(find.text('ออกเดินทาง'), findsNothing);
    expect(find.text('ส่งมอบโรงกำจัด'), findsNothing);
    expect(find.text('2 รายการ · ชั่งได้ 240.50 กก.'), findsOneWidget);
  });

  testWidgets('tapping the card opens the detail', (tester) async {
    var opened = 0;
    await pumpCard(tester, _trip(), onOpen: () => opened++);
    await tester.tap(find.text('ดูรายละเอียด'));
    expect(opened, 1);
  });

  testWidgets('card fits at 360 wide with large text', (tester) async {
    tester.view.physicalSize = const Size(360, 900);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      MediaQuery(
        data: const MediaQueryData(
          size: Size(360, 900),
          textScaler: TextScaler.linear(2),
        ),
        child: MaterialApp(
          theme: AppTheme.light(),
          home: Scaffold(
            body: SingleChildScrollView(
              child: TransferTripCard(
                trip: _trip(),
                onOpen: () {},
                onAction: (_) {},
              ),
            ),
          ),
        ),
      ),
    );
    expect(tester.takeException(), isNull);
  });

  testWidgets('detail page shows route, items, weights and progress', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: TransferHubTripPage(
          shipmentId: 9,
          initial: _trip(
            status: 'completed',
            canHandover: false,
            nonTotal: 240.5,
            diff: 10,
            visit: {
              'id': 5,
              'status': 'closed',
              'is_open': false,
              'gross_weight_kg': 300.0,
              'tare_weight_kg': 59.5,
              'net_weight_kg': 240.5,
            },
          ),
        ),
      ),
    );
    await tester.pump();

    expect(find.text('รายละเอียดการส่งต่อ'), findsOneWidget);
    expect(find.text('ปลายทางและรถ'), findsOneWidget);
    expect(find.text('ศูนย์พักทดสอบ'), findsOneWidget);
    expect(find.text('ศูนย์กำจัดมูลฝอยติดเชื้อ อบจ.นนทบุรี 1'), findsOneWidget);
    expect(find.text('รายการที่ขนไป (2)'), findsOneWidget);
    expect(find.text('ศูนย์สุขภาพเมืองพิษณุโลก'), findsOneWidget);
    expect(find.text('TN-2610270012'), findsOneWidget);
    expect(find.text('150.00 กก.'), findsOneWidget);
    expect(find.text('สุทธิที่ชั่งได้'), findsOneWidget);
    expect(find.text('240.50 กก.'), findsWidgets);
    expect(find.text('+10.00 กก.'), findsOneWidget);
    expect(find.text('ส่งมอบแล้ว'), findsWidgets);
    expect(find.text('ส่งมอบโรงกำจัด'), findsNothing);
  });

  testWidgets('detail page of a departed trip offers handover', (tester) async {
    tester.view.physicalSize = const Size(400, 2400);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: TransferHubTripPage(shipmentId: 9, initial: _trip()),
      ),
    );
    await tester.pump();
    expect(find.text('ส่งมอบโรงกำจัด'), findsOneWidget);
    expect(
      find.textContaining('ถึงโรงกำจัดปลายทางแล้ว กดส่งมอบ'),
      findsOneWidget,
    );
    expect(
      find.text('น้ำหนักที่ชั่งได้จะแสดงหลังส่งมอบที่โรงกำจัดปลายทาง'),
      findsOneWidget,
    );
  });

  testWidgets('detail page after weigh waits for factory approval', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(400, 2400);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: TransferHubTripPage(
          shipmentId: 9,
          initial: _trip(
            status: 'arrived',
            canHandover: false,
            visit: {
              'id': 5,
              'status': 'pending_approval',
              'is_open': true,
              'gross_weight_kg': 120.0,
              'tare_weight_kg': 30.0,
              'net_weight_kg': 90.0,
            },
          ),
        ),
      ),
    );
    await tester.pump();
    expect(find.text('ส่งมอบแล้ว (รออนุมัติ)'), findsOneWidget);
    expect(find.text('ส่งมอบโรงกำจัด'), findsNothing);
    expect(
      find.textContaining('รอเจ้าหน้าที่โรงกำจัดอนุมัติรับมอบ'),
      findsOneWidget,
    );
    expect(find.text('อนุมัติรับมอบ'), findsOneWidget);
    expect(find.text('ส่งมอบแล้ว'), findsWidgets);
  });

  testWidgets('haul page has the new title and no NON weighing', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(theme: AppTheme.light(), home: const TransferHubHaulPage()),
    );
    await tester.pump();
    expect(find.text('รายการส่งต่อโรงกำจัด'), findsOneWidget);
    expect(find.textContaining('เที่ยวส่งต่อ (ทีมลาก)'), findsNothing);
    expect(find.textContaining('ชั่ง NON'), findsNothing);
  });

  test('format helpers', () {
    expect(formatTripKg(230.5), '230.50 กก.');
    expect(formatTripKg(null), '—');
    expect(formatTripDiffKg(10), '+10.00 กก.');
    expect(formatTripDiffKg(-2.5), '-2.50 กก.');
    expect(formatTripDateTime(null), isNull);
    expect(formatTripDateTime('2026-10-27T08:30:00+07:00'), contains('2569'));
    expect(tripCarsText({'head_car_no': '70-1234'}), 'หัว 70-1234');
    expect(tripCarsText({}), '—');
    expect(tripItemsKg(_trip()), 230.5);
  });
}
