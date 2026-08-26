import 'dart:typed_data';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:map_launcher/map_launcher.dart';
import 'package:url_launcher/url_launcher.dart';

/// Icon for an installed map app.
///
/// map_launcher 6 ships icons as raw PNG bytes on [SupportedMap.iconBytes]
/// instead of bundled SVG assets, so there is no asset path to package-qualify.
class TesMapLauncherIcon extends StatelessWidget {
  const TesMapLauncherIcon({
    super.key,
    required this.iconBytes,
    this.size = 30,
  });

  final Uint8List iconBytes;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Image.memory(
      iconBytes,
      height: size,
      width: size,
    );
  }
}

/// [map_launcher] has no Web implementation → [MissingPluginException].
/// On Web, open Google Maps in a new browser tab instead.
///
/// [description] is accepted for call-site compatibility but no longer reaches
/// the map app — map_launcher 6 dropped marker descriptions.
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
    final marker = MapLauncher.marker(
      LocationCoords(lat, lng, title: 'บริเวณ: $title'),
    );
    // Keep only apps present on the device: getSupportedMaps also returns
    // universal-link maps that would merely open a browser tab.
    final availableMaps = (await marker.getSupportedMaps(MapApp.all))
        .where((SupportedMap map) => map.isInstalled)
        .toList();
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
                      map.show();
                    },
                    title: Text(map.name),
                    leading: TesMapLauncherIcon(iconBytes: map.iconBytes),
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
