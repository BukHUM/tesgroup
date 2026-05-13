import 'package:flutter/material.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class GeoLocateServices {
  Future<Position> getUserLocation() async {
    return Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.high,
      ),
    );
  }

  Future<Position> getUserLocationAndLoading(BuildContext context) async {
    final pr = ProgressDialog(
      context,
      type: ProgressDialogType.plain,
      isDismissible: true,
      showLogs: true,
    );
    await pr.show();

    final position = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.high,
      ),
    );

    pr.hide();
    return position;
  }

  Future<Placemark> getUserLocationName(double latitude, double longitude) async {
    try {
      final addresses = await placemarkFromCoordinates(latitude, longitude);
      if (addresses.isEmpty) {
        return Placemark();
      }
      return addresses.first;
    } catch (e) {
      appDebugLog('error!!! getUserLocationName(): $e');
      return Placemark();
    }
  }

  Future<double> getDistance(
    double curentLAT,
    double curentLNG,
    double targetLAT,
    double targetLNG,
  ) async {
    final distanceInMeters = Geolocator.distanceBetween(
      curentLAT,
      curentLNG,
      targetLAT,
      targetLNG,
    );
    return distanceInMeters / 1000;
  }

  Future<PositionAndAddress> getPositionAndAddress() async {
    final pos = PositionAndAddress();
    pos.position = await getUserLocation();
    pos.address = await getUserLocationName(
      pos.position!.latitude,
      pos.position!.longitude,
    );
    final a = pos.address!;
    pos.fullAddress =
        '${a.locality ?? ''}, ${a.administrativeArea ?? ''}, ${a.subLocality ?? ''}, ${a.subAdministrativeArea ?? ''}, ${a.street ?? ''}, ${a.name ?? ''}, ${a.thoroughfare ?? ''}, ${a.subThoroughfare ?? ''}';
    return pos;
  }
}

class PositionAndAddress {
  Position? position;
  Placemark? address;
  String fullAddress = '';

  PositionAndAddress({this.position, this.address, this.fullAddress = ''});
}
