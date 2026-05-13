import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:flutterapp/utils/services.dart';


class FactoryServices {

  Future<List<HospitalsModel>> getTransection(dynamic context) async {
    List<HospitalsModel> listData = <HospitalsModel>[];
    final sv = Services();

    final params = {"id": ""};
    sv.apiUrl = 'api/mobiletransection/fac';
    await sv.postData(params,context,null).then((res) {
      // print('***********************');
      // print(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          final x = HospitalsModel();
          listData = x.toMyLIST(body['data'], null,'fac');
          //print(listData.length);
        } else {
          print('Error3!!! ${res['body']}');
        }
      } else {
        print('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      print('Error1!!! getTransection():  $onError');
    });
    return listData;    
  }


  openMapsSheet(dynamic context,String title,String description,String latitude,String longitude) async {
    if (context is! BuildContext) return;
    await tesOpenMapsPickerOrWeb(
      context,
      title: title,
      description: description,
      latitude: latitude,
      longitude: longitude,
    );
  } 

  
    
  
}