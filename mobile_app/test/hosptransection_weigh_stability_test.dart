import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_live_screen.dart';

void main() {
  test('scaleWeightReadingIsStable requires matching samples and positive weight', () {
    expect(
      scaleWeightReadingIsStable(
        samples: ['12.50', '12.50', '12.50', '12.50'],
        displayWeight: '12.50',
        minMatchingSamples: 4,
        parsedWeightKg: 12.5,
      ),
      isTrue,
    );

    expect(
      scaleWeightReadingIsStable(
        samples: ['12.50', '12.51', '12.51', '12.51'],
        displayWeight: '12.51',
        minMatchingSamples: 4,
        parsedWeightKg: 12.51,
      ),
      isFalse,
    );

    expect(
      scaleWeightReadingIsStable(
        samples: ['12.50', '12.50', '12.50'],
        displayWeight: '12.50',
        minMatchingSamples: 4,
        parsedWeightKg: 12.5,
      ),
      isFalse,
    );

    expect(
      scaleWeightReadingIsStable(
        samples: ['0.00', '0.00', '0.00', '0.00'],
        displayWeight: '0.00',
        minMatchingSamples: 4,
        parsedWeightKg: 0,
      ),
      isFalse,
    );
  });
}
