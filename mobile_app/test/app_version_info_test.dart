import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/app_version_info.dart';

void main() {
  test('formatDisplayLabel matches pubspec version+build', () {
    expect(
      AppVersionInfo.formatDisplayLabel('1.0.1', '2'),
      '1.0.1 (2)',
    );
    expect(
      AppVersionInfo.formatDisplayLabel('1.0.1', ''),
      '1.0.1 (2)',
    );
    expect(
      AppVersionInfo.formatDisplayLabel('1.0.1', '0'),
      '1.0.1 (2)',
    );
    expect(
      AppVersionInfo.formatDisplayLabel('', ''),
      '1.0.1 (2)',
    );
  });
}
