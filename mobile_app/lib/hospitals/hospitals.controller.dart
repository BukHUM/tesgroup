import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/localdata.services.dart' as local_data_sv;
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class HospitalService {
  // HospitalService();
  dynamic hosCode=[];

  //List<HospitalsModel> listData = new List();

  Future<List<HospitalsModel>> getTransection(context) async {
    List<HospitalsModel> listData = <HospitalsModel>[];
    hosCode = [];
    final sv = Services();

    //sv.setGlobalVariable(sv.keyUserID, '21').then((value){}).catchError((onError){appDebugLog(onError);});
    //return null;

    // await sv.getGlobalVariable(sv.keyUserID).then((id) async {
      //final params = {"id": id};
      final params = {"id": ""};
      sv.apiUrl = 'api/mobiletransection/hos';
      await sv.postData(params,context,null).then((res) {
        //appDebugLog(value);
        //appDebugLog('-');appDebugLog('-');appDebugLog('-');
        if (res['statusCode'] == 200) {
          final body = jsonDecode(res['body']);
          //appDebugLog(body['data']);
          // appDebugLog(body['hoscode']);
          if (body['fnsuccess'] == 'true') {
            final x = HospitalsModel();
            listData = x.toMyLIST(body['data'], null,'hos');
            hosCode = body['hoscode'];
            //appDebugLog(listData.length);
          } else {
            appDebugLog(res['body']);
          }
        } else {
          appDebugLog(res['body']);
        }
      }).catchError((onError) {
        appDebugLog('err->HospitalService.getTransection():  $onError');
      });
    // }).catchError((onError) {
    //   appDebugLog('err->HospitalService.getGlobalVariable():  ' + onError.toString());
    // });
    return listData;
  }

Future<String> scanQrCODE(BuildContext context) async {
    String qrcode = '';
    try {
      qrcode = (await scanBarcodeOrQr(context)) ?? '';
    } catch (e) {
      appDebugLog('Error scanQrCODE: $e');
    }
    return qrcode;
  }

  



  String formatOrderNo(String id){
    String ordid = '000000000000000$id';
    const int length = 9;
    int start = ordid.length - length;
    return ordid.substring(start, length + start);
  }

  test(){
    var a = local_data_sv.LocalDataServices();
    a.getLocalCheckIN().then((value) => appDebugLog(value));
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
