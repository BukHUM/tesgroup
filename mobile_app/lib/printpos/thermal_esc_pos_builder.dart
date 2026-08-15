import 'dart:convert';

import 'package:flutterapp/printpos/thermal_thai_line_image.dart';
import 'package:flutterapp/utils/services_thai_bytes.dart';
import 'package:image/image.dart' as img;

/// Minimal ESC/POS builder for 58mm thermal printers (Thai font lines + QR + bitmap).
class ThermalEscPosBuilder {
  ThermalEscPosBuilder() {
    // Wake + init. Some Bluetooth stacks drop the first ESC so a bare
    // `ESC @` (0x1B 0x40) prints as a lone `@` at the top of the slip.
    _bytes.addAll(const [0x00, 0x00, 0x0A, 0x1B, 0x40]);
    // Let the printer finish reset before the first GS v 0 — otherwise the
    // logo raster payload is printed as GBK garbage on many 58mm heads.
    _bytes.addAll(const [0x0A, 0x0A]);
  }

  final List<int> _bytes = [];
  int _align = 0; // 0 left, 1 center, 2 right
  bool _emphasize = false;

  List<int> build() => List<int>.from(_bytes);

  void alignLeft() {
    _align = 0;
    _bytes.addAll(const [0x1B, 0x61, 0x00]);
  }

  void alignCenter() {
    _align = 1;
    _bytes.addAll(const [0x1B, 0x61, 0x01]);
  }

  void alignRight() {
    _align = 2;
    _bytes.addAll(const [0x1B, 0x61, 0x02]);
  }

  /// Legacy TIS-620 bytes — only for printers that truly support Thai code page.
  void textThaiCodePage(String text, {bool newLine = true}) {
    _bytes.addAll(const [0x1B, 0x74, 30]);
    _bytes.addAll(thaiTextToRawBytes(text));
    if (newLine) _bytes.add(0x0A);
  }

  void textAscii(String text, {bool newLine = true}) {
    _bytes.addAll(ascii.encode(text));
    if (newLine) _bytes.add(0x0A);
  }

  /// Print a line with Noto Sans Thai Regular when Thai is present; ASCII otherwise.
  Future<void> textLine(
    String text, {
    double fontSize = ThermalThaiLineImage.bodyFontSize,
  }) async {
    final value = text;
    if (!_containsThai(value) && !_emphasize) {
      textAscii(value);
      return;
    }
    // Keep body size stable — ignore double-size flag for raster Thai
    // so titles match table labels (จำนวนถุง / น้ำหนักรวม).
    final size = fontSize;
    final image = await ThermalThaiLineImage.render(
      value,
      fontSize: size,
      maxWidth: ThermalThaiLineImage.paperWidthPx,
      align: _align,
    );
    imageRaster(image, maxWidth: ThermalThaiLineImage.paperWidthPx);
  }

  /// Fixed columns (for weight table) — always raster so Thai header + ASCII
  /// values share the same alignment.
  Future<void> columnsLine(
    List<ThermalColumnCell> columns, {
    double fontSize = ThermalThaiLineImage.bodyFontSize,
  }) async {
    final image = await ThermalThaiLineImage.renderColumns(
      columns,
      fontSize: fontSize,
      maxWidth: ThermalThaiLineImage.paperWidthPx,
    );
    imageRaster(image, maxWidth: ThermalThaiLineImage.paperWidthPx);
  }

  /// Label left + value right-aligned (totals).
  Future<void> labelValueLine(
    String label,
    String value, {
    double fontSize = ThermalThaiLineImage.bodyFontSize,
  }) async {
    final image = await ThermalThaiLineImage.renderLabelValue(
      label,
      value,
      fontSize: fontSize,
      maxWidth: ThermalThaiLineImage.paperWidthPx,
    );
    imageRaster(image, maxWidth: ThermalThaiLineImage.paperWidthPx);
  }

  /// 8×2 white GS v 0 strip — primes graphics mode before a real image.
  ///
  /// On many Chinese 58mm printers the first raster after `ESC @` is ignored
  /// or dumped as text; a blank strip absorbs that without visible output.
  void primeRaster() {
    final blank = img.Image(width: 8, height: 2);
    img.fill(blank, color: img.ColorRgb8(255, 255, 255));
    imageRaster(blank, maxWidth: 8, maxStripHeight: 2, darkThreshold: 128);
  }

  /// Print a portrait image as 1-bit raster (GS v 0).
  ///
  /// Strip height stays ≤ 200 so cheap printers that ignore the height high
  /// byte still print every strip (QR used to clip when height > 255 / buffer).
  void imageRaster(
    img.Image src, {
    int maxWidth = 384,
    int maxStripHeight = 200,
    int darkThreshold = 150,
  }) {
    var image = src;
    if (image.width > maxWidth) {
      image = img.copyResize(
        image,
        width: maxWidth,
        interpolation: img.Interpolation.linear,
      );
    }

    final widthBytes = (image.width + 7) ~/ 8;
    final widthPx = widthBytes * 8;
    if (image.width != widthPx) {
      final padded = img.Image(width: widthPx, height: image.height);
      img.fill(padded, color: img.ColorRgb8(255, 255, 255));
      img.compositeImage(padded, image, dstX: 0, dstY: 0);
      image = padded;
    }

    var y = 0;
    while (y < image.height) {
      final stripHeight = (image.height - y) < maxStripHeight
          ? (image.height - y)
          : maxStripHeight;
      final strip = img.copyCrop(
        image,
        x: 0,
        y: y,
        width: widthPx,
        height: stripHeight,
      );
      _appendGsV0Raster(strip, widthBytes, darkThreshold: darkThreshold);
      y += stripHeight;
    }
  }

  void _appendGsV0Raster(
    img.Image image,
    int widthBytes, {
    int darkThreshold = 150,
  }) {
    final height = image.height;
    final data = <int>[];
    for (var row = 0; row < height; row++) {
      for (var xByte = 0; xByte < widthBytes; xByte++) {
        var packed = 0;
        for (var bit = 0; bit < 8; bit++) {
          final x = xByte * 8 + bit;
          final pixel = image.getPixel(x, row);
          if (pixel.luminance < darkThreshold) {
            packed |= 0x80 >> bit;
          }
        }
        data.add(packed);
      }
    }

    _bytes.addAll([
      0x1D,
      0x76,
      0x30,
      0x00,
      widthBytes & 0xFF,
      (widthBytes >> 8) & 0xFF,
      height & 0xFF,
      (height >> 8) & 0xFF,
      ...data,
    ]);
  }

  void feed([int lines = 1]) {
    for (var i = 0; i < lines; i++) {
      _bytes.add(0x0A);
    }
  }

  void boldOn() => _bytes.addAll(const [0x1B, 0x45, 0x01]);

  void boldOff() => _bytes.addAll(const [0x1B, 0x45, 0x00]);

  void doubleSizeOn() {
    _emphasize = true;
    _bytes.addAll(const [0x1D, 0x21, 0x11]);
  }

  void doubleSizeOff() {
    _emphasize = false;
    _bytes.addAll(const [0x1D, 0x21, 0x00]);
  }

  void cut() => _bytes.addAll(const [0x1D, 0x56, 0x00]);

  void qrcode(String text) {
    alignCenter();
    final textBytes = latin1.encode(text);
    _bytes.addAll(const [0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x43, 0x04]);
    _bytes.addAll(const [0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x45, 0x30]);
    _bytes.addAll([
      0x1D,
      0x28,
      0x6B,
      textBytes.length + 3,
      0x00,
      0x31,
      0x50,
      0x30,
      ...textBytes,
    ]);
    _bytes.addAll(const [0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x52, 0x30]);
    _bytes.addAll(const [0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x51, 0x30]);
  }

  /// Print an image via GS v 0 raster (works on cheap Chinese 58mm printers).
  ///
  /// Avoids ESC * column bit-image which many Chinese printers treat as text
  /// (garbled Chinese glyphs instead of a logo/signature).
  void image(
    img.Image src, {
    bool center = true,
    int maxWidth = 384,
    int darkThreshold = 150,
  }) {
    if (center) alignCenter();
    imageRaster(
      src,
      maxWidth: maxWidth,
      darkThreshold: darkThreshold,
    );
  }

  static bool _containsThai(String text) {
    for (final unit in text.runes) {
      if (unit >= 0x0E00 && unit <= 0x0E7F) {
        return true;
      }
    }
    return false;
  }
}
