import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_esc_pos_builder.dart';
import 'package:flutterapp/printpos/thermal_slip_bitmap.dart';
import 'package:image/image.dart' as img;

void main() {
  test('prepareForThermal scales to paper width and hardens gray AA', () {
    final src = img.Image(width: 576, height: 40);
    img.fill(src, color: img.ColorRgb8(255, 255, 255));
    // Soft gray “glyph” — would print faint at threshold 160.
    for (var y = 10; y < 30; y++) {
      for (var x = 100; x < 200; x++) {
        src.setPixelRgb(x, y, 180, 180, 180);
      }
    }

    final prepared = ThermalSlipBitmap.prepareForThermal(
      src,
      thickenStrokes: false,
    );

    expect(prepared.width, ThermalEscPosBuilder.paperWidthPx);
    // Mid-gray must become ink at the thermal threshold.
    final sampleX = (100 * ThermalEscPosBuilder.paperWidthPx / 576).round();
    expect(prepared.getPixel(sampleX + 2, 15).luminance, lessThan(128));
  });

  test('thickenStrokes increases black coverage', () {
    final src = img.Image(width: 64, height: 16);
    img.fill(src, color: img.ColorRgb8(255, 255, 255));
    for (var y = 4; y < 12; y++) {
      src.setPixelRgb(20, y, 0, 0, 0);
    }

    final thin = ThermalSlipBitmap.prepareForThermal(
      src,
      paperWidth: 64,
      thickenStrokes: false,
    );
    final thick = ThermalSlipBitmap.prepareForThermal(
      src,
      paperWidth: 64,
      thickenStrokes: true,
    );

    expect(
      ThermalSlipBitmap.countBlackPixels(thick),
      greaterThan(ThermalSlipBitmap.countBlackPixels(thin)),
    );
  });
}
