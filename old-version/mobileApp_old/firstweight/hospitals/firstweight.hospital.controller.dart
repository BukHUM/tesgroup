import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/utils/services.dart';
import 'firstweight.hospital.model.dart';

class FirstWeightHospitalController{
  TextEditingController editingController = TextEditingController();
  List<FirstWeightHospitalModel> duplicatehost = List();
  List<FirstWeightHospitalModel> host = List();





  void filterSearchResults(context, setState, String query) {
  List<FirstWeightHospitalModel> dummySearchList = List<FirstWeightHospitalModel>();
  dummySearchList.addAll(duplicatehost);
  if(query.isNotEmpty) {
    List<FirstWeightHospitalModel> dummyListData = List();
    dummySearchList.forEach((item) {
      if(item.hospitalname.toUpperCase().contains(query.toUpperCase())) {
        dummyListData.add(item);
      }
    });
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




void getHospitalALL(context, setState, String hosid,String zoneid) async {
  Services sv = new Services();
  final params = {"hosid": hosid, "datatype":"hos"};
    sv.apiUrl = 'api/firstweight/hostpitals/get';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          final x = new FirstWeightHospitalModel();
          List<FirstWeightHospitalModel> dummyListData = List();
          dummyListData = x.toMyLIST(body['data'], null,'fac');
          duplicatehost.addAll(dummyListData);
          setState((){
            host.addAll(dummyListData);
          });
          print(host.length);
        } else {
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
    });
}


void getDataOnSite(context, setState, String hosid,String zoneid) async {
  Services sv = new Services();
  final params = {"hosid": hosid, "datatype":"onsite"};
    sv.apiUrl = 'api/firstweight/hostpitals/get';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          final x = new FirstWeightHospitalModel();
          List<FirstWeightHospitalModel> dummyListData = List();
          dummyListData = x.toMyLIST(body['data'], null,'fac');
          duplicatehost.addAll(dummyListData);
          setState((){
            host.addAll(dummyListData);
          });
          print(host.length);
        } else {
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
    });
}























}

