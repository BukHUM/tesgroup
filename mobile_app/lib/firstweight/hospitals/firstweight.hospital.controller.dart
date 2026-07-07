import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/utils/services.dart';
import 'firstweight.hospital.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FirstWeightHospitalController{
  TextEditingController editingController = TextEditingController();
  List<FirstWeightHospitalModel> duplicatehost = <FirstWeightHospitalModel>[];
  List<FirstWeightHospitalModel> host = <FirstWeightHospitalModel>[];





  void filterSearchResults(
    context,
    setState,
    String query, [
    String dataType = 'hos',
  ]) {
    final dummySearchList = List<FirstWeightHospitalModel>.from(duplicatehost);
    if (query.isNotEmpty) {
      final upper = query.toUpperCase();
      final dummyListData = dummySearchList.where((item) {
        final hospital = item.hospitalname.toUpperCase();
        final onsite = item.onsitename.toUpperCase();
        if (dataType == 'onsite' || dataType == 'route') {
          return hospital.contains(upper) || onsite.contains(upper);
        }
        return hospital.contains(upper);
      }).toList();
      setState(() {
        host
          ..clear()
          ..addAll(dummyListData);
      });
      return;
    }
    setState(() {
      host
        ..clear()
        ..addAll(duplicatehost);
    });
  }




Future<void> getHospitalALL(context, setState, String hosid, String zoneid) async {
  final sv = Services();
  sv.showLoading = false;
  final params = <String, String>{
    'hosid': hosid,
    'datatype': 'hos',
  };
  if (zoneid.trim().isNotEmpty) {
    params['route_id'] = zoneid.trim();
  }
    sv.apiUrl = 'api/firstweight/hostpitals/get';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          final x = FirstWeightHospitalModel();
          List<FirstWeightHospitalModel> dummyListData = <FirstWeightHospitalModel>[];
          dummyListData = x.toMyLIST(body['data'], null,'fac');
          duplicatehost.addAll(dummyListData);
          setState((){
            host.addAll(dummyListData);
          });
          appDebugLog(host.length);
        } else {
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
    });
}


Future<void> getDataOnSite(context, setState, String hosid,String zoneid) async {
  final sv = Services();
  sv.showLoading = false;
  final params = {"hosid": hosid, "datatype": "route"};
    sv.apiUrl = 'api/firstweight/hostpitals/get';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          final x = FirstWeightHospitalModel();
          List<FirstWeightHospitalModel> dummyListData = <FirstWeightHospitalModel>[];
          dummyListData = x.toMyLIST(body['data'], null,'fac');
          duplicatehost.addAll(dummyListData);
          setState((){
            host.addAll(dummyListData);
          });
          appDebugLog(host.length);
        } else {
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
    });
}























}

