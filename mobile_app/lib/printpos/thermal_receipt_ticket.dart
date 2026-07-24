import 'dart:convert';

import 'package:flutter/painting.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/printpos/thermal_receipt_weight_row.dart';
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
      await ticket.columnsLine(
        const [
          ThermalColumnCell('จำนวนถุง', widthPx: 160),
          ThermalColumnCell(
            'น้ำหนักรวม',
            widthPx: 224,
            align: TextAlign.right,
          ),
        ],
        fontSize: 20,
      );
      ticket.textAscii('--------------------------------');
      for (final item in _detailRows(data['DETAIL_WEIGHT'])) {
        final row = ThermalReceiptWeightRow.fromDetailMap(item);
        final bagCount = row.bagCount.isNotEmpty
            ? row.bagCount
            : _str(data['BAG_COUNT']);
        totalCombined += row.combinedKg;
        await ticket.columnsLine(
          [
            ThermalColumnCell(bagCount, widthPx: 160),
            ThermalColumnCell(
              sv.fnnum(row.combinedKg, 2),
              widthPx: 224,
              align: TextAlign.right,
            ),
          ],
          fontSize: 20,
        );
      }
      ticket.textAscii('--------------------------------');
      await ticket.labelValueLine(
        'รวมน้ำหนักถุงติดเชื้อ',
        sv.fnnum(totalCombined, 2),
      );
    } else {
      // คอลัมน์: ถัง=TANK_WEIGHT, มูลฝอย=WASTE_WEIGHT, รวม=TANK_WASTE_WEIGHT
      const qrW = 168;
      const tankW = 72;
      const wasteW = 72;
      const totalW = 72;
      await ticket.columnsLine(
        const [
          ThermalColumnCell('# คิวอาร์โค้ด', widthPx: qrW),
          ThermalColumnCell('ถัง', widthPx: tankW, align: TextAlign.right),
          ThermalColumnCell('มูลฝอย', widthPx: wasteW, align: TextAlign.right),
          ThermalColumnCell('รวม', widthPx: totalW, align: TextAlign.right),
        ],
        fontSize: 18,
      );
      ticket.textAscii('--------------------------------');

      for (final item in _detailRows(data['DETAIL_WEIGHT'])) {
        final row = ThermalReceiptWeightRow.fromDetailMap(item);
        if (!row.isConsistent) {
          printFlowWarn(
            'weight_row_inconsistent',
            'tank+waste!=combined',
            extra: {
              'seq': row.seq,
              'qr': row.qrcode,
              'tank': row.tankKg,
              'waste': row.wasteKg,
              'combined': row.combinedKg,
            },
          );
        }
        totalTank += row.tankKg;
        totalWaste += row.wasteKg;
        totalCombined += row.combinedKg;

        await ticket.columnsLine(
          [
            ThermalColumnCell('${row.seq}. ${row.qrcode}', widthPx: qrW),
            ThermalColumnCell(
              sv.fnnum(row.tankKg, 2),
              widthPx: tankW,
              align: TextAlign.right,
            ),
            ThermalColumnCell(
              sv.fnnum(row.wasteKg, 2),
              widthPx: wasteW,
              align: TextAlign.right,
            ),
            ThermalColumnCell(
              sv.fnnum(row.combinedKg, 2),
              widthPx: totalW,
              align: TextAlign.right,
            ),
          ],
          fontSize: 18,
        );
      }

      ticket.textAscii('--------------------------------');
      await ticket.labelValueLine('รวมน้ำหนักถัง', sv.fnnum(totalTank, 2));
      await ticket.labelValueLine('รวมน้ำหนักมูลฝอย', sv.fnnum(totalWaste, 2));
      await ticket.labelValueLine(
        'รวมน้ำหนักถัง+มูลฝอย',
        sv.fnnum(totalCombined, 2),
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
}
