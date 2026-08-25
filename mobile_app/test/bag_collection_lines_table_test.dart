import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/bag_collection_lines_table.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_weight_table.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  testWidgets('hospital and bag pages share the same bag line labels', (
    tester,
  ) async {
    final lines = [
      HospTransectionModel(
        qrcode: '01-0000000',
        wasteweight: '25.00',
        tankwasteweight: '25.00',
        seq: '1',
      ),
      HospTransectionModel(
        qrcode: 'ขยะโยน',
        wasteweight: '40.00',
        tankwasteweight: '40.00',
        seq: '2',
      ),
    ];

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Column(
            children: [
              HosptransectionWeightTable(
                parameters: HospitalsModel(tankcar: 'N'),
                datas: lines,
                onDelete: (_) {},
                onChangeTankToCar: (_) {},
              ),
              BagCollectionLinesTable(
                lines: lines,
                showTotalFooter: true,
                onDelete: (_) {},
              ),
            ],
          ),
        ),
      ),
    );

    expect(find.text('รอบ 1 · ถุงติดเชื้อ'), findsNWidgets(2));
    expect(find.text('รอบ 2 · ถุงติดเชื้อ'), findsNWidgets(2));
    expect(find.text('25.00'), findsNWidgets(2));
    expect(find.text('40.00'), findsNWidgets(2));
    expect(find.textContaining('01-0000000'), findsNothing);
    expect(find.textContaining('รวม 2 รายการ'), findsOneWidget);
    expect(find.text('รหัส'), findsNWidgets(2));
    expect(find.text('000'), findsNWidgets(4));
    expect(find.text('รายการ'), findsNWidgets(2));
    expect(find.text('น้ำหนักรวม'), findsNWidgets(2));
  });

  testWidgets('tank weight table uses รหัส header for QR column', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: HosptransectionWeightTable(
            parameters: HospitalsModel(tankcar: 'Y'),
            datas: [
              HospTransectionModel(
                qrcode: '01-0000003',
                tankweight: '10.00',
                wasteweight: '5.00',
                tankwasteweight: '15.00',
                seq: '1',
                moveto: 'car',
              ),
            ],
            onDelete: (_) {},
            onChangeTankToCar: (_) {},
          ),
        ),
      ),
    );

    expect(find.text('รหัส'), findsOneWidget);
    expect(find.text('01-0000003'), findsOneWidget);
    expect(find.text('คิวอาร์โค้ด'), findsNothing);
  });
}
