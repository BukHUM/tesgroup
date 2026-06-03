/// Thai Buddhist-era date labels (matches home dashboard style).
class ThaiDateFormat {
  ThaiDateFormat._();

  static const List<String> monthsShort = [
    'ม.ค.',
    'ก.พ.',
    'มี.ค.',
    'เม.ย.',
    'พ.ค.',
    'มิ.ย.',
    'ก.ค.',
    'ส.ค.',
    'ก.ย.',
    'ต.ค.',
    'พ.ย.',
    'ธ.ค.',
  ];

  static String formatShort(DateTime d) {
    final m = d.month;
    final month = (m >= 1 && m <= 12) ? monthsShort[m - 1] : '$m';
    return '${d.day} $month ${d.year + 543}';
  }

  /// วันที่ + เวลา สำหรับข้อความ「อัปเดตล่าสุด」บนรายการ
  static String formatLastUpdated(DateTime d) {
    final h = d.hour.toString().padLeft(2, '0');
    final min = d.minute.toString().padLeft(2, '0');
    return '${formatShort(d)} $h:$min น.';
  }

  /// Parses `doc_date` from API (`YYYY-MM-DD` or datetime prefix).
  static String formatDocDate(String docDate) {
    final raw = docDate.trim();
    if (raw.length < 10) {
      return raw;
    }
    final parsed = DateTime.tryParse(raw.substring(0, 10));
    if (parsed == null) {
      return raw;
    }
    return formatShort(parsed);
  }
}
