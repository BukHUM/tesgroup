import 'dart:convert';

import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/localdata.services.dart' as local_data_sv;
import 'package:map_launcher/map_launcher.dart';

class HospitalService {
  // HospitalService();
  dynamic hosCode=[];

  //List<HospitalsModel> listData = new List();

  Future<List<HospitalsModel>> getTransection(context) async {
    List<HospitalsModel> listData = new List();
    hosCode = [];
    final sv = new Services();

    //sv.setGlobalVariable(sv.keyUserID, '21').then((value){}).catchError((onError){print(onError);});
    //return null;

    // await sv.getGlobalVariable(sv.keyUserID).then((id) async {
      //final params = {"id": id};
      final params = {"id": ""};
      sv.apiUrl = 'api/mobiletransection/hos';
      await sv.postData(params,context,null).then((res) {
        //print(value);
        //print('-');print('-');print('-');
        if (res['statusCode'] == 200) {
          final body = jsonDecode(res['body']);
          //print(body['data']);
          // print(body['hoscode']);
          if (body['fnsuccess'] == 'true') {
            final x = new HospitalsModel();
            listData = x.toMyLIST(body['data'], null,'hos');
            hosCode = body['hoscode'];
            //print(listData.length);
          } else {
            print(res['body']);
          }
        } else {
          print(res['body']);
        }
      }).catchError((onError) {
        print('err->HospitalService.getTransection():  ' + onError.toString());
      });
    // }).catchError((onError) {
    //   print('err->HospitalService.getGlobalVariable():  ' + onError.toString());
    // });
    return listData;
  }

Future<String>  scanQrCODE() async {
    // _datas = datas;

    final _flashOnController = TextEditingController(text: "Flash on");
    final _flashOffController = TextEditingController(text: "Flash off");
    final _cancelController = TextEditingController(text: "Exit scan");

    var _aspectTolerance = 0.00;
    var _selectedCamera = -1;
    var _useAutoFocus = true;
    var _autoEnableFlash = false;

    String qrcode = '';
    String msg = '';
    
    try {
      var options = ScanOptions(
        strings: {
          "cancel": _cancelController.text,
          "flash_on": _flashOnController.text,
          "flash_off": _flashOffController.text,
        },
        //restrictFormat: selectedFormats,
        useCamera: _selectedCamera,
        autoEnableFlash: _autoEnableFlash,
        android: AndroidOptions(
          aspectTolerance: _aspectTolerance,
          useAutoFocus: _useAutoFocus,
        ),
      );

      await BarcodeScanner.scan(options: options)
      .then((result){
        qrcode = result.rawContent;
      }).catchError((onError){print('Error:  '+onError.toString());});
    } on PlatformException catch (e) {
      var result = ScanResult(
        type: ResultType.Error,
        format: BarcodeFormat.unknown,
      );

      if (e.code == BarcodeScanner.cameraAccessDenied) {
        qrcode = '';
        msg = 'The user did not grant the camera permission!';
        result.rawContent = msg;
      } else {
        qrcode = '';
        msg = 'Unknown error: $e';
        result.rawContent = msg;
      }
    }
    return qrcode;
  }

  



  String formatOrderNo(String id){
    String ordid = '000000000000000' + id;
    const int length = 9;
    int start = ordid.length - length;
    return ordid.substring(start, length + start);
  }

  test(){
    var a = new local_data_sv.LocalDataServices();
    a.getLocalCheckIN().then((value) => print(value));
  }


  openMapsSheet(dynamic context,String _title,String _description,String _latitude,String _longitude) async {
    try {
      final title = 'บริเวณ: ' + _title;
      final description = _description;
      final coords = Coords(double.parse(_latitude), double.parse(_longitude));
      final availableMaps = await MapLauncher.installedMaps;

      showModalBottomSheet(
        context: context,
        builder: (BuildContext context) {
          return SafeArea(
            child: SingleChildScrollView(
              child: Container(
                child: Wrap(
                  children: <Widget>[
                    for (var map in availableMaps)
                      ListTile(
                        onTap: () => map.showMarker(
                          coords: coords,
                          title: title,
                          description: description,
                        ),
                        title: Text(map.mapName),
                        leading: Image(
                          image: map.icon,
                          height: 30.0,
                          width: 30.0,
                        ),
                      ),
                  ],
                ),
              ),
            ),
          );
        },
      );
    } catch (e) {
      print(e);
    }
  } 









}
