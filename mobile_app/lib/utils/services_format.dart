import 'package:intl/intl.dart';

/// Number formatting used across lists and print layouts.
String formatServiceNumber(dynamic number, int decimal) {
  const formats = <int, String>{
    0: '#,##0',
    1: '#,##0.0',
    2: '#,##0.00',
    3: '#,##0.000',
    4: '#,##0.0000',
  };
  final format = formats[decimal] ?? '#,##0.00';
  final f = NumberFormat(format, 'en_US');
  final raw = number?.toString().trim() ?? '';
  final parsed = double.tryParse(raw) ?? 0.0;
  return f.format(parsed).toString();
}
