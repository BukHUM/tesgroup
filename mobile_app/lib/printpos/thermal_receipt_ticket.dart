import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/printpos/thermal_thai_line_image.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:image/image.dart' as img;

/// Builds ESC/POS ticket bytes for 58mm thermal receipt (legacy layout).
///
/// Thai lines are drawn with THSarabunNew then sent as small raster strips so
/// Chinese printers without Thai code-page fonts still print readable Thai.
class ThermalReceiptTicket {
  ThermalReceiptTicket._();

  static const companyShortName = 'THAI ENVIRONMENT SYSTEM GROUP';

  static Future<List<int>> buildBytes(Map<String, dynamic> data) async {
    await ThermalThaiLineImage.ensureFontLoaded();
    final sv = Services();
    final ticket = ThermalEscPosBuilder();

    final logoBytes = (await rootBundle.load('images/HEAD_TES03.jpg'))
        .buffer
        .asUint8List();
    final logo = img.decodeImage(logoBytes);
    if (logo != null) {
      ticket.image(logo);
    }

    ticket.alignCenter();
    await ticket.textLine(companyShortName);
    ticket.feed();

    ticket.textAscii('================================');
    await ticket.textLine(_str(data['HOS_NAME']));
    ticket.textAscii('================================');

    ticket.alignLeft();
    await ticket.textLine('วันที่บันทึก: ${_str(data['DOC_DATE'])}');
    await ticket.textLine('เลขที่บันทึก: ${_paddedDocNo(_str(data['DOC_NO']))}');
    await ticket.textLine('ทะเบียนรถ:   ${_str(data['CAR_NO'])}');

    ticket.textAscii('--------------------------------');
    await ticket.textLine('พนักงานขับรถ:');
    await ticket.textLine(_str(data['DRIVER_NAME']));
    ticket.textAscii('--------------------------------');
    await ticket.textLine('พนักงานเก็บขน:');

    var workerIndex = 0;
    for (final slot in [2, 3, 4, 5, 6]) {
      final name = _str(data['WORKER${slot}_NAME']);
      if (name.isEmpty) continue;
      workerIndex++;
      await ticket.textLine('$workerIndex.$name');
    }

    ticket.textAscii('--------------------------------');
    ticket.feed();
    ticket.alignCenter();
    ticket.doubleSizeOn();
    await ticket.textLine('รายการเก็บขน');
    ticket.doubleSizeOff();
    ticket.alignLeft();

    final isBagMode = _str(data['IS_BAG_MODE']).toUpperCase() == 'Y';
    var totalTank = 0.0;
    var totalWaste = 0.0;
    var totalCombined = 0.0;

    if (isBagMode) {
      await ticket.textLine('จำนวนถุง          น้ำหนักรวม');
      ticket.textAscii('--------------------------------');
      for (final item in _detailRows(data['DETAIL_WEIGHT'])) {
        final bagCount = _str(item['BAG_COUNT']).isNotEmpty
            ? _str(item['BAG_COUNT'])
            : _str(data['BAG_COUNT']);
        final combined = double.tryParse(_str(item['TANK_WASTE_WEIGHT'])) ?? 0;
        totalCombined += combined;
        await ticket.textLine(
          '${_addSpace(bagCount, 8)}  ${_addSpace(sv.fnnum(combined, 2), 10)}',
        );
      }
      ticket.textAscii('--------------------------------');
      await ticket.textLine(
        'รวมน้ำหนักถุงติดเชื้อ      ${sv.fnnum(totalCombined, 2)}',
      );
    } else {
      await ticket.textLine('# คิวอาร์โค้ด          ถัง  มูลฝอย    รวม');
      ticket.textAscii('--------------------------------');

      for (final item in _detailRows(data['DETAIL_WEIGHT'])) {
        final tank = double.tryParse(_str(item['TANK_WEIGHT'])) ?? 0;
        final waste = double.tryParse(_str(item['WASTE_WEIGHT'])) ?? 0;
        final combined = double.tryParse(_str(item['TANK_WASTE_WEIGHT'])) ?? 0;
        totalTank += tank;
        totalWaste += waste;
        totalCombined += combined;

        await ticket.textLine(
          '${_addSpace(_str(item['SEQ']), 3)}. ${_str(item['QRCODE'])}  '
          '${_addSpace(sv.fnnum(tank, 2), 5)}  '
          '${_addSpace(sv.fnnum(waste, 2), 6)}    '
          '${_addSpace(sv.fnnum(combined, 2), 6)}',
        );
      }

      ticket.textAscii('--------------------------------');
      await ticket.textLine(
        'รวมน้ำหนักถัง              ${sv.fnnum(totalTank, 2)}',
      );
      await ticket.textLine(
        'รวมน้ำหนักมูลฝอย            ${sv.fnnum(totalWaste, 2)}',
      );
      await ticket.textLine(
        'รวมน้ำหนักถัง+มูลฝอย        ${sv.fnnum(totalCombined, 2)}',
      );
    }
    ticket.textAscii('================================');

    ticket.feed();
    ticket.alignCenter();
    await ticket.textLine('พนักงานขับรถ');
    final tesImage = _decodeSignature(_str(data['BASE64TES']));
    if (tesImage != null) {
      ticket.image(img.copyResize(tesImage, height: 80));
    }
    await ticket.textLine(_str(data['TES_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    await ticket.textLine('เจ้าหน้าที่โรงพยาบาล');
    final hosImage = _decodeSignature(_str(data['BASE64HOS']));
    if (hosImage != null) {
      ticket.image(img.copyResize(hosImage, height: 80));
    }
    await ticket.textLine(_str(data['HOS_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    await ticket.textLine('ศูนย์กำจัดมูลฝอย');
    await ticket.textLine(_str(data['FAC_NAME']));
    ticket.feed();

    final qrLink = _str(data['QR_LINK']);
    if (qrLink.isNotEmpty) {
      ticket.qrcode(qrLink);
    }
    await ticket.textLine('(คิวอาร์โค้ดสำหรับพิมพ์เอกสาร ตช.)');

    ticket.cut();
    return ticket.build();
  }

  static List<Map<String, dynamic>> _detailRows(dynamic raw) {
    if (raw is List) {
      return raw
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
    if (raw is String && raw.isNotEmpty) {
      try {
        final decoded = jsonDecode(raw);
        if (decoded is List) {
          return decoded
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
        }
      } catch (_) {}
    }
    return [];
  }

  static img.Image? _decodeSignature(String base64) {
    if (base64.isEmpty) return null;
    try {
      return img.decodeImage(base64Decode(base64));
    } catch (_) {
      return null;
    }
  }

  static String _str(dynamic value) => value?.toString() ?? '';

  static String _paddedDocNo(String docNo) {
    final padded = '000000000$docNo';
    return padded.substring(padded.length - 9);
  }

  static String _addSpace(String value, int length) {
    var v = value;
    while (v.length < length) {
      v = ' $v';
    }
    return v;
  }
}
