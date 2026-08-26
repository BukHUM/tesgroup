import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:map_launcher/map_launcher.dart';
import 'package:url_launcher/url_launcher.dart';

/// Icon for an installed map app.
///
/// [AvailableMap.icon] is already `packages/map_launcher/assets/icons/….svg`.
/// Passing `package: 'map_launcher'` to [Image.asset] / [SvgPicture.asset]
/// makes Flutter look up `packages/map_launcher/packages/map_launcher/…`.
class TesMapLauncherIcon extends StatelessWidget {
  const TesMapLauncherIcon({
    super.key,
    required this.iconAsset,
    this.size = 30,
  });

  final String iconAsset;
  final double size;

  @override
  Widget build(BuildContext context) {
    return SvgPicture.asset(
      iconAsset,
      height: size,
      width: size,
    );
  }
}

/// [map_launcher] has no Web implementation → [MissingPluginException].
/// On Web, open Google Maps in a new browser tab instead.
Future<void> tesOpenMapsPickerOrWeb(
  BuildContext context, {
  required String title,
  required String description,
  required String latitude,
  required String longitude,
}) async {
  final lat = double.tryParse(latitude.trim());
  final lng = double.tryParse(longitude.trim());
  if (lat == null || lng == null) {
    if (context.mounted) {
      AppUserAlert.toast(
        context,
        'พิกัดแผนที่ไม่ถูกต้อง',
        tone: AppUserAlertTone.error,
      );
    }
    return;
  }

  if (kIsWeb) {
    final uri = Uri.parse(
      'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent('$lat,$lng')}',
    );
    try {
      final ok = await launchUrl(uri, webOnlyWindowName: '_blank');
      if (!ok && context.mounted) {
        AppUserAlert.toast(
          context,
          'ไม่สามารถเปิด Google Maps ได้',
          tone: AppUserAlertTone.error,
        );
      }
    } catch (e) {
      debugPrint('tesOpenMapsPickerOrWeb: $e');
      if (context.mounted) {
        AppUserAlert.toast(
          context,
          'เปิดแผนที่ไม่ได้: $e',
          tone: AppUserAlertTone.error,
        );
      }
    }
    return;
  }

  try {
    final markerTitle = 'บริเวณ: $title';
    final markerDescription = description;
    final coords = Coords(lat, lng);
    final availableMaps = await MapLauncher.installedMaps;
    if (availableMaps.isEmpty) {
      if (context.mounted) {
        AppUserAlert.toast(
          context,
          'ไม่พบแอปแผนที่บนเครื่อง',
          tone: AppUserAlertTone.warning,
        );
      }
      return;
    }

    if (!context.mounted) return;
    await showModalBottomSheet<void>(
      context: context,
      builder: (BuildContext sheetContext) {
        return SafeArea(
          child: SingleChildScrollView(
            child: Wrap(
              children: <Widget>[
                for (final map in availableMaps)
                  ListTile(
                    onTap: () {
                      Navigator.of(sheetContext).pop();
                      map.showMarker(
                        coords: coords,
                        title: markerTitle,
                        description: markerDescription,
                      );
                    },
                    title: Text(map.mapName),
                    leading: TesMapLauncherIcon(iconAsset: map.icon),
                  ),
              ],
            ),
          ),
        );
      },
    );
  } catch (e, st) {
    debugPrint('tesOpenMapsPickerOrWeb: $e\n$st');
    if (context.mounted) {
      AppUserAlert.toast(
        context,
        'เปิดแผนที่ไม่ได้: $e',
        tone: AppUserAlertTone.error,
      );
    }
  }
}
