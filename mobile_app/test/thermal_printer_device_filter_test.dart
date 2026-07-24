import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_printer_device_filter.dart';

void main() {
  test('keeps common slip / thermal printer names', () {
    const printers = [
      'InnerPrinter',
      'BlueTooth Printer',
      'MTP-II',
      'RPP02N',
      'Xprinter XP-P300',
      'GOOJPRT PT-210',
      'Thermal Printer 58mm',
      'POS-5802',
      'HPRT_MT800',
    ];
    for (final name in printers) {
      expect(
        ThermalPrinterDeviceFilter.looksLikeSlipPrinterName(name),
        isTrue,
        reason: name,
      );
    }
  });

  test('rejects watches cars earbuds and scales', () {
    const noise = [
      'Amazfit T-Rex Pro',
      'Xiaomi Smart Band 9 Pro 014A',
      'soundcore R50i NC',
      'Mazda',
      'MYCAR',
      'CAR MULTIMEDIA',
      'HC-05',
      'TES-GROUP-01',
      'meter+45546237',
      null,
      '',
      '   ',
    ];
    for (final name in noise) {
      expect(
        ThermalPrinterDeviceFilter.looksLikeSlipPrinterName(name),
        isFalse,
        reason: '$name',
      );
    }
  });

  test('filterByName keeps only printer-like devices', () {
    final input = [
      'Amazfit T-Rex Pro',
      'InnerPrinter',
      'Mazda',
      'MTP-III',
    ];
    final kept = ThermalPrinterDeviceFilter.filterByName(input, (n) => n);
    expect(kept, ['InnerPrinter', 'MTP-III']);
  });
}
