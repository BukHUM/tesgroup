import 'package:flutterapp/hospitals/hospitals.model.dart';

/// จัดกลุ่มรายการเก็บขนตาม [serverToday] (`YYYY-MM-DD` จาก API).
///
/// - `today` — เฉพาะ doc_date เท่ากับวันที่เซิร์ฟเวอร์
/// - `scheduled` — doc_date ก่อนวันนี้ (งานค้างตามนัด)
/// - ไม่แสดง doc_date หลังวันนี้ (เช่น เม.ย. 2570 / ปีถัดไป)
List<HospitalsModel> filterHospitalCollectionByServerToday(
  List<HospitalsModel> items,
  String serverToday,
) {
  final today = _normalizeYmd(serverToday);
  if (today.isEmpty) {
    return items;
  }

  final out = <HospitalsModel>[];
  for (final e in items) {
    final doc = _normalizeYmd(e.docdate);
    if (doc.isEmpty) {
      continue;
    }
    if (doc.compareTo(today) > 0) {
      continue;
    }
    if (doc == today) {
      e.listGroup = 'today';
      out.add(e);
    } else if (doc.compareTo(today) < 0) {
      e.listGroup = 'scheduled';
      out.add(e);
    }
  }
  return out;
}

String _normalizeYmd(String raw) {
  final s = raw.trim();
  if (s.length >= 10) {
    return s.substring(0, 10);
  }
  return '';
}

/// วันที่เครื่อง (Gregorian) สำหรับเทียบกับ cache
String deviceTodayYmd() {
  final n = DateTime.now();
  final y = n.year.toString().padLeft(4, '0');
  final m = n.month.toString().padLeft(2, '0');
  final d = n.day.toString().padLeft(2, '0');
  return '$y-$m-$d';
}
