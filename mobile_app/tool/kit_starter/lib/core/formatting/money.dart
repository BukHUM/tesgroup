/// Money is an `int` in minor units (satang) everywhere in Dart (`.ai/rules/20-data.md`).
/// The API sends decimal strings such as `"1250.00"`. Never use `double` for money.
abstract final class Money {
  static final RegExp _decimalPattern = RegExp(r'^(-?)(\d+)(?:\.(\d{1,2}))?$');

  /// `"1250.00"` → `125000`, `"-3.5"` → `-350`. Throws [FormatException] on invalid input.
  static int parseMinor(String value) {
    final match = _decimalPattern.firstMatch(value.trim());
    if (match == null) throw FormatException('Invalid money amount', value);
    final whole = int.parse(match[2]!);
    final fraction = int.parse((match[3] ?? '0').padRight(2, '0'));
    final amount = whole * 100 + fraction;
    return match[1] == '-' ? -amount : amount;
  }

  /// `125000` → `"1250.00"` (API format, no grouping).
  static String formatDecimal(int minor) {
    final sign = minor < 0 ? '-' : '';
    final absolute = minor.abs();
    return '$sign${absolute ~/ 100}.${(absolute % 100).toString().padLeft(2, '0')}';
  }
}
