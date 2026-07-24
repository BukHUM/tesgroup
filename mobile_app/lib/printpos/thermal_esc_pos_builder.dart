import 'dart:convert';

import 'package:flutterapp/printpos/thermal_thai_line_image.dart';
import 'package:flutterapp/utils/services_thai_bytes.dart';
import 'package:image/image.dart' as img;

/// Minimal ESC/POS builder for 58mm thermal printers (Thai font lines + QR + bitmap).
class ThermalEscPosBuilder {
  ThermalEscPosBuilder() {
    _bytes.addAll(const [0x1B, 0x40]); // init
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

  /// Print a line with THSarabunNew when Thai is present; ASCII otherwise.
  Future<void> textLine(String text, {double fontSize = 26}) async {
    final value = text;
    if (!_containsThai(value)) {
      textAscii(value);
      return;
    }
    final size = _emphasize ? fontSize * 1.35 : fontSize;
    final image = await ThermalThaiLineImage.render(
      value,
      fontSize: size,
      maxWidth: ThermalThaiLineImage.paperWidthPx,
      align: _align,
    );
    imageRaster(image, maxWidth: ThermalThaiLineImage.paperWidthPx);
  }

  /// Print a portrait image as 1-bit raster (GS v 0).
  void imageRaster(
    img.Image src, {
    int maxWidth = 384,
    int maxStripHeight = 240,
  }) {
    var image = src;
    if (image.width > maxWidth) {
      image = img.copyResize(
        image,
        width: maxWidth,
        interpolation: img.Interpolation.average,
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
      _appendGsV0Raster(strip, widthBytes);
      y += stripHeight;
    }
  }

  void _appendGsV0Raster(img.Image image, int widthBytes) {
    final height = image.height;
    final data = <int>[];
    for (var row = 0; row < height; row++) {
      for (var xByte = 0; xByte < widthBytes; xByte++) {
        var packed = 0;
        for (var bit = 0; bit < 8; bit++) {
          final x = xByte * 8 + bit;
          final pixel = image.getPixel(x, row);
          // Darker threshold keeps anti-aliased Thai glyphs readable, not blotchy.
          if (pixel.luminance < 140) {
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

  void image(img.Image src, {bool center = true}) {
    if (center) alignCenter();

    var image = img.Image.from(src);
    img.invert(image);
    image = img.flip(image, direction: img.FlipDirection.horizontal);
    image = img.copyRotate(image, angle: 270);

    const lineHeight = 3;
    final blobs = _toColumnFormat(image, lineHeight * 8);
    final packed = blobs.map(_packBitsIntoBytes).toList();

    final heightPx = image.height;
    const densityByte = 33;

    _bytes.addAll(const [0x1B, 0x33, 0x10]);
    for (final blob in packed) {
      _bytes.addAll(const [0x1B, 0x2A]);
      _bytes.add(densityByte);
      _bytes.addAll(_intLowHigh(heightPx, 2));
      _bytes.addAll(blob);
      _bytes.add(0x0A);
    }
    _bytes.addAll(const [0x1B, 0x32]);
  }

  static bool _containsThai(String text) {
    for (final unit in text.runes) {
      if (unit >= 0x0E00 && unit <= 0x0E7F) {
        return true;
      }
    }
    return false;
  }

  List<List<int>> _toColumnFormat(img.Image src, int lineHeight) {
    final widthPx = (src.width + lineHeight) - (src.width % lineHeight);
    final heightPx = src.height;

    final bigger = img.copyResize(src, width: widthPx, height: heightPx);
    img.fill(bigger, color: img.ColorRgb8(0, 0, 0));
    img.compositeImage(bigger, src, dstX: 0, dstY: 0);

    final blobs = <List<int>>[];
    var left = 0;
    while (left < widthPx) {
      final slice = img.copyCrop(
        bigger,
        x: left,
        y: 0,
        width: lineHeight,
        height: heightPx,
      );
      blobs.add(slice.getBytes(order: img.ChannelOrder.red));
      left += lineHeight;
    }
    return blobs;
  }

  List<int> _packBitsIntoBytes(List<int> bytes) {
    const threshold = 127;
    final out = <int>[];
    var i = 0;
    while (i < bytes.length) {
      var byte = 0;
      for (var bit = 0; bit < 8; bit++) {
        if (i < bytes.length && bytes[i] < threshold) {
          byte |= 1 << (7 - bit);
        }
        i++;
      }
      out.add(byte);
    }
    return out;
  }

  List<int> _intLowHigh(int value, int bytesNb) {
    final res = <int>[];
    var buf = value;
    for (var i = 0; i < bytesNb; i++) {
      res.add(buf % 256);
      buf ~/= 256;
    }
    return res;
  }
}
