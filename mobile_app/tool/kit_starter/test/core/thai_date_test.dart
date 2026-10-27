import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/core/formatting/thai_date.dart';

void main() {
  group('ThaiDate', () {
    test('short date uses Buddhist year and short month', () {
      expect(ThaiDate.short(DateTime.utc(2026, 9, 29)), '29 ก.ย. 2569');
      expect(DateTime.utc(2026, 9, 29).toThaiDate(), '29 ก.ย. 2569');
    });

    test('all twelve short month names', () {
      final months = [for (var month = 1; month <= 12; month++) ThaiDate.short(DateTime.utc(2026, month, 1, 5))];
      expect(months, [
        '1 ม.ค. 2569', '1 ก.พ. 2569', '1 มี.ค. 2569', '1 เม.ย. 2569', '1 พ.ค. 2569', '1 มิ.ย. 2569', //
        '1 ก.ค. 2569', '1 ส.ค. 2569', '1 ก.ย. 2569', '1 ต.ค. 2569', '1 พ.ย. 2569', '1 ธ.ค. 2569',
      ]);
    });

    test('short date + time is shown in Asia/Bangkok (UTC+7)', () {
      expect(ThaiDate.shortDateTime(DateTime.utc(2026, 9, 29, 7, 30)), '29 ก.ย. 2569 14:30 น.');
      expect(ThaiDate.shortDateTime(DateTime.parse('2026-09-29T14:30:00+07:00')), '29 ก.ย. 2569 14:30 น.');
      expect(DateTime.utc(2026, 9, 29, 0, 5).toThaiDateTime(), '29 ก.ย. 2569 07:05 น.');
    });

    test('instant late in UTC moves to the next Bangkok day and year', () {
      expect(ThaiDate.short(DateTime.utc(2026, 9, 28, 18)), '29 ก.ย. 2569');
      expect(ThaiDate.short(DateTime.utc(2026, 12, 31, 17)), '1 ม.ค. 2570');
    });

    test('date-only values (UTC midnight) never shift day', () {
      expect(ThaiDate.short(DateTime.utc(2026, 1, 1)), '1 ม.ค. 2569');
    });

    test('long date', () {
      expect(ThaiDate.long(DateTime.utc(2026, 9, 29)), '29 กันยายน 2569');
      expect(DateTime.utc(2026, 2, 3).toThaiDateLong(), '3 กุมภาพันธ์ 2569');
    });

    test('null shows an em dash', () {
      expect(ThaiDate.short(null), '—');
      expect(ThaiDate.shortDateTime(null), '—');
      expect(ThaiDate.long(null), '—');
      expect(ThaiDate.relative(null), '—');
    });

    test('relative for activity feeds', () {
      final now = DateTime.utc(2026, 9, 29, 12);
      expect(ThaiDate.relative(now.subtract(const Duration(seconds: 20)), now: now), 'เมื่อสักครู่');
      expect(ThaiDate.relative(now.subtract(const Duration(minutes: 3)), now: now), '3 นาทีที่แล้ว');
      expect(ThaiDate.relative(now.subtract(const Duration(hours: 2)), now: now), '2 ชั่วโมงที่แล้ว');
      expect(ThaiDate.relative(now.subtract(const Duration(days: 5)), now: now), '5 วันที่แล้ว');
      expect(ThaiDate.relative(now.subtract(const Duration(days: 8)), now: now), '21 ก.ย. 2569');
    });
  });
}
