import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_receipt_weight_row.dart';

void main() {
  test('maps DETAIL_WEIGHT fields to ถัง / มูลฝอย / รวม correctly', () {
    final row = ThermalReceiptWeightRow.fromDetailMap({
      'SEQ': 1,
      'QRCODE': '01-0000123',
      'TANK_WEIGHT': '12.50',
      'WASTE_WEIGHT': '88.00',
      'TANK_WASTE_WEIGHT': '100.50',
    });

    // ห้ามสลับ: ถัง=tare, มูลฝอย=waste, รวม=gross
    expect(row.tankKg, 12.50);
    expect(row.wasteKg, 88.00);
    expect(row.combinedKg, 100.50);
    expect(row.isConsistent, isTrue);
  });

  test('asymmetric values stay on correct fields (no swap)', () {
    final row = ThermalReceiptWeightRow.fromDetailMap({
      'TANK_WEIGHT': '7.25',
      'WASTE_WEIGHT': '100.00',
      'TANK_WASTE_WEIGHT': '107.25',
    });
    expect(row.tankKg, isNot(equals(row.wasteKg)));
    expect(row.tankKg, 7.25);
    expect(row.wasteKg, 100.00);
    expect(row.combinedKg, 107.25);
  });

  test('zero waste (empty / tare-only weigh) is valid', () {
    final row = ThermalReceiptWeightRow.fromDetailMap({
      'TANK_WEIGHT': '12.50',
      'WASTE_WEIGHT': '0.00',
      'TANK_WASTE_WEIGHT': '12.50',
    });
    expect(row.tankKg, 12.50);
    expect(row.wasteKg, 0.00);
    expect(row.combinedKg, 12.50);
    expect(row.isConsistent, isTrue);
  });

  test('flags inconsistent tank+waste vs combined', () {
    final row = ThermalReceiptWeightRow.fromDetailMap({
      'TANK_WEIGHT': '10.00',
      'WASTE_WEIGHT': '20.00',
      'TANK_WASTE_WEIGHT': '99.00',
    });
    expect(row.isConsistent, isFalse);
  });

  test('maps bag receipt code and round sequence', () {
    final row = ThermalReceiptWeightRow.fromDetailMap({
      'SEQ': 2,
      'QRCODE': 'ถุงติดเชื้อ',
      'BAG_CODE': '000',
      'BAG_COUNT': '3',
      'TANK_WEIGHT': '0.00',
      'WASTE_WEIGHT': '15.25',
      'TANK_WASTE_WEIGHT': '15.25',
    });

    expect(row.seq, '2');
    expect(row.bagCode, '000');
    expect(row.bagCount, '3');
    expect(row.combinedKg, 15.25);
  });
}
