import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/thai_date_format.dart';

void main() {
  test('formatDocDate parses ISO date to Thai BE', () {
    expect(
      ThaiDateFormat.formatDocDate('2027-05-22 00:00:00'),
      '22 พ.ค. 2570',
    );
  });
}
