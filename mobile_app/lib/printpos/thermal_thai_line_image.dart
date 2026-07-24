import 'dart:ui' as ui;

import 'package:flutter/painting.dart';
import 'package:flutter/services.dart';
import 'package:image/image.dart' as img;

/// Renders one receipt line with THSarabunNew for ESC/POS raster print.
class ThermalThaiLineImage {
  ThermalThaiLineImage._();

  static const fontFamily = 'THSarabunThermalPrint';
  static const assetPath = 'images/fonts/THSarabunNew.ttf';
  static const paperWidthPx = 384;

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
    double fontSize = 26,
    int maxWidth = paperWidthPx,
    int align = 0,
  }) async {
    await ensureFontLoaded();
    final line = text.isEmpty ? ' ' : text;

    final textAlign = switch (align) {
      1 => TextAlign.center,
      2 => TextAlign.right,
      _ => TextAlign.left,
    };

    final builder = ui.ParagraphBuilder(
      ui.ParagraphStyle(
        fontFamily: fontFamily,
        fontSize: fontSize,
        height: 1.15,
        textAlign: textAlign,
        maxLines: 6,
        ellipsis: '…',
      ),
    )
      ..pushStyle(
        ui.TextStyle(
          color: const Color(0xFF000000),
          fontFamily: fontFamily,
          fontSize: fontSize,
          fontWeight: FontWeight.w500,
        ),
      )
      ..addText(line);

    final paragraph = builder.build()
      ..layout(ui.ParagraphConstraints(width: maxWidth.toDouble()));

    final height = paragraph.height.ceil().clamp(1, 400);
    final recorder = ui.PictureRecorder();
    final canvas = Canvas(recorder);
    canvas.drawColor(const Color(0xFFFFFFFF), BlendMode.src);
    canvas.drawParagraph(paragraph, Offset.zero);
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
        // Ignore alpha — canvas is opaque white/black.
        out.setPixelRgb(x, y, r, g, b);
        i += 4;
      }
    }
    return out;
  }
}
