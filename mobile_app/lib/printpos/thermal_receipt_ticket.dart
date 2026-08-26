import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/printpos/thermal_receipt_weight_row.dart';
import 'package:flutterapp/printpos/thermal_slip_bitmap.dart';
import 'package:flutterapp/printpos/thermal_thai_line_image.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:image/image.dart' as img;
import 'package:qr/qr.dart';

/// Builds ESC/POS ticket bytes for 58mm thermal receipt.
///
/// Text uses **TH Sarabun New** line bitmaps (hardened for dark print).
/// Logo / signatures / QR stay as GS v 0 rasters — QR is **not** stroke-dilated
/// so modules stay scannable.
class ThermalReceiptTicket {
  ThermalReceiptTicket._();

  static const companyShortName = 'THAI ENVIRONMENT SYSTEM GROUP';

  /// Text / logo after [ThermalSlipBitmap.prepareForThermal] (already 1-bit).
  static const textDarkThreshold = 128;

  /// QR must stay crisp — no dilate; mid threshold only.
  static const qrDarkThreshold = 128;

  static Future<List<int>> buildBytes(Map<String, dynamic> data) async {
    appDebugLog('receipt_ticket sarabun_line_bitmaps');
    return _buildBytesWithSarabun(data);
  }

  static Future<List<int>> _buildBytesWithSarabun(
    Map<String, dynamic> data,
  ) async {
    final sv = Services();
    final ticket = ThermalEscPosBuilder();

    ticket.primeRaster();

    final logo = await _loadPreparedLogo();
    if (logo != null) {
      // Logo: harden for darkness, but skip dilate (avoids muddy brand mark).
      final prepared = ThermalSlipBitmap.prepareForThermal(
        logo,
        thickenStrokes: false,
      );
      ticket.image(prepared, darkThreshold: textDarkThreshold);
      ticket.feed();
    }

    await _printCenter(ticket, companyShortName);
    ticket.feed();

    ticket.textAscii('================================');
    await _printCenter(
      ticket,
      _str(data['HOS_NAME']),
      fontSize: ThermalThaiLineImage.titleFontSize,
    );
    ticket.textAscii('================================');

    await _printLabelValue(ticket, 'วันที่บันทึก:', _str(data['DOC_DATE']));
    // รหัส TN-yymmddxxxx ยาวเกินช่องค่าขวา — พิมพ์เต็มบรรทัด ไม่ตัดเป็น …
    await _printLeft(ticket, 'เลขที่บันทึก: ${_str(data['DOC_NO'])}');
    await _printLabelValue(ticket, 'ทะเบียนรถ:', _str(data['CAR_NO']));

    ticket.textAscii('--------------------------------');
    await _printLeft(ticket, 'พนักงานขับรถ:');
    await _printLeft(ticket, _str(data['DRIVER_NAME']));
    ticket.textAscii('--------------------------------');
    await _printLeft(ticket, 'พนักงานเก็บขน:');

    var workerIndex = 0;
    for (final slot in [2, 3, 4, 5, 6]) {
      final name = _str(data['WORKER${slot}_NAME']);
      if (name.isEmpty) continue;
      workerIndex++;
      await _printLeft(ticket, '$workerIndex.$name');
    }

    ticket.textAscii('--------------------------------');
    await _printLeft(ticket, 'ประเภทขยะ : ${_str(data['WASTE_TYPE_NAME'])}');
    ticket.textAscii('--------------------------------');
    ticket.feed();
    final isSummary = _str(data['RECEIPT_VARIANT']).toLowerCase() == 'summary';
    await _printCenter(
      ticket,
      isSummary ? 'น้ำหนักเก็บขน' : 'รายการเก็บขน',
      fontSize: ThermalThaiLineImage.titleFontSize,
    );
    await _printCenter(ticket, isSummary ? 'ฉบับย่อ' : 'ฉบับเต็ม');

    final isBagMode = _str(data['IS_BAG_MODE']).toUpperCase() == 'Y';
    final detailRows = _detailRows(data['DETAIL_WEIGHT']);
    var totalTank = 0.0;
    var totalWaste = 0.0;
    var totalCombined = 0.0;
    for (final item in detailRows) {
      final row = ThermalReceiptWeightRow.fromDetailMap(item);
      totalTank += row.tankKg;
      totalWaste += row.wasteKg;
      totalCombined += row.combinedKg;
    }

    if (isSummary) {
      if (isBagMode) {
        await _printLabelValue(
          ticket,
          'จำนวนครั้งที่ชั่ง',
          '${detailRows.length}',
        );
        ticket.textAscii('--------------------------------');
        await _printLabelValue(
          ticket,
          'รวมน้ำหนักถุงติดเชื้อ',
          sv.fnnum(totalCombined, 2),
        );
      } else {
        await _printLabelValue(
          ticket,
          'จำนวนถังที่ชั่ง',
          '${detailRows.length}',
        );
        ticket.textAscii('--------------------------------');
        await _printLabelValue(ticket, 'รวมน้ำหนักถัง', sv.fnnum(totalTank, 2));
        await _printLabelValue(
          ticket,
          'รวมน้ำหนักมูลฝอย',
          sv.fnnum(totalWaste, 2),
        );
        await _printLabelValue(
          ticket,
          'รวมน้ำหนักถัง+มูลฝอย',
          sv.fnnum(totalCombined, 2),
        );
      }
    } else if (isBagMode) {
      await _printColumns(ticket, const [
        ThermalColumnCell('ชั่งครั้งที่', widthPx: 88),
        ThermalColumnCell('รหัส', widthPx: 60),
        ThermalColumnCell('น้ำหนัก', widthPx: 84, align: TextAlign.right),
        ThermalColumnCell('มูลฝอย', widthPx: 76, align: TextAlign.right),
        ThermalColumnCell('รวม', widthPx: 76, align: TextAlign.right),
      ], fontSize: 21);
      ticket.textAscii('--------------------------------');
      var roundIndex = 0;
      for (final item in detailRows) {
        roundIndex++;
        final row = ThermalReceiptWeightRow.fromDetailMap(item);
        final seq = row.seq.isEmpty ? '$roundIndex' : row.seq;
        final bagCode = row.bagCode.isEmpty ? '000' : row.bagCode;
        await _printColumns(ticket, [
          ThermalColumnCell(seq, widthPx: 88),
          ThermalColumnCell(bagCode, widthPx: 60),
          // ไม่มีการชั่งน้ำหนักถุงแยก — แสดง 00 ตามแบบฟอร์ม
          const ThermalColumnCell('00', widthPx: 84, align: TextAlign.right),
          ThermalColumnCell(
            sv.fnnum(row.wasteKg, 2),
            widthPx: 76,
            align: TextAlign.right,
          ),
          ThermalColumnCell(
            sv.fnnum(row.combinedKg, 2),
            widthPx: 76,
            align: TextAlign.right,
          ),
        ], fontSize: 24);
      }
      ticket.textAscii('--------------------------------');
      await _printLabelValue(
        ticket,
        'รวมน้ำหนักถุงติดเชื้อ',
        sv.fnnum(totalCombined, 2),
      );
    } else {
      await _printColumns(ticket, const [
        ThermalColumnCell('# คิวอาร์โค้ด', widthPx: 168),
        ThermalColumnCell('ถัง', widthPx: 72, align: TextAlign.right),
        ThermalColumnCell('มูลฝอย', widthPx: 72, align: TextAlign.right),
        ThermalColumnCell('รวม', widthPx: 72, align: TextAlign.right),
      ]);
      ticket.textAscii('--------------------------------');

      for (final item in detailRows) {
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
        final label = '${row.seq}. ${row.qrcode}';
        await _printColumns(ticket, [
          ThermalColumnCell(label, widthPx: 168),
          ThermalColumnCell(
            sv.fnnum(row.tankKg, 2),
            widthPx: 72,
            align: TextAlign.right,
          ),
          ThermalColumnCell(
            sv.fnnum(row.wasteKg, 2),
            widthPx: 72,
            align: TextAlign.right,
          ),
          ThermalColumnCell(
            sv.fnnum(row.combinedKg, 2),
            widthPx: 72,
            align: TextAlign.right,
          ),
        ]);
      }

      ticket.textAscii('--------------------------------');
      await _printLabelValue(ticket, 'รวมน้ำหนักถัง', sv.fnnum(totalTank, 2));
      await _printLabelValue(
        ticket,
        'รวมน้ำหนักมูลฝอย',
        sv.fnnum(totalWaste, 2),
      );
      await _printLabelValue(
        ticket,
        'รวมน้ำหนักถัง+มูลฝอย',
        sv.fnnum(totalCombined, 2),
      );
    }
    ticket.textAscii('================================');

    ticket.feed();
    await _printCenter(ticket, 'พนักงานขับรถ');
    final tesImage = _decodeSignature(_str(data['BASE64TES']));
    if (tesImage != null) {
      ticket.image(
        _centerOnPaper(img.copyResize(tesImage, height: 80)),
        darkThreshold: textDarkThreshold,
      );
    }
    await _printCenter(ticket, _str(data['TES_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    await _printCenter(ticket, 'เจ้าหน้าที่โรงพยาบาล');
    final hosImage = _decodeSignature(_str(data['BASE64HOS']));
    if (hosImage != null) {
      ticket.image(
        _centerOnPaper(img.copyResize(hosImage, height: 80)),
        darkThreshold: textDarkThreshold,
      );
    }
    await _printCenter(ticket, _str(data['HOS_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    await _printCenter(ticket, 'ศูนย์กำจัดมูลฝอย');
    await _printCenter(ticket, _str(data['FAC_NAME']));
    ticket.feed();

    final qrLink = _str(data['QR_LINK']).trim();
    if (qrLink.isNotEmpty) {
      final qrImage = _renderQrRaster(qrLink);
      if (qrImage != null) {
        // Intentionally no ThermalSlipBitmap dilate — keeps modules scannable.
        ticket.image(qrImage, darkThreshold: qrDarkThreshold);
      } else {
        ticket.qrcode(qrLink);
      }
      ticket.feed(6);
    } else {
      appDebugLog('receipt QR_LINK empty — skip portal QR');
      ticket.feed(3);
    }

    ticket.cut();
    return ticket.build();
  }

  static Future<void> _printLeft(
    ThermalEscPosBuilder ticket,
    String text, {
    double fontSize = ThermalThaiLineImage.bodyFontSize,
  }) async {
    ticket.alignLeft();
    await _printSarabunBitmap(
      ticket,
      await ThermalThaiLineImage.render(text, fontSize: fontSize, align: 0),
    );
  }

  static Future<void> _printCenter(
    ThermalEscPosBuilder ticket,
    String text, {
    double fontSize = ThermalThaiLineImage.bodyFontSize,
  }) async {
    ticket.alignCenter();
    await _printSarabunBitmap(
      ticket,
      await ThermalThaiLineImage.render(text, fontSize: fontSize, align: 1),
    );
  }

  static Future<void> _printLabelValue(
    ThermalEscPosBuilder ticket,
    String label,
    String value,
  ) async {
    ticket.alignLeft();
    await _printSarabunBitmap(
      ticket,
      await ThermalThaiLineImage.renderLabelValue(label, value),
    );
  }

  static Future<void> _printColumns(
    ThermalEscPosBuilder ticket,
    List<ThermalColumnCell> columns, {
    double fontSize = ThermalThaiLineImage.bodyFontSize,
  }) async {
    ticket.alignLeft();
    await _printSarabunBitmap(
      ticket,
      await ThermalThaiLineImage.renderColumns(columns, fontSize: fontSize),
    );
  }

  /// Text path — 1-bit harden only (no stroke dilate; avoids stacked glyphs).
  static Future<void> _printSarabunBitmap(
    ThermalEscPosBuilder ticket,
    img.Image raw,
  ) async {
    final prepared = ThermalSlipBitmap.prepareForThermal(
      raw,
      thickenStrokes: false,
    );
    ticket.image(prepared, darkThreshold: textDarkThreshold);
  }

  static Future<img.Image?> _loadPreparedLogo() async {
    try {
      Uint8List? logoBytes;
      try {
        logoBytes = (await rootBundle.load(
          'images/HEAD_TES03_thermal.png',
        )).buffer.asUint8List();
      } catch (_) {
        logoBytes = (await rootBundle.load(
          'images/HEAD_TES03.jpg',
        )).buffer.asUint8List();
      }
      final decoded = img.decodeImage(logoBytes);
      if (decoded == null) {
        printFlowWarn('receipt_logo', 'decode_failed');
        return null;
      }

      final bw = img.Image(width: decoded.width, height: decoded.height);
      for (final p in decoded) {
        final v = p.luminance < 160 ? 0 : 255;
        bw.setPixelRgb(p.x, p.y, v, v, v);
      }

      return _centerOnPaper(bw);
    } catch (e) {
      printFlowWarn('receipt_logo', 'exception:$e');
      return null;
    }
  }

  static img.Image _centerOnPaper(img.Image src) {
    const paper = ThermalEscPosBuilder.paperWidthPx;
    final canvas = img.Image(width: paper, height: src.height);
    img.fill(canvas, color: img.ColorRgb8(255, 255, 255));
    final dx = ((paper - src.width) / 2).round().clamp(0, paper);
    img.compositeImage(canvas, src, dstX: dx, dstY: 0);
    return canvas;
  }

  /// Crisp QR — solid modules, quiet zone, no morphological thicken.
  static img.Image? _renderQrRaster(String data) {
    try {
      final qrCode = QrCode.fromData(
        data: data,
        errorCorrectLevel: QrErrorCorrectLevel.M,
      );
      final qrImage = QrImage(qrCode);
      const quiet = 3;
      final modules = qrImage.moduleCount;
      var module = 5;
      var size = (modules + quiet * 2) * module;
      const maxEdge = 200;
      if (size > maxEdge) {
        module = (maxEdge / (modules + quiet * 2)).floor().clamp(3, 5);
        size = (modules + quiet * 2) * module;
      }
      final raw = img.Image(width: size, height: size);
      img.fill(raw, color: img.ColorRgb8(255, 255, 255));
      for (var y = 0; y < modules; y++) {
        for (var x = 0; x < modules; x++) {
          if (!qrImage.isDark(y, x)) continue;
          final x0 = (x + quiet) * module;
          final y0 = (y + quiet) * module;
          for (var dy = 0; dy < module; dy++) {
            for (var dx = 0; dx < module; dx++) {
              raw.setPixelRgb(x0 + dx, y0 + dy, 0, 0, 0);
            }
          }
        }
      }
      return _centerOnPaper(raw);
    } catch (e) {
      printFlowWarn('receipt_qr_raster', 'exception:$e');
      return null;
    }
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
}
