import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/utils/services.dart';
import 'firstweight.hospital.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FirstWeightHospitalController{
  TextEditingController editingController = TextEditingController();
  List<FirstWeightHospitalModel> duplicatehost = <FirstWeightHospitalModel>[];
  List<FirstWeightHospitalModel> host = <FirstWeightHospitalModel>[];





  void filterSearchResults(context, setState, String query) {
  List<FirstWeightHospitalModel> dummySearchList = <FirstWeightHospitalModel>[];
  dummySearchList.addAll(duplicatehost);
  if(query.isNotEmpty) {
    List<FirstWeightHospitalModel> dummyListData = <FirstWeightHospitalModel>[];
    for (var item in dummySearchList) {
      if(item.hospitalname.toUpperCase().contains(query.toUpperCase())) {
        dummyListData.add(item);
      }
    }
    setState(() {
      host.clear();
      host.addAll(dummyListData);
    });
    return;
  } else {
    setState(() {
      host.clear();
      host.addAll(duplicatehost);
    });
  }
}




Future<void> getHospitalALL(context, setState, String hosid,String zoneid) async {
  final sv = Services();
  sv.showLoading = false;
  final params = {"hosid": hosid, "datatype":"hos"};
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
  final params = {"hosid": hosid, "datatype":"onsite"};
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

