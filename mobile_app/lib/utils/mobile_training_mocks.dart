import 'package:flutterapp/utils/mobile_app_policy.dart';

/// QR / weight mock values for per-user training mode (`mobile_training_mode`).
class MobileTrainingMocks {
  MobileTrainingMocks._();

  static int _equipIdx = 0;
  static int _binOntoCarIdx = 0;
  static int _weighBinIdx = 0;

  /// Special tank QR accepted by on-site validation without hospital tank list.
  static const String weighBinQr = '01-0000000';

  /// Mock QR for "ร้องขอเปลี่ยนข้อมูลถัง" — server may map to a real active tank in demo.
  static const String tankChangeQr = '01-0000003';

  /// ใช้ prefix มาตรฐานของอุปกรณ์จริง (INV-/SCA-/PRT-) เพื่อให้เซิร์ฟเวอร์
  /// จำลองได้ตรงชนิด — รหัส `04-xxxxxxx` แบบเดิมไม่มีอยู่ในระบบเลย
  static const List<String> equipmentQrCodes = [
    'INV-DEMO0001', // UPS / อินเวอร์เตอร์
    'SCA-DEMO0001', // เครื่องชั่ง
    'PRT-DEMO0001', // เครื่องพิมพ์
  ];

  static const List<String> binOntoCarQrCodes = [
    'BIN-SEED0001',
    'BIN-SEED0002',
    'BIN-SEED0003',
  ];

  static const String defaultCarQr = '03-0000019';
  static const String defaultManualWeightKg = '12.50';

  static String employeeQr(dynamic userinfo) {
    final raw = (userinfo is Map
            ? (userinfo['user_code'] ?? userinfo['uname'])
            : null)
        ?.toString()
        .trim();
    if (raw == null || raw.isEmpty) {
      return 'TESM518';
    }
    return raw.toUpperCase();
  }

  static String nextEquipmentQr() {
    final code = equipmentQrCodes[_equipIdx % equipmentQrCodes.length];
    _equipIdx++;
    return code;
  }

  static String nextBinOntoCarQr() {
    final code = binOntoCarQrCodes[_binOntoCarIdx % binOntoCarQrCodes.length];
    _binOntoCarIdx++;
    return code;
  }

  /// สุ่ม/วน QR ถังจริงจากรายการ (เช่น ถังที่ลง รพ. แล้ว) — ข้ามรหัสที่คิวไว้แล้ว
  static String nextWeighBinQrFromPool({
    required List<String> pool,
    List<String> exclude = const <String>[],
    String fallback = weighBinQr,
  }) {
    final excluded = exclude
        .map((e) => e.trim().toLowerCase())
        .where((e) => e.isNotEmpty)
        .toSet();
    final candidates = pool
        .map((e) => e.trim())
        .where((e) => e.isNotEmpty)
        .where((e) => !excluded.contains(e.toLowerCase()))
        .toList(growable: false);
    if (candidates.isEmpty) {
      return fallback;
    }
    final code = candidates[_weighBinIdx % candidates.length];
    _weighBinIdx++;
    return code;
  }

  /// Mock QR for check-in prepare scan types.
  static String forCheckinPrepareType(String typeProcess, {dynamic userinfo}) {
    switch (typeProcess) {
      case 'checkin_emp':
        return employeeQr(userinfo);
      case 'checkin_car':
        return defaultCarQr;
      case 'checkin_equip':
        return nextEquipmentQr();
      case 'tanktocar':
        return nextBinOntoCarQr();
      default:
        return weighBinQr;
    }
  }

  static String labelForCheckinPrepareType(String typeProcess) {
    switch (typeProcess) {
      case 'checkin_emp':
        return 'บัตรพนักงาน';
      case 'checkin_car':
        return 'รถ';
      case 'checkin_equip':
        return 'อุปกรณ์';
      case 'tanktocar':
        return 'ถังขึ้นรถ';
      default:
        return 'QR';
    }
  }

  @Deprecated('Use MobileAppPolicy.bypassHardwareScan')
  static bool enabled([dynamic userinfo]) =>
      MobileAppPolicy.bypassHardwareScan(userinfo);
}
