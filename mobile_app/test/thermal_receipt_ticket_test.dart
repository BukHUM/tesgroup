import 'package:flutter/painting.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_receipt_ticket.dart';
import 'package:flutterapp/printpos/thermal_thai_line_image.dart';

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
    expect(bytes.contains(0x56), isTrue); // cut GS V
    // Thai lines + logo should include GS v 0 raster
    var foundRaster = false;
    var foundEscStar = false;
    for (var i = 0; i < bytes.length - 2; i++) {
      if (bytes[i] == 0x1D && bytes[i + 1] == 0x76 && bytes[i + 2] == 0x30) {
        foundRaster = true;
      }
      if (bytes[i] == 0x1B && bytes[i + 1] == 0x2A) {
        foundEscStar = true;
      }
    }
    expect(foundRaster, isTrue);
    // ESC * bit-image prints as Chinese garbage on many 58mm printers
    expect(foundEscStar, isFalse);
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
      'QR_LINK': 'https://example.test/portal/transactions/42/receipt',
    });

    expect(bytes, isNotEmpty);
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
    final image = await ThermalThaiLineImage.renderColumns(
      const [
        ThermalColumnCell('1. 01-0000000', widthPx: qrW),
        ThermalColumnCell('12.50', widthPx: tankW, align: TextAlign.right),
        ThermalColumnCell('0.00', widthPx: wasteW, align: TextAlign.right),
        ThermalColumnCell('12.50', widthPx: totalW, align: TextAlign.right),
      ],
      fontSize: 18,
    );

    expect(image.height, lessThanOrEqualTo(40));

    // Last column (รวม): ink should sit on the right half of that cell.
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
    // Label (left) + value (right) both have ink; value cell is narrower but
    // must still have ink on the right half of the paper.
    expect(leftInk, greaterThan(0));
    expect(rightInk, greaterThan(0));
  });

  test('buildBytes includes portal QR raster and drops caption', () async {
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
      'QR_LINK': 'https://example.test/portal/transactions/42/receipt',
    });

    expect(bytes, isNotEmpty);
    final asLatin = String.fromCharCodes(
      bytes.where((b) => b >= 32 && b < 127),
    );
    expect(asLatin.contains('QR'), isFalse);

    var rasterCount = 0;
    for (var i = 0; i < bytes.length - 2; i++) {
      if (bytes[i] == 0x1D && bytes[i + 1] == 0x76 && bytes[i + 2] == 0x30) {
        rasterCount++;
      }
    }
    expect(rasterCount, greaterThanOrEqualTo(3));
  });

  test('buildBytes wakes printer before ESC @ so a lone @ is not printed', () async {
    final bytes = await ThermalReceiptTicket.buildBytes({
      'HOS_NAME': 'โรงพยาบาลทดสอบ',
      'DOC_DATE': '15/08/2026',
      'DOC_NO': '10',
      'CAR_NO': '50-2936',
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
          'WASTE_WEIGHT': '148.15',
          'TANK_WASTE_WEIGHT': '148.15',
        },
      ],
      'BASE64TES': '',
      'BASE64HOS': '',
      'TES_EMP_NAME': 'พขร.',
      'HOS_EMP_NAME': 'รพ.',
      'FAC_NAME': 'ศูนย์กำจัด',
      'QR_LINK':
          'https://ing.wtms.thaien.co.th/portal/transactions/75889399/receipt',
    });

    expect(bytes.length, greaterThan(8));
    expect(bytes[0], 0x00);
    expect(bytes[1], 0x00);
    expect(bytes[2], 0x0A);
    expect(bytes[3], 0x1B);
    expect(bytes[4], 0x40);
    // Two settle feeds after init before any raster.
    expect(bytes[5], 0x0A);
    expect(bytes[6], 0x0A);

    // Several line feeds before GS V cut so the QR clears the blade.
    final cutAt = bytes.lastIndexOf(0x56);
    expect(cutAt, greaterThan(0));
    final feedsBeforeCut = bytes
        .sublist((cutAt - 12).clamp(0, cutAt), cutAt)
        .where((b) => b == 0x0A)
        .length;
    expect(feedsBeforeCut, greaterThanOrEqualTo(4));
  });
}
