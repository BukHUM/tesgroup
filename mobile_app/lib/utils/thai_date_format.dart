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

  /// วัน-เวลาที่สแกน — `2026-07-03 13:44:36` → `03 ก.ค. 2569 13:44 น.`
  static String formatScanDateTime(String rawValue) {
    final raw = rawValue.trim();
    if (raw.isEmpty) {
      return raw;
    }

    final parsed = _tryParseDateTime(raw);
    if (parsed == null) {
      return raw;
    }

    final m = parsed.month;
    final month = (m >= 1 && m <= 12) ? monthsShort[m - 1] : '$m';
    final day = parsed.day.toString().padLeft(2, '0');
    final h = parsed.hour.toString().padLeft(2, '0');
    final min = parsed.minute.toString().padLeft(2, '0');
    return '$day $month ${parsed.year + 543} $h:$min น.';
  }

  static DateTime? _tryParseDateTime(String raw) {
    final direct = DateTime.tryParse(raw);
    if (direct != null) {
      return direct;
    }
    if (raw.length >= 19 && raw[10] == ' ') {
      return DateTime.tryParse('${raw.substring(0, 10)}T${raw.substring(11, 19)}');
    }
    if (raw.length >= 10) {
      return DateTime.tryParse(raw.substring(0, 10));
    }
    return null;
  }
}
