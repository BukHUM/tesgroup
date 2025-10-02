import 'dart:convert';

import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:map_launcher/map_launcher.dart';


class FactoryServices {

  Future<List<HospitalsModel>> getTransection(dynamic context) async {
    List<HospitalsModel> listData = new List();
    final sv = new Services();

    final params = {"id": ""};
    sv.apiUrl = 'api/mobiletransection/fac';
    await sv.postData(params,context,null).then((res) {
      // print('***********************');
      // print(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          final x = new HospitalsModel();
          listData = x.toMyLIST(body['data'], null,'fac');
          //print(listData.length);
        } else {
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
    });
    return listData;    
  }


  openMapsSheet(dynamic context,String _title,String _description,String _latitude,String _longitude) async {
    try {
      final title = 'บริเวณ: ' + _title;
      final description = _description;
      final coords = Coords(double.parse(_latitude), double.parse(_longitude));
      final availableMaps = await MapLauncher.installedMaps;

      for (var map in availableMaps){
          map.showMarker(
            coords: coords,
            title: title,
            description: description,
          );
      }
    } catch (e) {
      print(e);
    }
  } 

  
    
  
}