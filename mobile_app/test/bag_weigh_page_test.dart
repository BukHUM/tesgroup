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
    expect(summary.totalRounds, 2);
    expect(summary.totalWeightKg, 35.75);
    expect(summary.rounds.first.label, 'ถุงติดเชื้อ');
  });

  test('BagWeighRoundSummary shows ถุงติดเชื้อ for virtual tank and x1 labels', () {
    final summary = BagWeighRoundSummary.fromLines([
      HospTransectionModel(
        qrcode: '01-0000000',
        wasteweight: '4.20',
        tankwasteweight: '4.20',
      ),
      HospTransectionModel(
        qrcode: 'ถุงติดเชื้อ x1',
        wasteweight: '3.10',
        tankwasteweight: '3.10',
      ),
    ]);

    expect(summary.totalBags, 2);
    expect(summary.totalRounds, 2);
    expect(summary.rounds.map((r) => r.label), ['ถุงติดเชื้อ', 'ถุงติดเชื้อ']);
  });

  testWidgets('BagWeighRoundsCard shows rounds totals and delete affordance', (
    tester,
  ) async {
    final summary = BagWeighRoundSummary.fromLines([
      HospTransectionModel(
        qrcode: '01-0000000',
        wasteweight: '25.50',
        tankwasteweight: '25.50',
        seq: '1',
        transectionid: '10',
      ),
      HospTransectionModel(
        qrcode: 'ขยะโยน',
        wasteweight: '10.25',
        tankwasteweight: '10.25',
        seq: '2',
        transectionid: '10',
      ),
    ]);

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: BagWeighRoundsCard(
            summary: summary,
            onDeleteRound: (_) async {},
          ),
        ),
      ),
    );

    expect(find.textContaining('รายการที่บันทึกแล้ว 2 รายการ'), findsOneWidget);
    expect(find.textContaining('ถุงติดเชื้อ'), findsWidgets);
    expect(find.textContaining('01-0000000'), findsNothing);
    expect(find.text('รอบ 1 · ถุงติดเชื้อ'), findsOneWidget);
    expect(find.text('รอบ 2 · ถุงติดเชื้อ'), findsOneWidget);
    expect(find.textContaining('รวม 2 รายการ'), findsOneWidget);
    expect(find.textContaining('จำนวนถุง'), findsNothing);
    expect(find.byIcon(Icons.delete_forever), findsNWidgets(2));
    expect(find.text('รายการ'), findsOneWidget);
    expect(find.text('น้ำหนักรวม'), findsOneWidget);
    expect(find.text('รหัส'), findsOneWidget);
    expect(find.text('000'), findsNWidgets(2));
  });

  testWidgets('BagWeighPage confirms into table without separate save button', (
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
              qrcode: '01-0000000',
              wasteweight: '25.50',
              tankwasteweight: '25.50',
            ),
          ],
        ),
      ),
    );
    await tester.pump();

    expect(find.text('เสร็จแล้ว'), findsOneWidget);
    expect(find.textContaining('กลับหน้างาน'), findsNothing);
    expect(find.text('บันทึกรอบนี้'), findsNothing);
    expect(find.text('น้ำหนักรอบล่าสุด'), findsOneWidget);
    expect(find.textContaining('น้ำหนักจากเครื่องชั่ง'), findsNothing);
    expect(find.textContaining('ถุงติดเชื้อ'), findsWidgets);
    expect(find.textContaining('รายการที่บันทึกแล้ว 1 รายการ'), findsOneWidget);
    expect(find.text('รอบ 1 · ถุงติดเชื้อ'), findsOneWidget);
    expect(find.text('จำนวนถุงรอบนี้'), findsNothing);
    expect(find.byType(TextField), findsNothing);
  });
}
