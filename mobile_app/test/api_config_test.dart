import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/config/api_config.dart';

void main() {
  group('ApiConfig', () {
    test('normalizedRoot ends with single slash', () {
      final r = ApiConfig.normalizedRoot();
      expect(r, isNotEmpty);
      expect(r.endsWith('/'), isTrue);
    });

    test('rootWithoutTrailingSlash has no trailing slash', () {
      final r = ApiConfig.rootWithoutTrailingSlash();
      expect(r, isNotEmpty);
      expect(r.endsWith('/'), isFalse);
    });
  });
}
