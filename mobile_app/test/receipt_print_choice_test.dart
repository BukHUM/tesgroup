import 'package:flutter/material.dart';
import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/receipt_print_nav.dart';
import 'package:flutterapp/printpos/thermal_printer_pick_sheet.dart';
import 'package:flutterapp/printpos/thermal_printer_service.dart';

class _FakePrinterService extends ThermalPrinterService {
  _FakePrinterService(this.devices);

  final List<BluetoothDevice> devices;

  @override
  Future<List<BluetoothDevice>> listBondedDevices({
    bool slipPrintersOnly = true,
  }) async {
    return devices;
  }
}

void main() {
  testWidgets('confirmPrintSlipVariant offers summary full and skip', (
    tester,
  ) async {
    late BuildContext captured;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) {
            captured = context;
            return const Scaffold(body: SizedBox.shrink());
          },
        ),
      ),
    );

    final future = confirmPrintSlipVariant(captured);
    await tester.pumpAndSettle();

    expect(find.text('พิมพ์สลิปให้ลูกค้า'), findsOneWidget);
    expect(find.text('ฉบับย่อ'), findsOneWidget);
    expect(find.text('ฉบับเต็ม'), findsOneWidget);
    expect(find.text('ไม่พิมพ์สลิป'), findsOneWidget);
    expect(find.text('รวมน้ำหนักทั้งหมด'), findsOneWidget);
    expect(find.textContaining('กระดาษสั้น'), findsNothing);

    await tester.tap(find.text('ฉบับย่อ'));
    await tester.pumpAndSettle();
    expect(await future, ThermalPrintChoice.summary);
  });

  testWidgets('confirmPrintSlipVariant full returns full', (tester) async {
    late BuildContext captured;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) {
            captured = context;
            return const Scaffold(body: SizedBox.shrink());
          },
        ),
      ),
    );

    final future = confirmPrintSlipVariant(captured);
    await tester.pumpAndSettle();
    await tester.tap(find.text('ฉบับเต็ม'));
    await tester.pumpAndSettle();
    expect(await future, ThermalPrintChoice.full);
  });

  testWidgets('confirmPrintSlipVariant skip returns none', (tester) async {
    late BuildContext captured;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) {
            captured = context;
            return const Scaffold(body: SizedBox.shrink());
          },
        ),
      ),
    );

    final future = confirmPrintSlipVariant(captured);
    await tester.pumpAndSettle();
    await tester.tap(find.text('ไม่พิมพ์สลิป'));
    await tester.pumpAndSettle();
    expect(await future, ThermalPrintChoice.none);
  });

  testWidgets('printer pick sheet shows title and empty state', (tester) async {
    await tester.binding.setSurfaceSize(const Size(400, 900));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    late BuildContext captured;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) {
            captured = context;
            return const Scaffold(body: SizedBox.shrink());
          },
        ),
      ),
    );

    final sheetFuture = showThermalPrinterPickAndPrint(
      captured,
      thermal: const {'HOS_NAME': 'ทดสอบ'},
      docno: 'DOC-1',
      printerService: _FakePrinterService(const []),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));

    expect(find.text('เลือกเครื่องพิมพ์สลิป'), findsOneWidget);
    expect(find.text('ธุรกรรม: DOC-1'), findsOneWidget);
    expect(find.textContaining('ไม่พบเครื่องพิมพ์สลิป'), findsOneWidget);
    expect(find.text('ยกเลิก'), findsOneWidget);

    Navigator.of(captured).pop();
    await tester.pumpAndSettle();
    await sheetFuture;
  });
}
