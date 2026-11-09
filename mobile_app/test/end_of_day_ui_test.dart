import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/endofday/end_of_day_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';

Widget _host(Widget child) => MaterialApp(
  theme: AppTheme.light(),
  home: Scaffold(body: SingleChildScrollView(child: child)),
);

EndOfDayStatusCard _card({
  bool loading = false,
  bool loadFailed = false,
  int equipment = 0,
  int employees = 0,
  bool busy = false,
  VoidCallback? onEndDay,
  VoidCallback? onRetry,
}) {
  return EndOfDayStatusCard(
    loading: loading,
    loadFailed: loadFailed,
    pendingEquipment: equipment,
    pendingEmployees: employees,
    busy: busy,
    onEndDay: onEndDay ?? () {},
    onRetry: onRetry ?? () {},
  );
}

void main() {
  testWidgets('pending card shows counts and ends the day', (tester) async {
    var ended = 0;
    await tester.pumpWidget(
      _host(_card(equipment: 1, employees: 1, onEndDay: () => ended++)),
    );

    expect(find.text('ยังไม่ได้เช็คเอาท์ 2 รายการ'), findsOneWidget);
    expect(find.text('รถและอุปกรณ์'), findsOneWidget);
    expect(find.text('พนักงาน'), findsOneWidget);
    await tester.tap(find.text('ปิดงานวันนี้'));
    expect(ended, 1);
  });

  testWidgets('nothing pending shows ready state', (tester) async {
    await tester.pumpWidget(_host(_card()));

    expect(find.text('พร้อมปิดงาน'), findsOneWidget);
    expect(find.text('ปิดงานวันนี้'), findsOneWidget);
  });

  testWidgets('load failure does not claim nothing is pending', (tester) async {
    var retried = 0;
    await tester.pumpWidget(
      _host(_card(loadFailed: true, onRetry: () => retried++)),
    );

    expect(find.text('โหลดรายการที่ยังค้างไม่ได้'), findsOneWidget);
    expect(find.text('พร้อมปิดงาน'), findsNothing);
    expect(find.text('ปิดงานวันนี้'), findsOneWidget);
    await tester.tap(find.text('โหลดอีกครั้ง'));
    expect(retried, 1);
  });

  testWidgets('busy card locks the end-day button', (tester) async {
    var ended = 0;
    await tester.pumpWidget(
      _host(_card(equipment: 1, busy: true, onEndDay: () => ended++)),
    );

    expect(find.text('กำลังปิดงาน…'), findsOneWidget);
    await tester.tap(find.text('กำลังปิดงาน…'));
    expect(ended, 0);
  });

  testWidgets('loading card is a skeleton', (tester) async {
    await tester.pumpWidget(_host(_card(loading: true)));

    expect(
      find.bySemanticsLabel('กำลังโหลดรายการที่ยังไม่เช็คเอาท์'),
      findsOneWidget,
    );
    expect(find.text('ปิดงานวันนี้'), findsNothing);
  });

  testWidgets('pending rows show name, type and status', (tester) async {
    await tester.pumpWidget(
      _host(
        const Column(
          children: [
            EndOfDayEquipmentRow(
              row: {'checkin_type': 'car', 'name': '51-5030'},
            ),
            EndOfDayEquipmentRow(
              row: {'checkin_type': 'other', 'name': 'เครื่องชั่ง #3'},
            ),
            EndOfDayEmployeeRow(
              row: {'checkin_type': 'emp', 'name': 'นายสมชาย ใจดี'},
            ),
          ],
        ),
      ),
    );

    expect(find.text('51-5030'), findsOneWidget);
    expect(find.text('รถเก็บขน'), findsOneWidget);
    expect(find.text('อุปกรณ์'), findsOneWidget);
    expect(find.text('ยังไม่คืน'), findsNWidgets(2));
    expect(find.text('นายสมชาย ใจดี'), findsOneWidget);
    expect(find.text('สจ'), findsOneWidget);
    expect(find.text('ยังไม่ออกงาน'), findsOneWidget);
  });

  testWidgets('group shows count and optional scan, or a done line', (
    tester,
  ) async {
    var scanned = 0;
    Widget group(List<Widget> rows) => EndOfDayPendingGroup(
      title: 'รถและอุปกรณ์ที่ยังไม่คืน',
      accent: AppMenuColor.transferHaul.foreground,
      hint: 'จะสแกนคืนทีละชิ้นก่อนก็ได้ ไม่บังคับ',
      doneLabel: 'คืนครบแล้ว',
      scanLabel: 'สแกนคืนรถ / อุปกรณ์',
      scanIcon: Icons.qr_code_scanner_rounded,
      onScan: () => scanned++,
      children: rows,
    );

    await tester.pumpWidget(
      _host(
        group(const [
          EndOfDayEquipmentRow(row: {'checkin_type': 'car', 'name': '51-5030'}),
        ]),
      ),
    );
    expect(find.text('1'), findsOneWidget);
    await tester.tap(find.text('สแกนคืนรถ / อุปกรณ์'));
    expect(scanned, 1);

    await tester.pumpWidget(_host(group(const [])));
    expect(find.text('คืนครบแล้ว'), findsOneWidget);
    expect(find.text('สแกนคืนรถ / อุปกรณ์'), findsNothing);
  });

  testWidgets('confirm sheet lists what will be checked out', (tester) async {
    bool? result;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Builder(
          builder: (context) => Scaffold(
            body: TextButton(
              onPressed: () async {
                result = await showEndOfDayConfirmSheet(
                  context,
                  equipment: const [
                    {'checkin_type': 'car', 'name': '51-5030'},
                  ],
                  employees: const [
                    {'checkin_type': 'emp', 'name': 'นายคนขับ คนที่หนึ่ง'},
                  ],
                );
              },
              child: const Text('open'),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('open'));
    await tester.pumpAndSettle();
    expect(find.text('ปิดงานวันนี้เลยไหม'), findsOneWidget);
    expect(find.text('51-5030'), findsOneWidget);
    expect(find.text('นายคนขับ คนที่หนึ่ง'), findsOneWidget);
    await tester.tap(find.text('ยังไม่ปิด'));
    await tester.pumpAndSettle();
    expect(result, isFalse);

    await tester.tap(find.text('open'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('ปิดงาน'));
    await tester.pumpAndSettle();
    expect(result, isTrue);
  });

  testWidgets('pending card and rows fit at 360 wide with large text', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 1400);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      MediaQuery(
        data: const MediaQueryData(
          size: Size(360, 1400),
          textScaler: TextScaler.linear(2),
        ),
        child: _host(
          Column(
            children: [
              _card(equipment: 5, employees: 3),
              const EndOfDayEquipmentRow(
                row: {
                  'checkin_type': 'other',
                  'name': 'เครื่องชั่ง SC-0150 สำรองสำหรับรอบบ่าย',
                },
              ),
              const EndOfDayEmployeeRow(
                row: {'name': 'นางสาววิภาพร แก้วประเสริฐวงศ์'},
              ),
            ],
          ),
        ),
      ),
    );
    expect(tester.takeException(), isNull);
  });

  test('endOfDayPendingTypeLabel maps checkin types', () {
    expect(endOfDayPendingTypeLabel('car'), 'รถเก็บขน');
    expect(endOfDayPendingTypeLabel('other'), 'อุปกรณ์');
    expect(endOfDayPendingTypeLabel('emp'), 'พนักงาน');
  });
}
