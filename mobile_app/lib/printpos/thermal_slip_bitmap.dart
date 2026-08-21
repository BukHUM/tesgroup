import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:image/image.dart' as img;

/// Converts a screen PNG (anti-aliased gray text) into a hard B/W bitmap
/// suited for ESC/POS GS v 0 thermal heads.
///
/// Screen PNGs look sharp but print faint because soft gray edges are dropped
/// by a mid threshold. This pipeline:
/// 1. Scales to paper width with averaging (cleaner than bilinear for downscale)
/// 2. Forces 1-bit with a high luminance cut (light gray → black)
/// 3. Optionally dilates black pixels 1px to thicken glyph strokes
class ThermalSlipBitmap {
  ThermalSlipBitmap._();

  /// Gray at or below this becomes black.
  /// ~185: darker than 170 (faint) but without dilate/fake-bold (stacked glyphs).
  static const defaultLuminanceThreshold = 185;

  static img.Image prepareForThermal(
    img.Image src, {
    int paperWidth = ThermalEscPosBuilder.paperWidthPx,
    int luminanceThreshold = defaultLuminanceThreshold,
    bool thickenStrokes = false,
  }) {
    var image = src;
    if (image.width != paperWidth) {
      image = img.copyResize(
        image,
        width: paperWidth,
        interpolation: image.width > paperWidth
            ? img.Interpolation.average
            : img.Interpolation.nearest,
      );
    }

    final binary = img.Image(width: image.width, height: image.height);
    img.fill(binary, color: img.ColorRgb8(255, 255, 255));
    for (var y = 0; y < image.height; y++) {
      for (var x = 0; x < image.width; x++) {
        if (image.getPixel(x, y).luminance < luminanceThreshold) {
          binary.setPixelRgb(x, y, 0, 0, 0);
        }
      }
    }

    if (!thickenStrokes) {
      return binary;
    }
    return _dilateBlack(binary);
  }

  /// 4-neighbor OR — thickens thin anti-aliased strokes without a big blur.
  static img.Image _dilateBlack(img.Image src) {
    final out = img.Image(width: src.width, height: src.height);
    img.fill(out, color: img.ColorRgb8(255, 255, 255));
    for (var y = 0; y < src.height; y++) {
      for (var x = 0; x < src.width; x++) {
        if (_isBlack(src, x, y) ||
            _isBlack(src, x - 1, y) ||
            _isBlack(src, x + 1, y) ||
            _isBlack(src, x, y - 1) ||
            _isBlack(src, x, y + 1)) {
          out.setPixelRgb(x, y, 0, 0, 0);
        }
      }
    }
    return out;
  }

  static bool _isBlack(img.Image src, int x, int y) {
    if (x < 0 || y < 0 || x >= src.width || y >= src.height) {
      return false;
    }
    return src.getPixel(x, y).luminance < 128;
  }

  static int countBlackPixels(img.Image image) {
    var n = 0;
    for (final p in image) {
      if (p.luminance < 128) n++;
    }
    return n;
  }
}
