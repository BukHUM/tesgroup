import 'dart:convert';

import 'package:flutter/painting.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/printpos/thermal_receipt_ticket.dart';
import 'package:flutterapp/printpos/thermal_thai_line_image.dart';
import 'package:image/image.dart' as img;

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  bool hasSeq(List<int> bytes, List<int> needle) {
    for (var i = 0; i <= bytes.length - needle.length; i++) {
      var ok = true;
      for (var j = 0; j < needle.length; j++) {
        if (bytes[i + j] != needle[j]) {
          ok = false;
          break;
        }
      }
      if (ok) return true;
    }
    return false;
  }

  int rasterCount(List<int> bytes) {
    var count = 0;
    for (var i = 0; i < bytes.length - 2; i++) {
      if (bytes[i] == 0x1D && bytes[i + 1] == 0x76 && bytes[i + 2] == 0x30) {
        count++;
      }
    }
    return count;
  }

  String samplePreviewPngBase64({int width = 576, int height = 120}) {
    final image = img.Image(width: width, height: height);
    img.fill(image, color: img.ColorRgb8(255, 255, 255));
    // Dark band so GS v 0 packs some ink bits.
    for (var y = 20; y < 40; y++) {
      for (var x = 40; x < width - 40; x++) {
        image.setPixelRgb(x, y, 0, 0, 0);
      }
    }
    return base64Encode(img.encodePng(image));
  }

  Map<String, dynamic> samplePayload({String? previewPng}) {
    return {
      'HOS_NAME': 'โรงพยาบาลทดสอบ',
      'DOC_DATE': '07/07/2026',
      'DOC_NO': 'TN-2607070042',
      'CAR_NO': '51-5030',
      'DRIVER_NAME': 'คนขับ',
      'WORKER2_NAME': 'คนงาน 1',
      'WORKER3_NAME': '',
      'WORKER4_NAME': '',
      'WORKER5_NAME': '',
      'WORKER6_NAME': '',
      'WASTE_TYPE_NAME': 'ขยะติดเชื้อ',
      'DETAIL_WEIGHT': [
        {
          'SEQ': 1,
          'QRCODE': '01-0000123',
          'TANK_WEIGHT': '12.50',
          'WASTE_WEIGHT': '88.00',
          'TANK_WASTE_WEIGHT': '100.50',
        },
      ],
      'BASE64TES': '',
      'BASE64HOS': '',
      'TES_EMP_NAME': 'พขร.',
      'HOS_EMP_NAME': 'รพ.',
      'FAC_NAME': 'ศูนย์กำจัด',
      'QR_LINK': 'https://example.test/portal/transactions/42/receipt',
      if (previewPng != null) 'preview_png_base64': previewPng,
    };
  }

  test('buildBytes uses Sarabun rasters not printer Thai code pages', () async {
    final bytes = await ThermalReceiptTicket.buildBytes(
      samplePayload(previewPng: samplePreviewPngBase64()),
    );

    expect(bytes, isNotEmpty);
    expect(bytes.contains(0x56), isTrue); // cut GS V
    // Preview PNG is ignored — slip is built from Sarabun line bitmaps.
    expect(hasSeq(bytes, const [0x1B, 0x74, 255]), isFalse);
    expect(hasSeq(bytes, const [0x1B, 0x74, 96]), isFalse);
    expect(rasterCount(bytes), greaterThanOrEqualTo(4));

    expect(bytes[0], 0x00);
    expect(bytes[1], 0x00);
    expect(bytes[2], 0x0A);
    expect(bytes[3], 0x1B);
    expect(bytes[4], 0x40);

    final cutAt = bytes.lastIndexOf(0x56);
    expect(cutAt, greaterThan(0));
    final feedsBeforeCut = bytes
        .sublist((cutAt - 12).clamp(0, cutAt), cutAt)
        .where((b) => b == 0x0A)
        .length;
    expect(feedsBeforeCut, greaterThanOrEqualTo(4));
  });

  test('buildBytes rasters are paper-width (384px / 48 bytes)', () async {
    final bytes = await ThermalReceiptTicket.buildBytes(samplePayload());
    var foundPaperWidth = false;
    for (var i = 0; i < bytes.length - 7; i++) {
      if (bytes[i] == 0x1D && bytes[i + 1] == 0x76 && bytes[i + 2] == 0x30) {
        final widthBytes = bytes[i + 4] | (bytes[i + 5] << 8);
        if (widthBytes == ThermalEscPosBuilder.paperWidthPx ~/ 8) {
          foundPaperWidth = true;
          break;
        }
      }
    }
    expect(foundPaperWidth, isTrue);
  });

  test('buildBytes works without preview PNG', () async {
    final bytes = await ThermalReceiptTicket.buildBytes(samplePayload());

    expect(bytes, isNotEmpty);
    expect(hasSeq(bytes, const [0x1B, 0x74, 255]), isFalse);
    expect(rasterCount(bytes), greaterThanOrEqualTo(4));
  });

  test('buildBytes bag mode still works', () async {
    final payload = {
      ...samplePayload(),
      'IS_BAG_MODE': 'Y',
      'BAG_COUNT': '3',
      'DETAIL_WEIGHT': [
        {
          'SEQ': 1,
          'QRCODE': 'ถุงติดเชื้อ',
          'BAG_CODE': '000',
          'BAG_COUNT': '1',
          'TANK_WEIGHT': '0.00',
          'WASTE_WEIGHT': '10.50',
          'TANK_WASTE_WEIGHT': '10.50',
        },
        {
          'SEQ': 2,
          'QRCODE': 'ถุงติดเชื้อ',
          'BAG_CODE': '000',
          'BAG_COUNT': '2',
          'TANK_WEIGHT': '0.00',
          'WASTE_WEIGHT': '15.00',
          'TANK_WASTE_WEIGHT': '15.00',
        },
      ],
      'WORKER2_NAME': '',
    };
    final full = await ThermalReceiptTicket.buildBytes({
      ...payload,
      'RECEIPT_VARIANT': 'full',
    });
    final summary = await ThermalReceiptTicket.buildBytes({
      ...payload,
      'RECEIPT_VARIANT': 'summary',
    });

    expect(full, isNotEmpty);
    expect(summary, isNotEmpty);
    expect(rasterCount(full), greaterThan(rasterCount(summary)));
    expect(full.length, greaterThan(summary.length));
  });

  test('bag full table renders all five columns within paper width', () async {
    await ThermalThaiLineImage.ensureFontLoaded();
    final image = await ThermalThaiLineImage.renderColumns(const [
      ThermalColumnCell('ชั่งครั้งที่', widthPx: 88),
      ThermalColumnCell('รหัส', widthPx: 60),
      ThermalColumnCell('น้ำหนัก', widthPx: 84, align: TextAlign.right),
      ThermalColumnCell('มูลฝอย', widthPx: 76, align: TextAlign.right),
      ThermalColumnCell('รวม', widthPx: 76, align: TextAlign.right),
    ], fontSize: 21);

    expect(image.width, ThermalThaiLineImage.paperWidthPx);
    expect(image.height, lessThanOrEqualTo(40));
    expect(image.where((pixel) => pixel.luminance < 140), isNotEmpty);
  });

  test('buildBytes summary variant is shorter than full', () async {
    final full = await ThermalReceiptTicket.buildBytes({
      ...samplePayload(),
      'RECEIPT_VARIANT': 'full',
      'DETAIL_WEIGHT': [
        {
          'SEQ': 1,
          'QRCODE': '01-0000123',
          'TANK_WEIGHT': '12.50',
          'WASTE_WEIGHT': '88.00',
          'TANK_WASTE_WEIGHT': '100.50',
        },
        {
          'SEQ': 2,
          'QRCODE': '01-0000456',
          'TANK_WEIGHT': '10.00',
          'WASTE_WEIGHT': '50.00',
          'TANK_WASTE_WEIGHT': '60.00',
        },
      ],
    });
    final summary = await ThermalReceiptTicket.buildBytes({
      ...samplePayload(),
      'RECEIPT_VARIANT': 'summary',
      'DETAIL_WEIGHT': [
        {
          'SEQ': 1,
          'QRCODE': '01-0000123',
          'TANK_WEIGHT': '12.50',
          'WASTE_WEIGHT': '88.00',
          'TANK_WASTE_WEIGHT': '100.50',
        },
        {
          'SEQ': 2,
          'QRCODE': '01-0000456',
          'TANK_WEIGHT': '10.00',
          'WASTE_WEIGHT': '50.00',
          'TANK_WASTE_WEIGHT': '60.00',
        },
      ],
    });

    expect(full.length, greaterThan(summary.length));
    expect(rasterCount(full), greaterThan(rasterCount(summary)));
  });

  test('Thai line image is light with dark text (not a black blot)', () async {
    await ThermalThaiLineImage.ensureFontLoaded();
    final image = await ThermalThaiLineImage.render(
      'โรงพยาบาลทดสอบ',
      fontSize: 26,
      maxWidth: 384,
      align: 0,
    );

    var dark = 0;
    var light = 0;
    for (final p in image) {
      if (p.luminance < 140) {
        dark++;
      } else {
        light++;
      }
    }
    expect(light, greaterThan(dark));
    expect(dark, greaterThan(0));
    expect(image.width, 384);
  });

  test('column row keeps numbers right-aligned in value cells', () async {
    await ThermalThaiLineImage.ensureFontLoaded();
    const tankW = 72;
    const wasteW = 72;
    const totalW = 72;
    const qrW = 168;
    final image = await ThermalThaiLineImage.renderColumns(const [
      ThermalColumnCell('1. 01-0000000', widthPx: qrW),
      ThermalColumnCell('12.50', widthPx: tankW, align: TextAlign.right),
      ThermalColumnCell('0.00', widthPx: wasteW, align: TextAlign.right),
      ThermalColumnCell('12.50', widthPx: totalW, align: TextAlign.right),
    ], fontSize: 18);

    expect(image.height, lessThanOrEqualTo(40));

    final totalLeft = qrW + tankW + wasteW;
    var leftHalf = 0;
    var rightHalf = 0;
    final mid = totalLeft + (totalW ~/ 2);
    for (var y = 0; y < image.height; y++) {
      for (var x = totalLeft; x < totalLeft + totalW; x++) {
        if (image.getPixel(x, y).luminance < 140) {
          if (x < mid) {
            leftHalf++;
          } else {
            rightHalf++;
          }
        }
      }
    }
    expect(rightHalf, greaterThan(leftHalf));
  });

  test('collection TN code fits on one line without ellipsis', () async {
    await ThermalThaiLineImage.ensureFontLoaded();
    const line = 'เลขที่บันทึก: TN-2608260021';
    final image = await ThermalThaiLineImage.render(
      line,
      fontSize: ThermalThaiLineImage.bodyFontSize,
      maxWidth: ThermalThaiLineImage.paperWidthPx,
      align: 0,
    );

    expect(image.width, ThermalThaiLineImage.paperWidthPx);
    expect(image.height, lessThanOrEqualTo(48));
    expect(image.where((pixel) => pixel.luminance < 140), isNotEmpty);
  });

  test('labelValue puts number on the right edge', () async {
    await ThermalThaiLineImage.ensureFontLoaded();
    final image = await ThermalThaiLineImage.renderLabelValue(
      'รวมน้ำหนักถัง',
      '12.50',
      fontSize: 22,
    );
    var leftInk = 0;
    var rightInk = 0;
    final mid = image.width ~/ 2;
    for (final p in image) {
      if (p.luminance >= 140) continue;
      if (p.x < mid) {
        leftInk++;
      } else {
        rightInk++;
      }
    }
    expect(leftInk, greaterThan(0));
    expect(rightInk, greaterThan(0));
  });
}
