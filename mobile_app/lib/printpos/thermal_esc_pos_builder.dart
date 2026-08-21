import 'dart:convert';

import 'package:flutterapp/utils/services_thai_bytes.dart';
import 'package:image/image.dart' as img;

/// ESC/POS font slot on the printer head (not a TTF).
enum ThermalPosFont { fontA, fontB }

/// Thai code pages used by the legacy TES slip (`esc_pos_utils` 0.3.x).
///
/// - [thai1] = 255 (`PosCodeTable.thai_1`) — labels
/// - [thai2] = 96 (`PosCodeTable.thai_2`) — values / denser Font B lines
enum ThermalThaiCodePage {
  thai1(255),
  thai2(96);

  const ThermalThaiCodePage(this.id);
  final int id;
}

/// One column in a 12-unit ESC/POS row (same contract as legacy `PosColumn`).
class ThermalPosColumn {
  const ThermalPosColumn({
    required this.text,
    required this.width,
    this.font = ThermalPosFont.fontA,
    this.codePage = ThermalThaiCodePage.thai1,
    this.align = ThermalPosAlign.left,
  }) : assert(width >= 1 && width <= 12);

  final String text;
  final int width;
  final ThermalPosFont font;
  final ThermalThaiCodePage codePage;
  final ThermalPosAlign align;
}

enum ThermalPosAlign { left, center, right }

/// Minimal ESC/POS builder for 58mm thermal printers.
///
/// Thai text uses the printer's built-in Font A/B + Thai code pages (legacy
/// TES slip path). Logo / signature / QR stay as GS v 0 rasters.
class ThermalEscPosBuilder {
  ThermalEscPosBuilder() {
    // Wake + init. Some Bluetooth stacks drop the first ESC so a bare
    // `ESC @` (0x1B 0x40) prints as a lone `@` at the top of the slip.
    _bytes.addAll(const [0x00, 0x00, 0x0A, 0x1B, 0x40]);
    // Let the printer finish reset before the first GS v 0 — otherwise the
    // logo raster payload is printed as GBK garbage on many 58mm heads.
    _bytes.addAll(const [0x0A, 0x0A]);
  }

  /// Legacy `PaperSize.mm58.width` — used for absolute column positioning.
  static const paperDots = 372;

  /// Raster canvas width (multiple of 8) for logo / QR / signatures.
  static const paperWidthPx = 384;

  static const charsFontA = 32;
  static const charsFontB = 42;

  final List<int> _bytes = [];
  ThermalPosFont _font = ThermalPosFont.fontA;
  int? _codePageId;
  bool _doubleSize = false;

  List<int> build() => List<int>.from(_bytes);

  void alignLeft() {
    _bytes.addAll(const [0x1B, 0x61, 0x00]);
  }

  void alignCenter() {
    _bytes.addAll(const [0x1B, 0x61, 0x01]);
  }

  void alignRight() {
    _bytes.addAll(const [0x1B, 0x61, 0x02]);
  }

  void textAscii(String text, {bool newLine = true}) {
    _bytes.addAll(ascii.encode(text));
    if (newLine) _bytes.add(0x0A);
  }

  /// Print a line with printer Font A/B + Thai code page (legacy slip style).
  void textThai(
    String text, {
    ThermalPosFont font = ThermalPosFont.fontA,
    ThermalThaiCodePage codePage = ThermalThaiCodePage.thai1,
    bool newLine = true,
    bool doubleSize = false,
  }) {
    _applyFont(font);
    _applyCodePage(codePage);
    _applyDoubleSize(doubleSize);
    _bytes.addAll(thaiTextToRawBytes(text));
    if (newLine) _bytes.add(0x0A);
    if (doubleSize) _applyDoubleSize(false);
  }

  /// 12-unit row — mirrors legacy `Ticket.row([PosColumn...])`.
  void row(List<ThermalPosColumn> cols) {
    final totalWidth = cols.fold<int>(0, (sum, c) => sum + c.width);
    if (totalWidth != 12) {
      throw ArgumentError('Total columns width must be 12, got $totalWidth');
    }

    var colInd = 0;
    for (final col in cols) {
      _writeColumn(col, colInd: colInd);
      colInd += col.width;
    }
    _bytes.add(0x0A);
  }

  void _writeColumn(ThermalPosColumn col, {required int colInd}) {
    final encoded = thaiTextToRawBytes(col.text);
    final charsPerLine =
        col.font == ThermalPosFont.fontB ? charsFontB : charsFontA;
    final charWidth = paperDots / charsPerLine;
    var fromPos = _colIndToPosition(colInd);

    if (col.width != 12) {
      final toPos = _colIndToPosition(colInd + col.width) - 5;
      final textLen = encoded.length * charWidth;
      if (col.align == ThermalPosAlign.right) {
        fromPos = toPos - textLen;
      } else if (col.align == ThermalPosAlign.center) {
        fromPos = fromPos + (toPos - fromPos) / 2 - textLen / 2;
      }
      if (fromPos < 0) fromPos = 0;
    }

    final pos = fromPos.round().clamp(0, 0xFFFF);
    // ESC $ nL nH — absolute print position
    _bytes.addAll([0x1B, 0x24, pos & 0xFF, (pos >> 8) & 0xFF]);

    _applyFont(col.font);
    _applyCodePage(col.codePage);
    _bytes.addAll(encoded);
  }

  double _colIndToPosition(int colInd) {
    return colInd == 0 ? 0 : (paperDots * colInd / 12 - 1);
  }

  void _applyFont(ThermalPosFont font) {
    if (_font == font) return;
    _font = font;
    _bytes.addAll(
      font == ThermalPosFont.fontB
          ? const [0x1B, 0x4D, 0x01]
          : const [0x1B, 0x4D, 0x00],
    );
  }

  void _applyCodePage(ThermalThaiCodePage codePage) {
    if (_codePageId == codePage.id) return;
    _codePageId = codePage.id;
    _bytes.addAll([0x1B, 0x74, codePage.id]);
  }

  void _applyDoubleSize(bool on) {
    if (_doubleSize == on) return;
    _doubleSize = on;
    _bytes.addAll(on ? const [0x1D, 0x21, 0x11] : const [0x1D, 0x21, 0x00]);
  }

  /// 8×2 white GS v 0 strip — primes graphics mode before a real image.
  void primeRaster() {
    final blank = img.Image(width: 8, height: 2);
    img.fill(blank, color: img.ColorRgb8(255, 255, 255));
    imageRaster(blank, maxWidth: 8, maxStripHeight: 2, darkThreshold: 128);
  }

  void imageRaster(
    img.Image src, {
    int maxWidth = paperWidthPx,
    int maxStripHeight = 200,
    int darkThreshold = 150,
  }) {
    var image = src;
    if (image.width > maxWidth) {
      image = img.copyResize(
        image,
        width: maxWidth,
        // Average reduces soft gray fringes vs linear when downscaling slips.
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

  void image(
    img.Image src, {
    bool center = true,
    int maxWidth = paperWidthPx,
    int darkThreshold = 150,
  }) {
    if (center) alignCenter();
    imageRaster(
      src,
      maxWidth: maxWidth,
      darkThreshold: darkThreshold,
    );
  }
}
