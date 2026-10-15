import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/core/formatting/api_date.dart';

void main() {
  group('ApiDate', () {
    test('formats instants as ISO 8601 with +07:00', () {
      expect(ApiDate.format(DateTime.utc(2026, 9, 29, 7, 30)), '2026-09-29T14:30:00+07:00');
      expect(ApiDate.format(DateTime.utc(2026, 12, 31, 18)), '2027-01-01T01:00:00+07:00');
    });

    test('parses offsets into UTC', () {
      final parsed = ApiDate.parse('2026-09-29T14:30:00+07:00');
      expect(parsed.isUtc, isTrue);
      expect(parsed, DateTime.utc(2026, 9, 29, 7, 30));
      expect(ApiDate.format(parsed), '2026-09-29T14:30:00+07:00');
    });

    test('date-only round trip as UTC midnight', () {
      final date = ApiDate.parseDate('2026-09-29');
      expect(date, DateTime.utc(2026, 9, 29));
      expect(ApiDate.formatDate(date), '2026-09-29');
      expect(ApiDate.dateOnly(DateTime(2026, 9, 29)), DateTime.utc(2026, 9, 29));
    });

    test('rejects invalid dates', () {
      expect(() => ApiDate.parseDate('2026-02-30'), throwsFormatException);
      expect(() => ApiDate.parseDate('29/09/2569'), throwsFormatException);
      expect(() => ApiDate.parse('not a date'), throwsFormatException);
      expect(ApiDate.tryParse(null), isNull);
    });
  });
}
