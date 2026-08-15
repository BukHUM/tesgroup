/// Heuristics for check-in prepare unified continuous scan.
class CheckInPrepareQrKind {
  static const employee = 'emp';
  static const car = 'car';
  static const equipment = 'equip';
  static const tank = 'tank';
  static const unknown = 'unknown';
}

/// Guess QR kind from common prefixes (server still resolves for emp/car/equip).
String guessPrepareQrKind(String raw) {
  final qr = raw.trim().toUpperCase();
  if (qr.isEmpty) return CheckInPrepareQrKind.unknown;
  if (qr.startsWith('BIN-') || qr.startsWith('01-')) {
    return CheckInPrepareQrKind.tank;
  }
  if (qr.startsWith('INV-') ||
      qr.startsWith('PRT-') ||
      qr.startsWith('SCA-') ||
      qr.startsWith('UPS-')) {
    return CheckInPrepareQrKind.equipment;
  }
  if (qr.startsWith('03-') || qr.startsWith('CAR-')) {
    return CheckInPrepareQrKind.car;
  }
  return CheckInPrepareQrKind.unknown;
}

bool looksLikeTankPrepareQr(String raw) =>
    guessPrepareQrKind(raw) == CheckInPrepareQrKind.tank;

bool isPrepareQrNotFoundMessage(String message) {
  final m = message.trim();
  if (m.isEmpty) return false;
  return m.contains('ไม่พบรหัส QR') ||
      m.contains('ไม่พบถัง') ||
      m.contains('ไม่พบ QR') ||
      m.contains('ไม่พบรหัส');
}
