import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_receipt_share_pdf.dart';
import 'package:image/image.dart' as img;

void main() {
  test('fileName sanitizes docno', () {
    expect(ThermalReceiptSharePdf.fileName(''), 'TES_slip.pdf');
    expect(ThermalReceiptSharePdf.fileName('TN-2607240005'), 'TES_slip_TN-2607240005.pdf');
    expect(ThermalReceiptSharePdf.fileName('a/b c'), 'TES_slip_a_b_c.pdf');
  });

  test('fromPreviewPng builds a non-empty PDF', () async {
    final image = img.Image(width: 40, height: 60);
    img.fill(image, color: img.ColorRgb8(255, 255, 255));
    final png = Uint8List.fromList(img.encodePng(image));

    final pdf = await ThermalReceiptSharePdf.fromPreviewPng(png);

    expect(pdf.length, greaterThan(100));
    expect(String.fromCharCodes(pdf.take(5)), '%PDF-');
  });
}
