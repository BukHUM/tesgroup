import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/token_secure_store.dart';

void main() {
  test('isCorruptSecureReadError detects BAD_DECRYPT read failures', () {
    expect(
      TokenSecureStore.isCorruptSecureReadError(
        PlatformException(
          code: 'read',
          message:
              'javax.crypto.BadPaddingException: BAD_DECRYPT',
        ),
      ),
      isTrue,
    );
  });

  test('isCorruptSecureReadError ignores unrelated platform errors', () {
    expect(
      TokenSecureStore.isCorruptSecureReadError(
        PlatformException(code: 'write', message: 'permission denied'),
      ),
      isFalse,
    );
  });
}
