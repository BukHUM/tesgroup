import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:map_launcher/map_launcher.dart';

void main() {
  testWidgets('map launcher icon renders plugin PNG bytes at the given size', (
    WidgetTester tester,
  ) async {
    final iconBytes = MapApp.google.iconBytes;

    await tester.pumpWidget(
      MaterialApp(
        home: TesMapLauncherIcon(iconBytes: iconBytes, size: 24),
      ),
    );

    final image = tester.widget<Image>(find.byType(Image));
    expect(image.width, 24);
    expect(image.height, 24);
    expect(image.image, isA<MemoryImage>());
    expect((image.image as MemoryImage).bytes, equals(iconBytes));
  });
}
