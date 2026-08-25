/// Mirrors backend `TransactionCollectionMode` for bag-only hospital collection.
class TransactionCollectionMode {
  TransactionCollectionMode._();

  static const bagVirtualQrcode = '01-0000000';
  static const bagDisplayLabel = 'ถุงติดเชื้อ';
  /// ป้ายแสดงบน UI หน้าชั่ง/ตารางรอบ
  static const bagUiLabel = bagDisplayLabel;
  /// ป้ายเก่าในรายการที่บันทึกไว้แล้ว — ยังต้องรู้จักตอนแสดงผล
  static const bagLegacyUiLabel = 'ขยะโยน';
  /// คอลัมน์รหัสในตารางสรุป — ถุงไม่มี QR จึงแสดงค่านี้
  static const bagCodeDisplay = '000';

  static String normalize(String? tankcar) {
    final v = (tankcar ?? '').trim().toUpperCase();
    if (v.isEmpty || v == 'NULL') return '';
    if (v == 'N' || v == 'Y' || v == 'X') return v;
    return '';
  }

  static bool isBagOnly(String? tankcar) => normalize(tankcar) == 'N';

  /// Full tank load (`Y`) must scan tanks at check-in. Bag-only (`N`) and
  /// partial move (`X`) do not.
  static bool requiresDepartureTankScan(String? tankcar) =>
      normalize(tankcar) == 'Y';

  static bool isBagDetailQrcode(String? qrcode) {
    final q = (qrcode ?? '').trim();
    return q == bagVirtualQrcode ||
        q == bagDisplayLabel ||
        q == bagUiLabel ||
        q == bagLegacyUiLabel ||
        q.startsWith(bagDisplayLabel) ||
        q.startsWith(bagUiLabel) ||
        q.startsWith(bagLegacyUiLabel);
  }

  static String bagRoundLabel(int bagCount) {
    final n = bagCount < 1 ? 1 : bagCount;
    if (n == 1) {
      return bagUiLabel;
    }
    return '$bagUiLabel x$n';
  }

  /// ป้ายแสดงบน UI — ถุงติดเชื้อ (รวมข้อมูลเก่า ขยะโยน / 01-0000000 / x1)
  static String bagRoundDisplayLabel(String? label) {
    final q = (label ?? '').trim();
    if (q.isEmpty || isBagDetailQrcode(q)) {
      return bagUiLabel;
    }
    return q;
  }

  /// จำนวนถุงจากป้ายรายการ เช่น "ถุงติดเชื้อ x3" / "ขยะโยน x2"
  static int bagCountFromLabel(String? label) {
    final q = (label ?? '').trim();
    if (q.isEmpty) return 0;
    final match = RegExp(r'x\s*(\d+)\s*$').firstMatch(q);
    if (match != null) {
      final n = int.tryParse(match.group(1) ?? '') ?? 0;
      return n < 1 ? 1 : n;
    }
    if (isBagDetailQrcode(q)) return 1;
    return 0;
  }
}
