import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/core/formatting/money.dart';
import 'package:{{PACKAGE_NAME}}/core/formatting/thai_number.dart';

void main() {
  group('Money', () {
    test('parses API decimal strings into satang', () {
      expect(Money.parseMinor('1250.00'), 125000);
      expect(Money.parseMinor('1250.5'), 125050);
      expect(Money.parseMinor('0.07'), 7);
      expect(Money.parseMinor('-3.50'), -350);
      expect(Money.parseMinor('42'), 4200);
    });

    test('rejects floats with more than 2 decimals and garbage', () {
      expect(() => Money.parseMinor('1.005'), throwsFormatException);
      expect(() => Money.parseMinor('1,250.00'), throwsFormatException);
      expect(() => Money.parseMinor(''), throwsFormatException);
    });

    test('formats satang for the API', () {
      expect(Money.formatDecimal(125000), '1250.00');
      expect(Money.formatDecimal(7), '0.07');
      expect(Money.formatDecimal(-350), '-3.50');
    });
  });

  group('ThaiNumber', () {
    test('money display', () {
      expect(ThaiNumber.money(125000), '฿1,250.00');
      expect(ThaiNumber.money(123456789), '฿1,234,567.89');
      expect(ThaiNumber.money(-350), '-฿3.50');
      expect(ThaiNumber.money(null), '—');
    });

    test('integers and decimals', () {
      expect(ThaiNumber.integer(1234), '1,234');
      expect(ThaiNumber.decimal(1250.5), '1,250.50');
      expect(ThaiNumber.integer(null), '—');
    });
  });
}
