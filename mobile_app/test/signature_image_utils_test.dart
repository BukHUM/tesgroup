import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/signature/signature_image_utils.dart';

void main() {
  test('marker Y is not decoded as image', () {
    expect(SignatureImageUtils.isMarkerOnly('Y'), isTrue);
    expect(SignatureImageUtils.looksLikeBase64Image('Y'), isFalse);
    expect(SignatureImageUtils.tryDecode('Y'), isNull);
  });

  test('valid base64 png decodes', () {
    const pngHeader = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    final bytes = SignatureImageUtils.tryDecode(pngHeader);
    expect(bytes, isNotNull);
    expect(bytes!.isNotEmpty, isTrue);
  });

  test('short strings are not treated as images', () {
    expect(SignatureImageUtils.tryDecode(base64.encode([1, 2, 3])), isNull);
  });
}
