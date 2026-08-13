import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/bag_weigh_page.dart';
import 'package:flutterapp/hosptransection/bluetooth_services.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_actions.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('BagWeighRoundSummary sums bags and weight from labeled rounds', () {
    final summary = BagWeighRoundSummary.fromLines([
      HospTransectionModel(
        qrcode: 'ถุงติดเชื้อ x3',
        wasteweight: '25.50',
        tankwasteweight: '25.50',
      ),
      HospTransectionModel(
        qrcode: 'ถุงติดเชื้อ x2',
        wasteweight: '10.25',
        tankwasteweight: '10.25',
      ),
    ]);

    expect(summary.rounds, hasLength(2));
    expect(summary.totalBags, 5);
    expect(summary.totalWeightKg, 35.75);
    expect(summary.rounds.first.label, 'ถุงติดเชื้อ x3');
  });

  testWidgets('BagWeighRoundsCard shows saved rounds and totals', (tester) async {
    final summary = BagWeighRoundSummary.fromLines([
      HospTransectionModel(
        qrcode: 'ถุงติดเชื้อ x3',
        wasteweight: '25.50',
        tankwasteweight: '25.50',
      ),
      HospTransectionModel(
        qrcode: 'ถุงติดเชื้อ x2',
        wasteweight: '10.25',
        tankwasteweight: '10.25',
      ),
    ]);

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: BagWeighRoundsCard(summary: summary),
        ),
      ),
    );

    expect(find.textContaining('รอบที่บันทึกแล้ว 2 รอบ'), findsOneWidget);
    expect(find.textContaining('ถุงติดเชื้อ x3'), findsOneWidget);
    expect(find.textContaining('ถุงติดเชื้อ x2'), findsOneWidget);
    expect(find.textContaining('รวม 5 ถุง'), findsOneWidget);
  });

  testWidgets('BagWeighPage stays for next round and does not seed old qty', (
    tester,
  ) async {
    await tester.binding.setSurfaceSize(const Size(400, 1400));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(
      MaterialApp(
        home: BagWeighPage(
          parameters: HospitalsModel(
            id: '10',
            hospitalname: 'รพ.ทดสอบ',
            qty: '9',
            transactionQty: '9',
            tankcar: 'N',
          ),
          btServices: BluetoothServices(),
          scaleSession: const ScaleWeighSession(
            useLiveBluetooth: false,
            manualEntry: true,
          ),
          existingLines: [
            HospTransectionModel(
              qrcode: 'ถุงติดเชื้อ x3',
              wasteweight: '25.50',
              tankwasteweight: '25.50',
            ),
          ],
        ),
      ),
    );
    await tester.pump();

    expect(find.text('เสร็จแล้ว กลับหน้างาน'), findsOneWidget);
    expect(find.textContaining('ขยะโยน'), findsWidgets);
    expect(find.textContaining('รอบที่บันทึกแล้ว 1 รอบ'), findsOneWidget);
    expect(find.text('จำนวนถุงรอบนี้'), findsOneWidget);
    expect(find.textContaining('ถ่ายรูปถุงขยะแดง'), findsOneWidget);

    final field = tester.widget<TextField>(find.byType(TextField));
    expect(field.controller?.text, isEmpty);
    expect(field.controller?.text, isNot('9'));
  });
}
