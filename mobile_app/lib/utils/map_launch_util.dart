import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:map_launcher/map_launcher.dart';
import 'package:url_launcher/url_launcher.dart';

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
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('พิกัดแผนที่ไม่ถูกต้อง')),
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
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('ไม่สามารถเปิด Google Maps ได้')),
        );
      }
    } catch (e) {
      debugPrint('tesOpenMapsPickerOrWeb: $e');
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('เปิดแผนที่ไม่ได้: $e')),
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
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('ไม่พบแอปแผนที่บนเครื่อง')),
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
                    leading: Image.asset(
                      map.icon,
                      package: 'map_launcher',
                      height: 30,
                      width: 30,
                    ),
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
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('เปิดแผนที่ไม่ได้: $e')),
      );
    }
  }
}
