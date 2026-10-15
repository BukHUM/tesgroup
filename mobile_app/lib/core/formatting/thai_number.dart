import 'package:intl/intl.dart';

import 'package:{{PACKAGE_NAME}}/core/formatting/thai_date.dart';

/// Number and money display for users (`.ai/rules/70-localization.md`).
abstract final class ThaiNumber {
  static final NumberFormat _integer = NumberFormat('#,##0', 'th');
  static final NumberFormat _decimal = NumberFormat('#,##0.00', 'th');

  /// `1234` → `1,234`
  static String integer(int? value) => value == null ? ThaiDate.empty : _integer.format(value);

  /// `1250.5` → `1,250.50` (measurements, rates — not money)
  static String decimal(num? value) => value == null ? ThaiDate.empty : _decimal.format(value);

  /// Satang → `฿1,250.00`; negative → `-฿1,250.00`.
  static String money(int? satang) {
    if (satang == null) return ThaiDate.empty;
    final sign = satang < 0 ? '-' : '';
    final absolute = satang.abs();
    final baht = _integer.format(absolute ~/ 100);
    return '$sign฿$baht.${(absolute % 100).toString().padLeft(2, '0')}';
  }
}
