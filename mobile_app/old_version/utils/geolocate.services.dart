import 'package:geocoder/geocoder.dart';
import 'package:geolocator/geolocator.dart';
import 'package:progress_dialog/progress_dialog.dart';
 
class GeoLocateServices {

  Future<Position> getUserLocation() async {//call this async method from whereever you need
    Position position = await Geolocator().getCurrentPosition(desiredAccuracy: LocationAccuracy.high);
      //print(position);
      //var pos = [position.latitude,position.longitude];
      //return pos;
       return position;
  }

  Future<Position> getUserLocationAndLoading(context) async {//call this async method from whereever you need
    ProgressDialog pr; // = new ProgressDialog(context);
    pr = new ProgressDialog(context, type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    await pr.show();  

    Position position = await Geolocator().getCurrentPosition(desiredAccuracy: LocationAccuracy.high);

    pr.hide();
      //print(position);
      //var pos = [position.latitude,position.longitude];
      //return pos;
      return position;
  }

  Future<Address> getUserLocationName(double latitude,double longitude) async {
     var first;
      try {
        final coordinates = new Coordinates(latitude, longitude);
        var addresses = await Geocoder.local.findAddressesFromCoordinates(coordinates);  
        first = addresses.first;
      } catch (e) {
        print('error!!! getUserLocationName(): '+ e.toString());
      }
      
      //print("${first.featureName} : ${first.addressLine}");      
      //print(' ${first.locality}, ${first.adminArea},${first.subLocality}, ${first.subAdminArea},${first.addressLine}, ${first.featureName},${first.thoroughfare}, ${first.subThoroughfare}');
      return first;
  }


  Future<double> getDistance(double curentLAT, double curentLNG, double targetLAT, double targetLNG) async {
    final distanceInMeters = await Geolocator().distanceBetween(
          curentLAT,
          curentLNG,
          targetLAT,
          targetLNG
    );
    return distanceInMeters / 1000;
  }

  Future<PositionAndAddress> getPositionAndAddress() async{
    PositionAndAddress pos = new PositionAndAddress();
    // do {
      pos.position = await getUserLocation();
      pos.address = await getUserLocationName(pos.position.latitude,pos.position.longitude);
    //   print(pos.address);
    // } while (pos.address==null);
    pos.fullAddress = '${pos.address.locality}, ${pos.address.adminArea}, ${pos.address.subLocality}, ${pos.address.subAdminArea}, ${pos.address.addressLine}, ${pos.address.featureName}, ${pos.address.thoroughfare}, ${pos.address.subThoroughfare}';
    return pos;
  }



}

class PositionAndAddress {
  Position position;
  Address address;
  String fullAddress;
  PositionAndAddress({
    this.position,
    this.address,
    this.fullAddress,
  });
}