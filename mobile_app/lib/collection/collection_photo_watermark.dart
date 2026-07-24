import 'dart:typed_data';
import 'dart:ui' as ui;

import 'package:flutter/painting.dart';
import 'package:flutterapp/printpos/thermal_thai_line_image.dart';
import 'package:image/image.dart' as img;
import 'package:intl/intl.dart';

/// ฝังพิกัด + ชื่อสถานที่ลงบนรูปหลักฐานเก็บขน (มุมล่างซ้าย)
class CollectionPhotoWatermark {
  CollectionPhotoWatermark._();

  /// คืน JPEG ที่มี overlay — ถ้า decode ไม่ได้คืน bytes เดิม
  static Future<Uint8List> burn({
    required Uint8List photoBytes,
    required double latitude,
    required double longitude,
    String? placeName,
    DateTime? takenAt,
  }) async {
    img.Image? decoded;
    try {
      decoded = img.decodeImage(photoBytes);
    } catch (_) {
      return photoBytes;
    }
    if (decoded == null || decoded.width < 8 || decoded.height < 8) {
      return photoBytes;
    }

    await ThermalThaiLineImage.ensureFontLoaded();

    final lines = <String>[];
    final place = placeName?.trim() ?? '';
    if (place.isNotEmpty) {
      lines.add(place);
    }
    lines.add(
      '${latitude.toStringAsFixed(6)}, ${longitude.toStringAsFixed(6)}',
    );
    lines.add(
      DateFormat('dd/MM/yyyy HH:mm:ss').format(takenAt ?? DateTime.now()),
    );

    final overlay = await _renderOverlay(
      lines: lines,
      maxWidth: decoded.width,
    );

    final out = img.Image.from(decoded);
    final pad = (decoded.width * 0.02).round().clamp(8, 24);
    final destY = out.height - overlay.height - pad;
    final destX = pad;

    img.compositeImage(
      out,
      overlay,
      dstX: destX.clamp(0, out.width - 1),
      dstY: destY.clamp(0, out.height - 1),
    );

    return Uint8List.fromList(img.encodeJpg(out, quality: 85));
  }

  static Future<img.Image> _renderOverlay({
    required List<String> lines,
    required int maxWidth,
  }) async {
    final boxWidth = (maxWidth * 0.92).round().clamp(160, maxWidth);
    final fontSize = (maxWidth / 28).clamp(14.0, 28.0);
    final padX = (fontSize * 0.6).round().clamp(8, 16);
    final padY = (fontSize * 0.45).round().clamp(6, 12);
    final lineGap = (fontSize * 0.15).clamp(2.0, 6.0);

    final paragraphs = <ui.Paragraph>[];
    var textHeight = 0.0;
    final textMaxW = (boxWidth - padX * 2).toDouble();

    for (final line in lines) {
      final p = _buildLine(line, fontSize: fontSize)
        ..layout(ui.ParagraphConstraints(width: textMaxW));
      paragraphs.add(p);
      textHeight += p.height;
    }
    if (paragraphs.length > 1) {
      textHeight += lineGap * (paragraphs.length - 1);
    }

    final height = (textHeight + padY * 2).ceil().clamp(1, 400);
    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder);

    final bg = RRect.fromRectAndRadius(
      Rect.fromLTWH(0, 0, boxWidth.toDouble(), height.toDouble()),
      const Radius.circular(6),
    );
    canvas.drawRRect(
      bg,
      Paint()..color = const Color(0xB3000000),
    );

    var y = padY.toDouble();
    for (final p in paragraphs) {
      canvas.drawParagraph(p, Offset(padX.toDouble(), y));
      y += p.height + lineGap;
    }

    return _pictureToImage(recorder, boxWidth, height);
  }

  static ui.Paragraph _buildLine(String text, {required double fontSize}) {
    final builder = ui.ParagraphBuilder(
      ui.ParagraphStyle(
        fontFamily: ThermalThaiLineImage.fontFamily,
        fontSize: fontSize,
        height: 1.15,
        maxLines: 2,
        ellipsis: '…',
      ),
    )
      ..pushStyle(
        ui.TextStyle(
          color: const Color(0xFFFFFFFF),
          fontFamily: ThermalThaiLineImage.fontFamily,
          fontSize: fontSize,
          fontWeight: FontWeight.w600,
        ),
      )
      ..addText(text.isEmpty ? ' ' : text);
    return builder.build();
  }

  static Future<img.Image> _pictureToImage(
    ui.PictureRecorder recorder,
    int width,
    int height,
  ) async {
    final picture = recorder.endRecording();
    final uiImage = await picture.toImage(width, height);
    final bytes = await uiImage.toByteData(format: ui.ImageByteFormat.rawRgba);
    picture.dispose();
    uiImage.dispose();

    if (bytes == null) {
      return img.Image(width: width, height: 1);
    }

    final rgba = bytes.buffer.asUint8List();
    final out = img.Image(width: width, height: height, numChannels: 4);
    var i = 0;
    for (var y = 0; y < height; y++) {
      for (var x = 0; x < width; x++) {
        out.setPixelRgba(
          x,
          y,
          rgba[i],
          rgba[i + 1],
          rgba[i + 2],
          rgba[i + 3],
        );
        i += 4;
      }
    }
    return out;
  }
}
