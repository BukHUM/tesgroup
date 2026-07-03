import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_dialogs.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('resolveCheckInPrepareDialogContext returns null without widget tree', () {
    expect(resolveCheckInPrepareDialogContext(null), isNull);
  });
}
