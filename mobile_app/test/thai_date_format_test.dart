import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/thai_date_format.dart';

void main() {
  test('formatLastUpdated includes Thai date and time', () {
    final s = ThaiDateFormat.formatLastUpdated(DateTime(2026, 6, 3, 18, 26));
    expect(s, '3 มิ.ย. 2569 18:26 น.');
  });

  test('formatScanDateTime parses API datetime with Buddhist era', () {
    expect(
      ThaiDateFormat.formatScanDateTime('2026-07-03 13:44:36'),
      '03 ก.ค. 2569 13:44 น.',
    );
  });
}
