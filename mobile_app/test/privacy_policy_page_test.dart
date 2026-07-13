import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/privacy/privacy_policy_page.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  test('privacy policy URL points to mobile privacy page', () {
    expect(
      ApiConfig.privacyPolicyUrl(),
      endsWith('mobile/privacy'),
    );
  });

  test('fetchPrivacyPolicyHtml throws on non-200 response', () async {
    final client = MockClient((request) async {
      return http.Response('error', 500);
    });

    await expectLater(
      fetchPrivacyPolicyHtml(client: client),
      throwsA(isA<PrivacyPolicyLoadException>()),
    );
  });

  test('fetchPrivacyPolicyHtml returns utf8 body on success', () async {
    final client = MockClient((request) async {
      return http.Response.bytes(
        utf8.encode('<html>นโยบาย</html>'),
        200,
      );
    });

    final html = await fetchPrivacyPolicyHtml(client: client);
    expect(html, contains('นโยบาย'));
  });
}
