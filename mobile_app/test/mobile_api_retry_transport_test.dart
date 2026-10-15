import 'dart:async';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/api/mobile_api_retry.dart';
import 'package:http/http.dart' as http;

void main() {
  test('isTransportFailure covers DNS and client socket errors', () {
    expect(
      MobileApiRetry.isTransportFailure(
        const SocketException('Failed host lookup: staging.wtms.thaien.co.th'),
      ),
      isTrue,
    );
    expect(
      MobileApiRetry.isTransportFailure(
        http.ClientException(
          "ClientException with SocketException: Failed host lookup: 'x'",
        ),
      ),
      isTrue,
    );
    expect(
      MobileApiRetry.isTransportFailure(
        TimeoutException('Future not completed'),
      ),
      isTrue,
    );
    expect(MobileApiRetry.isTransportFailure(StateError('bad json')), isFalse);
  });
}
