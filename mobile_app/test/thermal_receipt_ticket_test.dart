import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_receipt_ticket.dart';
import 'package:image/image.dart' as img;

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('buildBytes returns non-empty ESC/POS with cut command', () async {
    final bytes = await ThermalReceiptTicket.buildBytes({
      'HOS_NAME': 'โรงพยาบาลทดสอบ',
      'DOC_DATE': '07/07/2026',
      'DOC_NO': '42',
      'CAR_NO': '51-5030',
      'DRIVER_NAME': 'คนขับ',
      'WORKER2_NAME': 'คนงาน 1',
      'WORKER3_NAME': '',
      'WORKER4_NAME': '',
      'WORKER5_NAME': '',
      'WORKER6_NAME': '',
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
    });

    expect(bytes, isNotEmpty);
    expect(bytes.indexOf(0x1D) >= 0 && bytes.contains(0x56), isTrue);
  });

  test('buildBytes bag mode uses bag layout', () async {
    final bytes = await ThermalReceiptTicket.buildBytes({
      'HOS_NAME': 'โรงพยาบาลทดสอบ',
      'DOC_DATE': '07/07/2026',
      'DOC_NO': '42',
      'CAR_NO': '51-5030',
      'DRIVER_NAME': 'คนขับ',
      'WORKER2_NAME': '',
      'WORKER3_NAME': '',
      'WORKER4_NAME': '',
      'WORKER5_NAME': '',
      'WORKER6_NAME': '',
      'IS_BAG_MODE': 'Y',
      'BAG_COUNT': '3',
      'DETAIL_WEIGHT': [
        {
          'SEQ': 1,
          'QRCODE': 'ถุงติดเชื้อ',
          'BAG_COUNT': '3',
          'TANK_WEIGHT': '0.00',
          'WASTE_WEIGHT': '25.50',
          'TANK_WASTE_WEIGHT': '25.50',
        },
      ],
      'BASE64TES': '',
      'BASE64HOS': '',
      'TES_EMP_NAME': 'พขร.',
      'HOS_EMP_NAME': 'รพ.',
      'FAC_NAME': 'ศูนย์กำจัด',
      'QR_LINK': '',
    });

    expect(bytes, isNotEmpty);
  });

  test('buildBytes prefers preview PNG raster over Thai code-page text', () async {
    final image = img.Image(width: 64, height: 32);
    img.fill(image, color: img.ColorRgb8(255, 255, 255));
    img.fillRect(
      image,
      x1: 8,
      y1: 8,
      x2: 40,
      y2: 20,
      color: img.ColorRgb8(0, 0, 0),
    );
    final b64 = base64Encode(img.encodePng(image));

    final bytes = await ThermalReceiptTicket.buildBytes({
      'HOS_NAME': 'โรงพยาบาลทดสอบ',
      'preview_png_base64': b64,
    });

    expect(bytes, isNotEmpty);
    // GS v 0 raster marker
    var foundRaster = false;
    for (var i = 0; i < bytes.length - 2; i++) {
      if (bytes[i] == 0x1D && bytes[i + 1] == 0x76 && bytes[i + 2] == 0x30) {
        foundRaster = true;
        break;
      }
    }
    expect(foundRaster, isTrue);
  });
}
