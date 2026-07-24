import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:image/image.dart' as img;

/// Builds ESC/POS ticket bytes for 58mm thermal receipt (legacy layout).
class ThermalReceiptTicket {
  ThermalReceiptTicket._();

  static const companyShortName = 'THAI ENVIRONMENT SYSTEM GROUP';

  static Future<List<int>> buildBytes(Map<String, dynamic> data) async {
    // Prefer raster preview (Thai font baked in). Chinese 58mm printers often
    // lack TIS-620 and render Thai code-page bytes as Chinese glyphs.
    final previewBytes = await _buildFromPreviewPng(data);
    if (previewBytes != null) {
      return previewBytes;
    }
    return _buildEscPosText(data);
  }

  static Future<List<int>?> _buildFromPreviewPng(Map<String, dynamic> data) async {
    final b64 = _str(data['preview_png_base64']);
    if (b64.isEmpty) {
      return null;
    }
    try {
      final png = base64Decode(b64);
      final decoded = img.decodeImage(png);
      if (decoded == null) {
        return null;
      }
      final ticket = ThermalEscPosBuilder();
      ticket.imageRaster(decoded, maxWidth: 384);
      ticket.feed(2);
      ticket.cut();
      return ticket.build();
    } catch (_) {
      return null;
    }
  }

  static Future<List<int>> _buildEscPosText(Map<String, dynamic> data) async {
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
    ticket.textThai(companyShortName);
    ticket.feed();

    ticket.textAscii('================================');
    ticket.textThai(_str(data['HOS_NAME']));
    ticket.textAscii('================================');

    ticket.alignLeft();
    ticket.textThai('วันที่บันทึก: ${_str(data['DOC_DATE'])}');
    ticket.textThai('เลขที่บันทึก: ${_paddedDocNo(_str(data['DOC_NO']))}');
    ticket.textThai('ทะเบียนรถ:   ${_str(data['CAR_NO'])}');

    ticket.textAscii('--------------------------------');
    ticket.textThai('พนักงานขับรถ:');
    ticket.textThai(_str(data['DRIVER_NAME']));
    ticket.textAscii('--------------------------------');
    ticket.textThai('พนักงานเก็บขน:');

    var workerIndex = 0;
    for (final slot in [2, 3, 4, 5, 6]) {
      final name = _str(data['WORKER${slot}_NAME']);
      if (name.isEmpty) continue;
      workerIndex++;
      ticket.textThai('$workerIndex.$name');
    }

    ticket.textAscii('--------------------------------');
    ticket.feed();
    ticket.alignCenter();
    ticket.doubleSizeOn();
    ticket.textThai('รายการเก็บขน');
    ticket.doubleSizeOff();
    ticket.alignLeft();

    final isBagMode = _str(data['IS_BAG_MODE']).toUpperCase() == 'Y';
    var totalTank = 0.0;
    var totalWaste = 0.0;
    var totalCombined = 0.0;

    if (isBagMode) {
      ticket.textThai('จำนวนถุง          น้ำหนักรวม');
      ticket.textAscii('--------------------------------');
      for (final item in _detailRows(data['DETAIL_WEIGHT'])) {
        final bagCount = _str(item['BAG_COUNT']).isNotEmpty
            ? _str(item['BAG_COUNT'])
            : _str(data['BAG_COUNT']);
        final combined = double.tryParse(_str(item['TANK_WASTE_WEIGHT'])) ?? 0;
        totalCombined += combined;
        ticket.textThai(
          '${_addSpace(bagCount, 8)}  ${_addSpace(sv.fnnum(combined, 2), 10)}',
        );
      }
      ticket.textAscii('--------------------------------');
      ticket.textThai('รวมน้ำหนักถุงติดเชื้อ      ${sv.fnnum(totalCombined, 2)}');
    } else {
      ticket.textThai('# คิวอาร์โค้ด          ถัง  มูลฝอย    รวม');
      ticket.textAscii('--------------------------------');

      for (final item in _detailRows(data['DETAIL_WEIGHT'])) {
        final tank = double.tryParse(_str(item['TANK_WEIGHT'])) ?? 0;
        final waste = double.tryParse(_str(item['WASTE_WEIGHT'])) ?? 0;
        final combined = double.tryParse(_str(item['TANK_WASTE_WEIGHT'])) ?? 0;
        totalTank += tank;
        totalWaste += waste;
        totalCombined += combined;

        ticket.textThai(
          '${_addSpace(_str(item['SEQ']), 3)}. ${_str(item['QRCODE'])}  '
          '${_addSpace(sv.fnnum(tank, 2), 5)}  '
          '${_addSpace(sv.fnnum(waste, 2), 6)}    '
          '${_addSpace(sv.fnnum(combined, 2), 6)}',
        );
      }

      ticket.textAscii('--------------------------------');
      ticket.textThai('รวมน้ำหนักถัง              ${sv.fnnum(totalTank, 2)}');
      ticket.textThai('รวมน้ำหนักมูลฝอย            ${sv.fnnum(totalWaste, 2)}');
      ticket.textThai('รวมน้ำหนักถัง+มูลฝอย        ${sv.fnnum(totalCombined, 2)}');
    }
    ticket.textAscii('================================');

    ticket.feed();
    ticket.alignCenter();
    ticket.textThai('พนักงานขับรถ');
    final tesImage = _decodeSignature(_str(data['BASE64TES']));
    if (tesImage != null) {
      ticket.image(img.copyResize(tesImage, height: 80));
    }
    ticket.textThai(_str(data['TES_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    ticket.textThai('เจ้าหน้าที่โรงพยาบาล');
    final hosImage = _decodeSignature(_str(data['BASE64HOS']));
    if (hosImage != null) {
      ticket.image(img.copyResize(hosImage, height: 80));
    }
    ticket.textThai(_str(data['HOS_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    ticket.textThai('ศูนย์กำจัดมูลฝอย');
    ticket.textThai(_str(data['FAC_NAME']));
    ticket.feed();

    final qrLink = _str(data['QR_LINK']);
    if (qrLink.isNotEmpty) {
      ticket.qrcode(qrLink);
    }
    ticket.textThai('(คิวอาร์โค้ดสำหรับพิมพ์เอกสาร ตช.)');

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
