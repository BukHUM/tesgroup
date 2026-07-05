import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_dialogs.dart';
import 'package:flutterapp/utils/app_user_alert.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('resolveCheckInPrepareDialogContext delegates to AppUserAlert', () {
    expect(resolveCheckInPrepareDialogContext(null), isNull);
    expect(
      resolveCheckInPrepareDialogContext(null),
      AppUserAlert.resolveDialogContext(null),
    );
  });
}
