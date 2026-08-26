import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/map_launch_util.dart';

void main() {
  test('map launcher icon keeps the package-qualified SVG path once', () {
    const path = 'packages/map_launcher/assets/icons/google.svg';
    const icon = TesMapLauncherIcon(iconAsset: path);

    expect(icon.iconAsset, path);
    expect(icon.iconAsset, isNot(contains('packages/map_launcher/packages/')));
  });
}
