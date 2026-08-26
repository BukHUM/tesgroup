import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/app_version_info.dart';

void main() {
  test('formatDisplayLabel matches Play Console versionName (versionCode)', () {
    expect(AppVersionInfo.formatDisplayLabel('1.0.2', '5'), '1.0.2 (5)');
    expect(AppVersionInfo.formatDisplayLabel('1.0.2', ''), '1.0.2 (5)');
    expect(AppVersionInfo.formatDisplayLabel('1.0.2', '0'), '1.0.2 (5)');
    expect(AppVersionInfo.formatDisplayLabel('', ''), '1.0.2 (5)');
  });
}
