import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_hub_list_ui.dart';

void main() {
  testWidgets('transaction meta shows trip badge', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: HospitalsHubListUi.transactionMeta(
            HospitalsModel(docdate: '2026-08-13', orderno: 'TN-1', tripNo: 2),
          ),
        ),
      ),
    );

    expect(find.text('เที่ยว 2'), findsOneWidget);
  });

  testWidgets('transaction meta shows waste type next to trip', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: HospitalsHubListUi.transactionMeta(
            HospitalsModel(
              docdate: '2026-08-26',
              orderno: 'TN-2608260018',
              tripNo: 1,
              wastename: 'มูลฝอยติดเชื้อ',
            ),
          ),
        ),
      ),
    );

    expect(find.text('เที่ยว 1'), findsOneWidget);
    expect(find.text('มูลฝอยติดเชื้อ'), findsOneWidget);
    expect(find.byIcon(Icons.delete_outline), findsOneWidget);
  });

  testWidgets('transaction meta hides waste badge when name is empty', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: HospitalsHubListUi.transactionMeta(
            HospitalsModel(docdate: '2026-08-26', orderno: 'TN-1', tripNo: 1),
          ),
        ),
      ),
    );

    expect(find.text('เที่ยว 1'), findsOneWidget);
    expect(find.byIcon(Icons.delete_outline), findsNothing);
  });

  test('fromJsonToList reads trip lock fields', () {
    final row = HospitalsModel.fromJsonToList({
      'id': 9,
      'doc_date': '2026-08-13',
      'ref_no': 'TN-9',
      'hospital_id': 1,
      'hospital_name': 'A',
      'hospt_lat': '0',
      'host_long': '0',
      'factory_id': 1,
      'factory_name': 'F',
      'fac_lat': '0',
      'fac_long': '0',
      'waste_type_id': 1,
      'waste_name': 'W',
      'tank_ids': '',
      'note': '',
      'sum_wg': '0',
      'fac_address': '',
      'time_in': '',
      'time_out': '',
      'car_id': 1,
      'car_no': '',
      'tankcar': 'N',
      'qty': '0',
      'zone_id': 1,
      'tankhos': '0',
      'trip_no': 3,
      'trip_locked': true,
      'trip_lock_hint': 'รอเที่ยว 2 เสร็จก่อน',
    }, 'hos');

    expect(row.tripNo, 3);
    expect(row.tripLocked, isTrue);
    expect(row.tripLockMessage, 'รอเที่ยว 2 เสร็จก่อน');
    expect(row.wasteTypeDisplayLabel, 'W');
  });
}
