import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/services.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/printpos/thermal_receipt_weight_row.dart';
import 'package:flutterapp/printpos/thermal_thai_line_image.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:image/image.dart' as img;
import 'package:qr/qr.dart';

/// Builds ESC/POS ticket bytes for 58mm thermal receipt (legacy layout).
///
/// Thai lines use Noto Sans Thai Regular at the same size as bag-table labels
/// (`จำนวนถุง` / `น้ำหนักรวม`), sent as raster strips for Chinese 58mm printers.
class ThermalReceiptTicket {
  ThermalReceiptTicket._();

  static const companyShortName = 'THAI ENVIRONMENT SYSTEM GROUP';

  static Future<List<int>> buildBytes(Map<String, dynamic> data) async {
    await ThermalThaiLineImage.ensureFontLoaded();
    final sv = Services();
    final ticket = ThermalEscPosBuilder();

    // Prime GS v 0 with a blank strip so the real logo is not the first
    // raster after init (cheap printers often dump that payload as text).
    ticket.primeRaster();

    final logo = await _loadPreparedLogo();
    if (logo != null) {
      ticket.image(logo, maxWidth: ThermalThaiLineImage.paperWidthPx);
      ticket.feed();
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
    await ticket.textLine('รายการเก็บขน');
    ticket.alignLeft();

    final isBagMode = _str(data['IS_BAG_MODE']).toUpperCase() == 'Y';
    var totalTank = 0.0;
    var totalWaste = 0.0;
    var totalCombined = 0.0;
    const labelSize = ThermalThaiLineImage.bodyFontSize;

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
        fontSize: labelSize,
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
          fontSize: labelSize,
        );
      }
      ticket.textAscii('--------------------------------');
      await ticket.labelValueLine(
        'รวมน้ำหนักถุงติดเชื้อ',
        sv.fnnum(totalCombined, 2),
        fontSize: labelSize,
      );
    } else {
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
        fontSize: labelSize,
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
          fontSize: labelSize,
        );
      }

      ticket.textAscii('--------------------------------');
      await ticket.labelValueLine(
        'รวมน้ำหนักถัง',
        sv.fnnum(totalTank, 2),
        fontSize: labelSize,
      );
      await ticket.labelValueLine(
        'รวมน้ำหนักมูลฝอย',
        sv.fnnum(totalWaste, 2),
        fontSize: labelSize,
      );
      await ticket.labelValueLine(
        'รวมน้ำหนักถัง+มูลฝอย',
        sv.fnnum(totalCombined, 2),
        fontSize: labelSize,
      );
    }
    ticket.textAscii('================================');

    ticket.feed();
    ticket.alignCenter();
    await ticket.textLine('พนักงานขับรถ');
    final tesImage = _decodeSignature(_str(data['BASE64TES']));
    if (tesImage != null) {
      ticket.image(
        _centerOnPaper(img.copyResize(tesImage, height: 80)),
        darkThreshold: 128,
      );
    }
    await ticket.textLine(_str(data['TES_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    await ticket.textLine('เจ้าหน้าที่โรงพยาบาล');
    final hosImage = _decodeSignature(_str(data['BASE64HOS']));
    if (hosImage != null) {
      ticket.image(
        _centerOnPaper(img.copyResize(hosImage, height: 80)),
        darkThreshold: 128,
      );
    }
    await ticket.textLine(_str(data['HOS_EMP_NAME']));
    ticket.textAscii('--------------------------------');

    ticket.feed();
    await ticket.textLine('ศูนย์กำจัดมูลฝอย');
    await ticket.textLine(_str(data['FAC_NAME']));
    ticket.feed();

    final qrLink = _str(data['QR_LINK']).trim();
    if (qrLink.isNotEmpty) {
      final qrImage = _renderQrRaster(qrLink);
      if (qrImage != null) {
        ticket.image(qrImage, darkThreshold: 128);
      } else {
        // Fallback for printers that support native QR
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

  /// Load the pre-baked 1-bit thermal logo (not the JPEG).
  ///
  /// Grayscale JPEG → GS v 0 is what made Chinese 58mm printers dump the
  /// payload as GBK glyphs. The PNG asset is already strict black/white at a
  /// width multiple of 8; we only center it on the 384px paper like the QR.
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

      // Force strict 1-bit even if the JPEG fallback was used.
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
    const paper = ThermalThaiLineImage.paperWidthPx;
    final canvas = img.Image(width: paper, height: src.height);
    img.fill(canvas, color: img.ColorRgb8(255, 255, 255));
    final dx = ((paper - src.width) / 2).round().clamp(0, paper);
    img.compositeImage(canvas, src, dstX: dx, dstY: 0);
    return canvas;
  }

  /// QR as raster bitmap — works on cheap Chinese printers that ignore GS ( k.
  ///
  /// Keep the bitmap ≤ ~200px tall so it fits one GS v 0 strip on 58mm printers
  /// that mishandle multi-strip rasters near the end of a job.
  static img.Image? _renderQrRaster(String data) {
    try {
      final qrCode = QrCode.fromData(
        data: data,
        errorCorrectLevel: QrErrorCorrectLevel.L,
      );
      final qrImage = QrImage(qrCode);
      const quiet = 2;
      final modules = qrImage.moduleCount;
      // Prefer module=4; shrink if a long URL makes the code too tall.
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
}
