/// Transport format for dates (AGENTS.md rule 13): Gregorian ISO 8601 with `+07:00`.
/// Never send Buddhist years; never format for users here (use `ThaiDate`).
abstract final class ApiDate {
  static const Duration _offset = Duration(hours: 7);
  static final RegExp _datePattern = RegExp(r'^(\d{4})-(\d{2})-(\d{2})$');

  /// `2026-09-29T14:30:00+07:00`
  static String format(DateTime instant) {
    final local = instant.toUtc().add(_offset);
    return '${_four(local.year)}-${_two(local.month)}-${_two(local.day)}'
        'T${_two(local.hour)}:${_two(local.minute)}:${_two(local.second)}+07:00';
  }

  /// Parses an ISO 8601 instant with offset (or `Z`) into a UTC DateTime.
  /// Throws [FormatException] on invalid input.
  static DateTime parse(String value) => DateTime.parse(value).toUtc();

  static DateTime? tryParse(String? value) => value == null ? null : DateTime.tryParse(value)?.toUtc();

  /// `2026-09-29` for date-only fields (`*_date`). Uses the value's own calendar fields.
  static String formatDate(DateTime date) => '${_four(date.year)}-${_two(date.month)}-${_two(date.day)}';

  /// Parses `2026-09-29` into UTC midnight. Throws [FormatException] on invalid input.
  static DateTime parseDate(String value) {
    final match = _datePattern.firstMatch(value);
    if (match == null) throw FormatException('Expected YYYY-MM-DD', value);
    final year = int.parse(match[1]!);
    final month = int.parse(match[2]!);
    final day = int.parse(match[3]!);
    final date = DateTime.utc(year, month, day);
    if (date.month != month || date.day != day) throw FormatException('Invalid calendar date', value);
    return date;
  }

  /// Converts a date picker result (local midnight) into a date-only value (UTC midnight).
  static DateTime dateOnly(DateTime picked) => DateTime.utc(picked.year, picked.month, picked.day);

  static String _two(int value) => value.toString().padLeft(2, '0');
  static String _four(int value) => value.toString().padLeft(4, '0');
}
