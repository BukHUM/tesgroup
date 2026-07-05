import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/app_user_alert.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('resolveDialogContext returns null without widget tree', () {
    expect(AppUserAlert.resolveDialogContext(null), isNull);
  });

  test('error and info banner durations are defined', () {
    expect(AppUserAlert.errorBannerSeconds, greaterThan(0));
    expect(AppUserAlert.infoBannerSeconds, greaterThan(0));
  });
}
