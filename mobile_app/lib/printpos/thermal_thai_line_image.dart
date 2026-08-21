import 'dart:ui' as ui;

import 'package:flutter/painting.dart';
import 'package:flutter/services.dart';
import 'package:image/image.dart' as img;

/// One cell in a fixed-width thermal table row.
class ThermalColumnCell {
  const ThermalColumnCell(
    this.text, {
    required this.widthPx,
    this.align = TextAlign.left,
  });

  final String text;
  final int widthPx;
  final TextAlign align;
}

/// Renders thermal slip text as bitmaps with **TH Sarabun New**
/// (same face as web thermal PNG / server slips).
class ThermalThaiLineImage {
  ThermalThaiLineImage._();

  static const fontFamily = 'THSarabunNewThermalPrint';
  static const assetPath = 'images/fonts/THSarabunNew.ttf';
  static const paperWidthPx = 384;

  /// Body size — Sarabun reads smaller than Noto at the same pt.
  static const double bodyFontSize = 26;

  static const double titleFontSize = 32;

  static bool _fontReady = false;

  static Future<void> ensureFontLoaded() async {
    if (_fontReady) return;
    final data = await rootBundle.load(assetPath);
    final loader = FontLoader(fontFamily)..addFont(Future.value(data));
    await loader.load();
    _fontReady = true;
  }

  /// [align]: 0=left, 1=center, 2=right (ESC/POS style).
  static Future<img.Image> render(
    String text, {
    double fontSize = bodyFontSize,
    int maxWidth = paperWidthPx,
    int align = 0,
    FontWeight fontWeight = FontWeight.w600,
  }) async {
    await ensureFontLoaded();
    final line = text.isEmpty ? ' ' : text;

    final textAlign = switch (align) {
      1 => TextAlign.center,
      2 => TextAlign.right,
      _ => TextAlign.left,
    };

    return _paintParagraph(
      line,
      fontSize: fontSize,
      maxWidth: maxWidth,
      textAlign: textAlign,
      maxLines: 6,
      fontWeight: fontWeight,
    );
  }

  /// Fixed-width columns so headers and values stay on one line and align.
  static Future<img.Image> renderColumns(
    List<ThermalColumnCell> columns, {
    double fontSize = bodyFontSize,
    int maxWidth = paperWidthPx,
    FontWeight fontWeight = FontWeight.w600,
  }) async {
    await ensureFontLoaded();
    if (columns.isEmpty) {
      return img.Image(width: maxWidth, height: 1);
    }

    final cells = <({ThermalColumnCell cell, ui.Paragraph paragraph})>[];
    var maxHeight = 1.0;
    for (final col in columns) {
      final paragraph = _buildParagraph(
        col.text.isEmpty ? ' ' : col.text,
        fontSize: fontSize,
        textAlign: col.align,
        maxLines: 1,
        fontWeight: fontWeight,
      )..layout(ui.ParagraphConstraints(width: col.widthPx.toDouble()));
      if (paragraph.height > maxHeight) maxHeight = paragraph.height;
      cells.add((cell: col, paragraph: paragraph));
    }

    final height = maxHeight.ceil().clamp(1, 120);
    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder);
    canvas.drawColor(const Color(0xFFFFFFFF), BlendMode.src);

    var x = 0.0;
    for (final entry in cells) {
      canvas.drawParagraph(entry.paragraph, Offset(x, 0));
      x += entry.cell.widthPx;
    }

    return _pictureToImage(recorder, maxWidth, height);
  }

  /// Label on the left, numeric value right-aligned on the same line.
  static Future<img.Image> renderLabelValue(
    String label,
    String value, {
    double fontSize = bodyFontSize,
    int maxWidth = paperWidthPx,
    FontWeight fontWeight = FontWeight.w600,
  }) async {
    await ensureFontLoaded();
    final valueWidth = (maxWidth * 0.32).round().clamp(80, 140);
    final labelWidth = maxWidth - valueWidth;
    return renderColumns(
      [
        ThermalColumnCell(label, widthPx: labelWidth),
        ThermalColumnCell(
          value,
          widthPx: valueWidth,
          align: TextAlign.right,
        ),
      ],
      fontSize: fontSize,
      maxWidth: maxWidth,
      fontWeight: fontWeight,
    );
  }

  static Future<img.Image> _paintParagraph(
    String line, {
    required double fontSize,
    required int maxWidth,
    required TextAlign textAlign,
    required int maxLines,
    required FontWeight fontWeight,
  }) async {
    final paragraph = _buildParagraph(
      line,
      fontSize: fontSize,
      textAlign: textAlign,
      maxLines: maxLines,
      fontWeight: fontWeight,
    )..layout(ui.ParagraphConstraints(width: maxWidth.toDouble()));

    final height = paragraph.height.ceil().clamp(1, 400);
    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder);
    canvas.drawColor(const Color(0xFFFFFFFF), BlendMode.src);
    // Fake-bold: second draw offset 1px — matches server thermal stroke.
    canvas.drawParagraph(paragraph, Offset.zero);
    canvas.drawParagraph(paragraph, const Offset(1, 0));
    return _pictureToImage(recorder, maxWidth, height);
  }

  static ui.Paragraph _buildParagraph(
    String line, {
    required double fontSize,
    required TextAlign textAlign,
    required int maxLines,
    required FontWeight fontWeight,
  }) {
    final builder = ui.ParagraphBuilder(
      ui.ParagraphStyle(
        fontFamily: fontFamily,
        fontSize: fontSize,
        height: 1.12,
        textAlign: textAlign,
        maxLines: maxLines,
        ellipsis: '…',
      ),
    )
      ..pushStyle(
        ui.TextStyle(
          color: const Color(0xFF000000),
          fontFamily: fontFamily,
          fontSize: fontSize,
          fontWeight: fontWeight,
        ),
      )
      ..addText(line);
    return builder.build();
  }

  static Future<img.Image> _pictureToImage(
    ui.PictureRecorder recorder,
    int maxWidth,
    int height,
  ) async {
    final picture = recorder.endRecording();
    final uiImage = await picture.toImage(maxWidth, height);
    final bytes = await uiImage.toByteData(format: ui.ImageByteFormat.rawRgba);
    picture.dispose();
    uiImage.dispose();

    if (bytes == null) {
      return img.Image(width: maxWidth, height: 1);
    }

    final rgba = bytes.buffer.asUint8List();
    final out = img.Image(width: maxWidth, height: height);
    var i = 0;
    for (var y = 0; y < height; y++) {
      for (var x = 0; x < maxWidth; x++) {
        final r = rgba[i];
        final g = rgba[i + 1];
        final b = rgba[i + 2];
        out.setPixelRgb(x, y, r, g, b);
        i += 4;
      }
    }
    return out;
  }
}
