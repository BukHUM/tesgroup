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

/// ตรวจ QR ก่อนเข้าคิวชั่ง (รวมซ้ำในรายการที่บันทึกแล้ว / ในคิวรอบนี้)
String? validateQrForWeighQueue({
  required String qrCode,
  required List<Map<String, dynamic>> tankhos,
  required String zoneid,
  required String tankcar,
  required List<String> alreadyQueued,
  required bool Function(String qr) isDuplicateInSavedLines,
  bool skipHospitalChecks = false,
}) {
  final qr = qrCode.trim();
  if (qr.isEmpty) {
    return 'คิวอาร์ว่าง';
  }

  final needle = qr.toLowerCase();
  for (final queued in alreadyQueued) {
    if (queued.trim().toLowerCase() == needle) {
      return 'ถังนี้อยู่ในคิวชั่งแล้ว';
    }
  }

  if (isDuplicateInSavedLines(qr)) {
    return 'ถังนี้ชั่งบันทึกแล้วในรายการนี้';
  }

  if (skipHospitalChecks) {
    return null;
  }

  return validateQrOnSite(
    qrCode: qr,
    tankhos: tankhos,
    zoneid: zoneid,
    tankcar: tankcar,
  );
}
