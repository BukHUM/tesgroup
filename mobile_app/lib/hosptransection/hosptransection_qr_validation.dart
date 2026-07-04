/// ตรวจ QR ถังกับรายการโรงพยาบาล / สาย — คืน error หรือ null = ผ่าน
String? validateQrOnSite({
  required String qrCode,
  required List<Map<String, dynamic>> tankhos,
  required String zoneid,
  required String tankcar,
}) {
  var found = qrCode == '01-0000000';
  var onsite = '';

  if (!found) {
    for (final row in tankhos) {
      final qr = row['qr']?.toString() ?? '';
      if (qrCode == qr) {
        found = true;
        onsite = row['onsite']?.toString() ?? '';
        break;
      }
    }
  }

  if (!found) {
    if (tankcar == 'Y') {
      return 'ไม่มีคิวอาร์โค้ดในโรงพยาบาลนี้!!!';
    }
    found = true;
  }

  if (!found) return 'ไม่พบคิวอาร์โค้ด';

  // ตรวจสายเฉพาะเมื่อรู้ onsite จากรายการถัง (หรือถังพิเศษ 01-0000000)
  if (onsite.isNotEmpty || qrCode == '01-0000000') {
    var paramZoneId = zoneid;
    if (qrCode == '01-0000000') {
      paramZoneId = onsite;
    }
    if (paramZoneId != onsite) {
      return 'คิวอาร์โค้ดไม่ตรงสาย โปรดตรวจสอบถังเบอร์นี้!!!';
    }
  }
  return null;
}
