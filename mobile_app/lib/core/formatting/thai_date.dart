/// The ONLY place that turns dates into Thai text for users (AGENTS.md rule 13).
///
/// Output examples: `29 ก.ย. 2569`, `29 ก.ย. 2569 14:30 น.`, `29 กันยายน 2569`.
/// Display time zone is always Asia/Bangkok (fixed UTC+07:00, no DST), whatever the
/// device time zone. Date-only values are UTC midnight (see `ApiDate.parseDate`) so they
/// never move to another day.
abstract final class ThaiDate {
  static const String empty = '—';
  static const int buddhistYearOffset = 543;
  static const Duration bangkokOffset = Duration(hours: 7);

  static const List<String> shortMonths = [
    'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', //
    'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.',
  ];

  static const List<String> longMonths = [
    'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', //
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม',
  ];

  /// `29 ก.ย. 2569`
  static String short(DateTime? value) {
    if (value == null) return empty;
    final date = toBangkok(value);
    return '${date.day} ${shortMonths[date.month - 1]} ${date.year + buddhistYearOffset}';
  }

  /// `29 ก.ย. 2569 14:30 น.`
  static String shortDateTime(DateTime? value) {
    if (value == null) return empty;
    final date = toBangkok(value);
    return '${short(value)} ${_two(date.hour)}:${_two(date.minute)} น.';
  }

  /// `29 กันยายน 2569`
  static String long(DateTime? value) {
    if (value == null) return empty;
    final date = toBangkok(value);
    return '${date.day} ${longMonths[date.month - 1]} ${date.year + buddhistYearOffset}';
  }

  /// Activity feeds only: `เมื่อสักครู่`, `3 นาทีที่แล้ว`, `2 ชั่วโมงที่แล้ว`, `5 วันที่แล้ว`;
  /// older than 7 days (or in the future) falls back to [short].
  static String relative(DateTime? value, {DateTime? now}) {
    if (value == null) return empty;
    final difference = (now ?? DateTime.now()).toUtc().difference(value.toUtc());
    if (difference.isNegative || difference.inDays >= 7) return short(value);
    if (difference.inMinutes < 1) return 'เมื่อสักครู่';
    if (difference.inHours < 1) return '${difference.inMinutes} นาทีที่แล้ว';
    if (difference.inDays < 1) return '${difference.inHours} ชั่วโมงที่แล้ว';
    return '${difference.inDays} วันที่แล้ว';
  }

  /// Wall-clock fields (year…minute) of [value] in Asia/Bangkok, as a UTC-flagged DateTime.
  static DateTime toBangkok(DateTime value) => value.toUtc().add(bangkokOffset);

  static String _two(int value) => value.toString().padLeft(2, '0');
}

extension ThaiDateFormatting on DateTime {
  /// `29 ก.ย. 2569`
  String toThaiDate() => ThaiDate.short(this);

  /// `29 ก.ย. 2569 14:30 น.`
  String toThaiDateTime() => ThaiDate.shortDateTime(this);

  /// `29 กันยายน 2569`
  String toThaiDateLong() => ThaiDate.long(this);
}
