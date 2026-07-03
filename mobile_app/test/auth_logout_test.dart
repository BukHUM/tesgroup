import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/login_session.dart';

void main() {
  test('isUnauthorizedHttpStatus detects 401 and 419', () {
    expect(isUnauthorizedHttpStatus(401), isTrue);
    expect(isUnauthorizedHttpStatus('401'), isTrue);
    expect(isUnauthorizedHttpStatus(419), isTrue);
    expect(isUnauthorizedHttpStatus(200), isFalse);
    expect(isUnauthorizedHttpStatus('500'), isFalse);
  });
}
