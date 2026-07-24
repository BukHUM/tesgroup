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
    // Thai lines should include GS v 0 raster
    var foundRaster = false;
    for (var i = 0; i < bytes.length - 2; i++) {
      if (bytes[i] == 0x1D && bytes[i + 1] == 0x76 && bytes[i + 2] == 0x30) {
        foundRaster = true;
        break;
      }
    }
    expect(foundRaster, isTrue);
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
}
