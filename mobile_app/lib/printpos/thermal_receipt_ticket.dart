import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/services.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/printpos/thermal_receipt_weight_row.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:image/image.dart' as img;
import 'package:qr/qr.dart';

/// Builds ESC/POS ticket bytes for 58mm thermal receipt (legacy layout).
///
/// Thai text uses the printer's built-in Font A/B + Thai code pages
/// (`thai_1`=255 / `thai_2`=96) — same path as the old mobile app slip.
/// Logo, signatures, and portal QR stay as GS v 0 rasters.
class ThermalReceiptTicket {
  ThermalReceiptTicket._();

  static const companyShortName = 'THAI ENVIRONMENT SYSTEM GROUP';

  static Future<List<int>> buildBytes(Map<String, dynamic> data) async {
    final sv = Services();
    final ticket = ThermalEscPosBuilder();

    // Prime GS v 0 with a blank strip so the real logo is not the first
    // raster after init (cheap printers often dump that payload as text).
    ticket.primeRaster();

    final logo = await _loadPreparedLogo();
    if (logo != null) {
      ticket.image(logo, maxWidth: ThermalEscPosBuilder.paperWidthPx);
      ticket.feed();
    }

    ticket.alignCenter();
    ticket.textThai(companyShortName);
    ticket.feed();

    ticket.textAscii('================================');
    ticket.textThai(_str(data['HOS_NAME']));
    ticket.textAscii('================================');

    ticket.alignLeft();
    ticket.row([
      const ThermalPosColumn(
        text: 'วันที่บันทึก:',
        width: 5,
        font: ThermalPosFont.fontA,
        codePage: ThermalThaiCodePage.thai1,
      ),
      ThermalPosColumn(
        text: _str(data['DOC_DATE']),
        width: 7,
        font: ThermalPosFont.fontB,
        codePage: ThermalThaiCodePage.thai2,
      ),
    ]);
    ticket.row([
      const ThermalPosColumn(
        text: 'เลขที่บันทึก:',
        width: 5,
        font: ThermalPosFont.fontA,
        codePage: ThermalThaiCodePage.thai1,
      ),
      ThermalPosColumn(
        text: _paddedDocNo(_str(data['DOC_NO'])),
        width: 7,
        font: ThermalPosFont.fontB,
        codePage: ThermalThaiCodePage.thai2,
      ),
    ]);
    ticket.row([
      const ThermalPosColumn(
        text: 'ทะเบียนรถ:',
        width: 5,
        font: ThermalPosFont.fontA,
        codePage: ThermalThaiCodePage.thai1,
      ),
      ThermalPosColumn(
        text: _str(data['CAR_NO']),
        width: 7,
        font: ThermalPosFont.fontB,
        codePage: ThermalThaiCodePage.thai2,
      ),
    ]);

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
    ticket.textThai('รายการเก็บขน', doubleSize: true);
    ticket.alignLeft();

    final isBagMode = _str(data['IS_BAG_MODE']).toUpperCase() == 'Y';
    var totalTank = 0.0;
    var totalWaste = 0.0;
    var totalCombined = 0.0;

    if (isBagMode) {
      ticket.row([
        const ThermalPosColumn(
          text: 'จำนวนถุง',
          width: 5,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
        ),
        const ThermalPosColumn(
          text: 'น้ำหนักรวม',
          width: 7,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
          align: ThermalPosAlign.right,
        ),
      ]);
      ticket.textAscii('--------------------------------');
      for (final item in _detailRows(data['DETAIL_WEIGHT'])) {
        final row = ThermalReceiptWeightRow.fromDetailMap(item);
        final bagCount = row.bagCount.isNotEmpty
            ? row.bagCount
            : _str(data['BAG_COUNT']);
        totalCombined += row.combinedKg;
        ticket.row([
          ThermalPosColumn(
            text: bagCount,
            width: 5,
            font: ThermalPosFont.fontB,
            codePage: ThermalThaiCodePage.thai2,
          ),
          ThermalPosColumn(
            text: sv.fnnum(row.combinedKg, 2),
            width: 7,
            font: ThermalPosFont.fontB,
            codePage: ThermalThaiCodePage.thai2,
            align: ThermalPosAlign.right,
          ),
        ]);
      }
      ticket.textAscii('--------------------------------');
      ticket.row([
        const ThermalPosColumn(
          text: 'รวมน้ำหนักถุงติดเชื้อ',
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
        ),
        ThermalPosColumn(
          text: sv.fnnum(totalCombined, 2),
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
          align: ThermalPosAlign.right,
        ),
      ]);
    } else {
      ticket.row([
        const ThermalPosColumn(
          text: '# คิวอาร์โค้ด',
          width: 5,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
        ),
        const ThermalPosColumn(
          text: 'ถัง  มูลฝอย    รวม',
          width: 7,
          align: ThermalPosAlign.right,
        ),
      ]);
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

        // Legacy packed two-column line (7 + 5 = 12).
        ticket.row([
          ThermalPosColumn(
            text:
                '${_addSpace(row.seq, 3)}. ${row.qrcode}  ${_addSpace(sv.fnnum(row.tankKg, 2), 5)}  ',
            width: 7,
            font: ThermalPosFont.fontB,
            codePage: ThermalThaiCodePage.thai2,
            align: ThermalPosAlign.right,
          ),
          ThermalPosColumn(
            text:
                '${_addSpace(sv.fnnum(row.wasteKg, 2), 6)}    ${_addSpace(sv.fnnum(row.combinedKg, 2), 6)}',
            width: 5,
            align: ThermalPosAlign.right,
          ),
        ]);
      }

      ticket.textAscii('--------------------------------');
      ticket.row([
        const ThermalPosColumn(
          text: 'รวมน้ำหนักถัง',
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
        ),
        ThermalPosColumn(
          text: sv.fnnum(totalTank, 2),
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
          align: ThermalPosAlign.right,
        ),
      ]);
      ticket.row([
        const ThermalPosColumn(
          text: 'รวมน้ำหนักมูลฝอย',
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
        ),
        ThermalPosColumn(
          text: sv.fnnum(totalWaste, 2),
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
          align: ThermalPosAlign.right,
        ),
      ]);
      ticket.row([
        const ThermalPosColumn(
          text: 'รวมน้ำหนักถัง+มูลฝอย',
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
        ),
        ThermalPosColumn(
          text: sv.fnnum(totalCombined, 2),
          width: 6,
          font: ThermalPosFont.fontA,
          codePage: ThermalThaiCodePage.thai1,
          align: ThermalPosAlign.right,
        ),
      ]);
    }
    ticket.textAscii('================================');

    ticket.feed();
    ticket.alignCenter();
    ticket.textThai('พนักงานขับรถ');
    final tesImage = _decodeSignature(_str(data['BASE64TES']));
    if (tesImage != null) {
      ticket.image(
        _centerOnPaper(img.copyResize(tesImage, height: 80)),
        darkThreshold: 128,
      );
    }
    ticket.textThai(_str(data['TES_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    ticket.textThai('เจ้าหน้าที่โรงพยาบาล');
    final hosImage = _decodeSignature(_str(data['BASE64HOS']));
    if (hosImage != null) {
      ticket.image(
        _centerOnPaper(img.copyResize(hosImage, height: 80)),
        darkThreshold: 128,
      );
    }
    ticket.textThai(_str(data['HOS_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    ticket.textThai('ศูนย์กำจัดมูลฝอย');
    ticket.textThai(_str(data['FAC_NAME']));
    ticket.feed();

    final qrLink = _str(data['QR_LINK']).trim();
    if (qrLink.isNotEmpty) {
      final qrImage = _renderQrRaster(qrLink);
      if (qrImage != null) {
        ticket.image(qrImage, darkThreshold: 128);
      } else {
        ticket.qrcode(qrLink);
      }
      // Advance past the QR before cut — otherwise the blade clips the bottom.
      ticket.feed(6);
    } else {
      appDebugLog('receipt QR_LINK empty — skip portal QR');
      ticket.feed(3);
    }

    ticket.cut();
    return ticket.build();
  }

  static Future<img.Image?> _loadPreparedLogo() async {
    try {
      Uint8List? logoBytes;
      try {
        logoBytes = (await rootBundle.load('images/HEAD_TES03_thermal.png'))
            .buffer
            .asUint8List();
      } catch (_) {
        logoBytes = (await rootBundle.load('images/HEAD_TES03.jpg'))
            .buffer
            .asUint8List();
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

  static img.Image? _renderQrRaster(String data) {
    try {
      final qrCode = QrCode.fromData(
        data: data,
        errorCorrectLevel: QrErrorCorrectLevel.L,
      );
      final qrImage = QrImage(qrCode);
      const quiet = 2;
      final modules = qrImage.moduleCount;
      var module = 4;
      var size = (modules + quiet * 2) * module;
      const maxEdge = 192;
      if (size > maxEdge) {
        module = (maxEdge / (modules + quiet * 2)).floor().clamp(2, 4);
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

  static String _paddedDocNo(String docNo) {
    final padded = '000000000$docNo';
    return padded.substring(padded.length - 9);
  }

  static String _addSpace(String v, int length) {
    var out = v;
    while (out.length < length) {
      out = ' $out';
    }
    return out;
  }
}
