import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/thai_date_format.dart';

void main() {
  test('formatLastUpdated includes Thai date and time', () {
    final s = ThaiDateFormat.formatLastUpdated(DateTime(2026, 6, 3, 18, 26));
    expect(s, '3 มิ.ย. 2569 18:26 น.');
  });
}
