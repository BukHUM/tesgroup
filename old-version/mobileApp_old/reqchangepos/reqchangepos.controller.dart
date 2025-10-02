import 'dart:convert';
import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/utils/services.dart';
import 'reqchangepos.model.dart';


class ReqChangePosController {
  TextEditingController editingController = TextEditingController();
  List<ReqChangePosAllNameModel> duplicatehost = List();
  List<ReqChangePosAllNameModel> host = List();
  List<ReqChangePosReqDataModel> reqData = List();
  String dataType;
  String dataid;
  String dataName;
  String rowid;
  String inactive;
  final txtClickSelectData = '(กดเลือกข้อมูลที่นี่)';



void filterSearchResults(BuildContext context, setState, String query) {
  List<ReqChangePosAllNameModel> dummySearchList = List<ReqChangePosAllNameModel>();
  dummySearchList.addAll(duplicatehost);
  if(query.isNotEmpty) {
    List<ReqChangePosAllNameModel> dummyListData = List();
    dummySearchList.forEach((item) {
      if(item.name.toUpperCase().contains(query.toUpperCase())) {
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

Future<bool> getALLName(BuildContext context, setState) async {
  bool succ = false;
  Services sv = new Services();
  final params = {"name": this.editingController.text.trim()};
    sv.apiUrl = 'api/requestchange/allname/get';
    return await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          final x = new ReqChangePosAllNameModel();
          List<ReqChangePosAllNameModel> dummyListData = List();
          dummyListData = x.toMyLIST(body['data'], null);
          duplicatehost.addAll(dummyListData);
          setState((){
            host.addAll(dummyListData);
          });
          print(host.length);
          succ = true;
        } else {
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
      return succ;
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
      return succ;
    });
}

Future<bool>  getDataByUser(BuildContext context, setState) async {
  bool succ = false;
  reqData = List();
  Services sv = new Services();
  final params = {"id": ""};
    sv.apiUrl = 'api/requestchange/data/get';
    return await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          final x = new ReqChangePosReqDataModel();
          // setState((){
            reqData = x.toMyLIST(body['data'], null);
          // });
          print(reqData.length);
          if(reqData.length>0){
            dataid='-';
            dataName=txtClickSelectData;
          }
          succ = true;
        } else {
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
      return succ;
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
      return succ;
    });
}

Future<String> scanQR(BuildContext context,setState) async {
    String qr = '';
    try {
      var _aspectTolerance = 0.00;
      var _selectedCamera = -1;
      var _useAutoFocus = true;
      var _autoEnableFlash = false;

      var options = ScanOptions(
        strings: {
          "cancel": "Cancel",
          "flash_on": "Flash on",
          "flash_off": "Flash off",          
        },
        //restrictFormat: selectedFormats,
        useCamera: _selectedCamera,
        autoEnableFlash: _autoEnableFlash,
        android: AndroidOptions(
          aspectTolerance: _aspectTolerance,
          useAutoFocus: _useAutoFocus,
        ),
      );

      var result = await BarcodeScanner.scan(options: options);
      qr = result.rawContent; // .toString();
      //print("scan: " + qrcode);
      if(Services().runOnMobliePhone==false){
        if (qr==''){
          qr='01-0000003'; // ถัง
        }
      }
    } on PlatformException catch (e) {
      qr='';
      if (e.code == BarcodeScanner.cameraAccessDenied) {
        Services().alertOK(context, 'Camera Access Denied', 'The user did not grant the camera permission!!!');
      } else {
        Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
      }
    }
    return qr;
  }

void saveDATA(BuildContext context, setState,String qr) async{

  print('-----------------------------------------');
  print('dataid: '+dataid + '  /  dataType: '+dataType);
  print('-----------------------------------------');

  if(dataType=='zon'){dataid=dataName;}
 
  Services sv = new Services();
  final params = {"id":rowid, "data_id": dataid,"data_type": dataType,"qrcode": qr,"inactive": inactive};
  // print(params);
  sv.apiUrl = 'api/requestchange/data/save';
  await sv.postData(params,context,null).then((res) {
    if (res['statusCode'] == 200) {
      final body = json.decode(res['body']);
      print(body);
      if (body['fnsuccess'] == 'true') {
        print('id='+body['id'].toString());
        String id = body['id'].toString();
        print('id1='+id);
        if (id != '') {
          ReqChangePosReqDataModel d = new ReqChangePosReqDataModel();
          if(inactive=='0'){
            String preName = '';
            if(dataType=='car'){preName='ทะเบียนรถ ';}
            if(dataType=='zon'){preName='สาย ';}
            d.id = id;
            d.datatype = dataType;
            d.dataid = dataid;
            d.dataname = preName + dataName;
            d.qrcode = qr;
            setState(() {
              reqData.add(d);
            });
          }else{
            List<ReqChangePosReqDataModel> fetchData = List();
            reqData.forEach((d) { 
              if(d.id!=id){
                fetchData.add(d);
              }
            });
            reqData = List();
            setState((){
              reqData.addAll(fetchData);
            });            
          }
        }
      } else {
        print('Error3!!! '+res['body']);
        Services().alertOK(context, "ผิดพลาด!!! #" + qr, body['message'].toString());
      }
    } else {
      print('Error2!!! '+res['body'].toString());
    }
    rowid='';
    inactive='0';
  }).catchError((onError) {
    print('Error1!!! saveDATA():  ' + onError.toString());
    rowid='';
    inactive='0';
  });    
}  















}

