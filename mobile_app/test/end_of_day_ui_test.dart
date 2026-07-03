import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/endofday/end_of_day_ui.dart';

void main() {
  testWidgets('EndOfDayPendingEquipmentTable shows rows', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: EndOfDayPendingEquipmentTable(
            rows: <Map<String, dynamic>>[
              <String, dynamic>{
                'checkin_type': 'car',
                'name': '51-5030',
              },
              <String, dynamic>{
                'checkin_type': 'other',
                'name': 'เครื่องชั่ง #3',
              },
            ],
          ),
        ),
      ),
    );

    expect(find.text('51-5030'), findsOneWidget);
    expect(find.text('รถเก็บขน'), findsOneWidget);
    expect(find.text('ค้างคืน'), findsNWidgets(2));
  });

  testWidgets('EndOfDayPendingEmployeesTable shows employee rows', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: EndOfDayPendingEmployeesTable(
            rows: <Map<String, dynamic>>[
              <String, dynamic>{
                'checkin_type': 'emp',
                'name': 'นายทดสอบ',
              },
            ],
          ),
        ),
      ),
    );

    expect(find.text('นายทดสอบ'), findsOneWidget);
    expect(find.text('ค้างออกงาน'), findsOneWidget);
  });

  testWidgets('EndOfDayStatusSummary hides flexible mode banner text', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: EndOfDayStatusSummary(
            pendingEquipment: 0,
            pendingEmployees: 0,
            requireEquipmentReturn: false,
            canEndDay: true,
          ),
        ),
      ),
    );

    expect(find.textContaining('โหมดยืดหยุ่น'), findsNothing);
    expect(find.textContaining('พร้อมจบวัน'), findsOneWidget);
  });

  test('endOfDayPendingTypeLabel maps checkin types', () {
    expect(endOfDayPendingTypeLabel('car'), 'รถเก็บขน');
    expect(endOfDayPendingTypeLabel('other'), 'อุปกรณ์');
    expect(endOfDayPendingTypeLabel('emp'), 'พนักงาน');
  });
}
