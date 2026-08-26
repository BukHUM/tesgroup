/// Maps thermal DETAIL_WEIGHT row fields to slip columns.
///
/// Contract (must match DB + legacy printpos):
/// - [tankKg] ← `TANK_WEIGHT` = น้ำหนักถังเปล่า (tare)
/// - [wasteKg] ← `WASTE_WEIGHT` = น้ำหนักมูลฝอย (gross − tare)
/// - [combinedKg] ← `TANK_WASTE_WEIGHT` = น้ำหนักรวมถัง+มูลฝอย (gross)
class ThermalReceiptWeightRow {
  const ThermalReceiptWeightRow({
    required this.seq,
    required this.qrcode,
    required this.tankKg,
    required this.wasteKg,
    required this.combinedKg,
    this.bagCount = '',
    this.bagCode = '',
  });

  final String seq;
  final String qrcode;
  final double tankKg;
  final double wasteKg;
  final double combinedKg;
  final String bagCount;
  final String bagCode;

  /// True when tare + waste matches gross within 0.02 kg.
  bool get isConsistent => (tankKg + wasteKg - combinedKg).abs() <= 0.02;

  static ThermalReceiptWeightRow fromDetailMap(Map<String, dynamic> item) {
    return ThermalReceiptWeightRow(
      seq: _str(item['SEQ']),
      qrcode: _str(item['QRCODE']),
      tankKg: _num(item['TANK_WEIGHT']),
      wasteKg: _num(item['WASTE_WEIGHT']),
      combinedKg: _num(item['TANK_WASTE_WEIGHT']),
      bagCount: _str(item['BAG_COUNT']),
      bagCode: _str(item['BAG_CODE']),
    );
  }

  static String _str(dynamic value) => value?.toString() ?? '';

  static double _num(dynamic value) {
    if (value is num) return value.toDouble();
    return double.tryParse(value?.toString() ?? '') ?? 0;
  }
}
