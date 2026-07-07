import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'reqchangepos.model.dart';
import 'reqchangepos_labels.dart';
import 'package:flutterapp/utils/app_debug_log.dart';


class ReqChangePosController {
  TextEditingController editingController = TextEditingController();
  List<ReqChangePosAllNameModel> duplicatehost = <ReqChangePosAllNameModel>[];
  List<ReqChangePosAllNameModel> host = <ReqChangePosAllNameModel>[];
  List<ReqChangePosReqDataModel> reqData = <ReqChangePosReqDataModel>[];
  String dataType = '';
  String dataid = '';
  String dataName = '';
  String rowid = '';
  String inactive = '';
  final txtClickSelectData = '(กดเลือกข้อมูลที่นี่)';



void filterSearchResults(BuildContext context, setState, String query) {
  List<ReqChangePosAllNameModel> dummySearchList = <ReqChangePosAllNameModel>[];
  dummySearchList.addAll(duplicatehost);
  if(query.isNotEmpty) {
    List<ReqChangePosAllNameModel> dummyListData = <ReqChangePosAllNameModel>[];
    for (var item in dummySearchList) {
      if(item.name.toUpperCase().contains(query.toUpperCase())) {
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

Future<bool> getALLName(BuildContext context, setState) async {
  bool succ = false;
  final sv = Services();
  sv.showLoading = false;
  final params = {"name": editingController.text.trim()};
    sv.apiUrl = 'api/requestchange/allname/get';
    return await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        if (body['fnsuccess'] == 'true') {
          final x = ReqChangePosAllNameModel();
          List<ReqChangePosAllNameModel> dummyListData = <ReqChangePosAllNameModel>[];
          dummyListData = x.toMyLIST(body['data'], null);
          duplicatehost.addAll(dummyListData);
          setState((){
            host.addAll(dummyListData);
          });
          appDebugLog(host.length);
          succ = true;
        } else {
          final message = body['message']?.toString() ?? 'โหลดรายการปลายทางไม่สำเร็จ';
          appDebugLog('Error3!!! ${res['body']}');
          if (context.mounted) {
            Services().alertOK(context, 'โหลดไม่สำเร็จ', message);
          }
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
        if (context.mounted) {
          Services().alertOK(context, 'โหลดไม่สำเร็จ', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        }
      }
      return succ;
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
      if (context.mounted) {
        Services().alertOK(context, 'โหลดไม่สำเร็จ', onError.toString());
      }
      return succ;
    });
}

Future<bool>  getDataByUser(BuildContext context, setState) async {
  bool succ = false;
  reqData = <ReqChangePosReqDataModel>[];
  final sv = Services();
  sv.showLoading = false;
  final params = {"id": ""};
    sv.apiUrl = 'api/requestchange/data/get';
    return await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          final x = ReqChangePosReqDataModel();
          // setState((){
            reqData = x.toMyLIST(body['data'], null);
          // });
          appDebugLog(reqData.length);
          if(reqData.isNotEmpty){
            dataid='-';
            dataName=txtClickSelectData;
          }
          succ = true;
        } else {
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
      return succ;
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
      return succ;
    });
}

Future<String> scanQR(BuildContext context,setState) async {
    String qr = '';
    try {
      qr = (await scanBarcodeOrQr(context)) ?? '';
      if(Services().runOnMobliePhone==false){
        if (qr==''){
          qr='01-0000003'; // ถัง
        }
      }
    } catch (e) {
      qr='';
      if (context.mounted) {
        Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
      }
    }
    return qr;
  }

void saveDATA(BuildContext context, setState,String qr) async{

  appDebugLog('-----------------------------------------');
  appDebugLog('dataid: $dataid  /  dataType: $dataType');
  appDebugLog('-----------------------------------------');

  if(dataType=='zon'){dataid=dataName;}

  final displayName = reqChangePosSavedDestinationName(dataType, dataName);
 
  final sv = Services();
  sv.showLoading = false;
  final params = {
    "id": rowid,
    "data_id": dataid,
    "data_type": dataType,
    "data_name": displayName,
    "qrcode": qr,
    "inactive": inactive,
  };
  // appDebugLog(params);
  sv.apiUrl = 'api/requestchange/data/save';
  await sv.postData(params,context,null).then((res) {
    if (!context.mounted) return;
    if (res['statusCode'] == 200) {
      final body = json.decode(res['body']);
      appDebugLog(body);
      if (body['fnsuccess'] == 'true') {
        appDebugLog('id=${body['id']}');
        String id = body['id'].toString();
        appDebugLog('id1=$id');
        if (id != '') {
          ReqChangePosReqDataModel d = ReqChangePosReqDataModel();
          if(inactive=='0'){
            d.id = id;
            d.datatype = dataType;
            d.dataid = dataid;
            d.dataname = displayName;
            d.qrcode = qr;
            setState(() {
              reqData.add(d);
            });
          }else{
            List<ReqChangePosReqDataModel> fetchData = <ReqChangePosReqDataModel>[];
            for (var d in reqData) { 
              if(d.id!=id){
                fetchData.add(d);
              }
            }
            reqData = <ReqChangePosReqDataModel>[];
            setState((){
              reqData.addAll(fetchData);
            });            
          }
        }
      } else {
        appDebugLog('Error3!!! ${res['body']}');
        Services().alertOK(context, "ผิดพลาด!!! #$qr", body['message'].toString());
      }
    } else {
      appDebugLog('Error2!!! ${res['body']}');
    }
    rowid='';
    inactive='0';
  }).catchError((onError) {
    appDebugLog('Error1!!! saveDATA():  $onError');
    rowid='';
    inactive='0';
  });    
}  















}

