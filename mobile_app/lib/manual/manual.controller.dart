import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class ManualController {
  ScanQrBin scanQrBin = ScanQrBin();
  
  TextEditingController editingController = TextEditingController();
  List<ManualAllPOSModel> duplicatehost = <ManualAllPOSModel>[];
  List<ManualAllPOSModel> allPOS = <ManualAllPOSModel>[];
  List<ManualQrCodeModel> qrCODE = <ManualQrCodeModel>[];
  List<ManualDataModel> datas = <ManualDataModel>[];

  String dataType = '';
  String dataid = '';
  String dataName = '';
  String rowid = '';
  String inactive = '';
  final txtClickSelectData = '(กดเลือกข้อมูลที่นี่)';
  

  Future<List<ManualAllPOSModel>> getDATA() async{
    List<ManualAllPOSModel> dt = <ManualAllPOSModel>[];
    // Services().setGlobalVariable(Services().keyManualAddQRCODE,"[]").then((value){}); // CLEAR
    await Services().getGlobalVariable(Services().keyAllPOS).then((value){
      appDebugLog(value);
      var d = json.decode(value);
      dt =  ManualAllPOSModel().toMyLIST(d, null);
      // appDebugLog(dt.length);
      return dt;
    });
    return dt;
  }

  Future<List<ManualQrCodeModel>> getAllQrCodeLocalStorage() async{
    List<ManualQrCodeModel> dt = <ManualQrCodeModel>[];
    String manualAddQRCODE = '';
    await Services().getGlobalVariable(Services().keyQRCODE).then((value) {
      manualAddQRCODE = value;
      // appDebugLog(value);
      // appDebugLog('-------2----------');      
      if(manualAddQRCODE!=''){
        var d = json.decode(manualAddQRCODE);
        dt = ManualQrCodeModel().toMyLIST(d, null);
      }
      // appDebugLog(jsonEncode(dt));
      // appDebugLog('-------2----------');
    });
    return dt;
  }

  Future<List<ManualDataModel>> getAddQrCodeLocalStorage() async{
    List<ManualDataModel> dt = <ManualDataModel>[];
    List<ManualDataModel> tmp = <ManualDataModel>[];
    String manualAddQRCODE = '';
    await Services().getGlobalVariable(Services().keyManualAddQRCODE).then((value) {
      appDebugLog(value);
      manualAddQRCODE = value;
      if(manualAddQRCODE!=''){
        var d = json.decode(manualAddQRCODE);
        dt = ManualDataModel().toMyLIST(d, null);
      }
      for (var r in dt) { 
        if(r.tp==dataType && r.id==dataid){
          ManualDataModel d = ManualDataModel();
          d.no=(tmp.length+1).toString();
          d.tp=r.tp;
          d.id=r.id;
          d.qid=r.qid;
          d.wg=r.wg;
          tmp.add(d);
        }
      }
      // appDebugLog(dt.length);
    });
    return tmp;
    //return dt;
  }

  void filterSearchResults(BuildContext context, setState, String query) {
  List<ManualAllPOSModel> dummySearchList = <ManualAllPOSModel>[];
  dummySearchList.addAll(duplicatehost);
  if(query.isNotEmpty) {
    List<ManualAllPOSModel> dummyListData = <ManualAllPOSModel>[];
    for (var item in dummySearchList) {
      if(item.name.toUpperCase().contains(query.toUpperCase())) {
        dummyListData.add(item);
      }
    }
    setState(() {
      allPOS.clear();
      allPOS.addAll(dummyListData);
    });
    return;
  } else {
    setState(() {
      allPOS.clear();
      allPOS.addAll(duplicatehost);
    });
  }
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

    // qr='01-0000103';
    return qr;
  }

  String getQrIdInLocalStorage(String qrcode){
  String qrid = '';
  appDebugLog(qrcode);
  appDebugLog(qrCODE.length);
  for (var d in qrCODE) { 
    // appDebugLog(d.qrcode);
    if(d.qrcode==qrcode){qrid=d.id; }
  }
  return qrid; 
}

  String getQrCodeInLocalStorage(String qrid){
    String qrCode = '';
    if(qrid=="0"){
      qrCode="01-0000000";
    }else{
      for (var d in qrCODE) { 
        if(d.id==qrid){qrCode=d.qrcode; continue;}
      }
    }
    return qrCode;
  }

  String getTankWeightInLocalStorage(String qrid){
    String tankWeight = '0.00';
    for (var d in qrCODE) { 
      if(d.id==qrid){
        tankWeight=Services().fnnum(d.tankweight.replaceAll("null", "0.00"), 2);
        continue;
      }
    }
    return tankWeight;
  }

  Future<String> addQrCodeScanToLocalStorage(BuildContext context,setState,String qrcode,String weight) async {
  String qrid = "";
  if(qrcode=="01-0000000"){
    qrid = getQrIdInLocalStorage(qrcode);
    if(qrid==''){qrid='0';}
    if(double.parse(weight)<=0 || weight.length > 6){
      Services().alertOK(context, "น้ำหนักผิดพลาด!!!", "โปรดกรอกน้ำหนักใหม่!!!");
      return "";
    } 
  } else {
    weight = scanQrBin.getDataFromBluetooth();
    qrid = getQrIdInLocalStorage(qrcode);
  }
  
  // appDebugLog(qrid);
  // appDebugLog(weight);
  if(weight==''){weight='0.00';}


  if(qrcode!=""){

    if(weight=='0.00'){
      // await Services().alertOK(context, 'บลูธูท!!!', 'ไม่สามารถเชิ่อมต่อบลูธูทได้!!!').then((value) {
      // });
      await Services().showDialogEnterData(context, "คีย์มือ", "กรอกน้ำหนักขยะ(กก.)").then((wg) {
        weight = wg;
      });
      if(weight==''){return "";}
    }
  }

  // double tankWeight = double.parse(getTankWeightInLocalStorage(qrid)); 
  // appDebugLog('tankWeight: ' + tankWeight.toString());
  // weight = (double.parse(weight) - tankWeight).toString();
  // if(double.parse(weight)<0){weight='0.00';}

  weight = Services().fnnum(weight, 2);
  ManualDataModel d = ManualDataModel();
  d.no=datas.length.toString();
  d.tp=dataType;
  d.id=dataid;
  d.qid=qrid;
  d.wg=weight;
  setState(() {
      datas.add(d);
  });
  // appDebugLog(datas.length);

  List<ManualDataModel> dt = <ManualDataModel>[];
  List<ManualDataModel> tmp = <ManualDataModel>[];
  String manualAddQRCODE = '';
  await Services().getGlobalVariable(Services().keyManualAddQRCODE).then((value) {
    // appDebugLog(value);
    manualAddQRCODE = value;
    if(manualAddQRCODE!=''){
      var d = json.decode(manualAddQRCODE);
      tmp = ManualDataModel().toMyLIST(d, null);
      for (var r in tmp) {
        if(r.id!=dataid){
          dt.add(r);
        }
      }
      dt.addAll(datas);
      // datas = dt;
    }
  });


  String strQRCODE = jsonEncode(dt); //json.encode(datas);
  // appDebugLog(strQRCODE.length);
  appDebugLog(strQRCODE);
  Services().setGlobalVariable(Services().keyManualAddQRCODE, strQRCODE).then((value) {
    return "OK";
  });
  return "";
}

void removeQrCodeScanToLocalStorage(BuildContext context,setState,int index) async {
  List<ManualDataModel> tmp = <ManualDataModel>[];
  int i = 0;
  for (var r in datas) {
    if(i!=index){
      ManualDataModel d = ManualDataModel();
      d.no=(tmp.length+1).toString();
      d.tp=r.tp;
      d.id=r.id;
      d.qid=r.qid;
      d.wg=r.wg;
      tmp.add(d);
    }
    i++;
  }
  // appDebugLog(tmp.length);
  setState(() {    
    datas = <ManualDataModel>[];
    if(tmp.isNotEmpty){
      datas.addAll(tmp);
    }
  });


  List<ManualDataModel> dt = <ManualDataModel>[];
  tmp = <ManualDataModel>[];
  String manualAddQRCODE = '';
  await Services().getGlobalVariable(Services().keyManualAddQRCODE).then((value) {
    // appDebugLog(value);
    manualAddQRCODE = value;
    if(manualAddQRCODE!=''){
      var d = json.decode(manualAddQRCODE);
      tmp = ManualDataModel().toMyLIST(d, null);
      for (var r in tmp) {
        if(r.id!=dataid){
          dt.add(r);
        }
      }
      dt.addAll(datas);
      // datas = dt;
    }
  });

  // appDebugLog(datas.length);
  String strQRCODE = json.encode(dt);
  // appDebugLog(strQRCODE);
  Services().setGlobalVariable(Services().keyManualAddQRCODE, strQRCODE);
}

  void saveDataToServer(BuildContext context, setState,String qr) async{
  // String weight = scanQrBin.getDataFromBluetooth();
  // Services sv = new Services();
  // final params = {"id":rowid, "data_id": dataid,"data_type": dataType,"qrcode": qr,"weight": weight,"inactive": inactive};
  // // appDebugLog(params);
  // sv.apiUrl = 'api/manual/data/save';
  // await sv.postData(params,context,null).then((res) {
  //   if (res['statusCode'] == 200) {
  //     final body = json.decode(res['body']);
  //     appDebugLog(body);
  //     if (body['fnsuccess'] == 'true') {
  //       appDebugLog('id='+body['id'].toString());
  //       String id = body['id'].toString();
  //       appDebugLog('id1='+id);
  //       if (id != '') {
  //         ManualDataModel d = new ManualDataModel();
  //         if(inactive=='0'){
  //           String preName = '';
  //           if(dataType=='car'){preName='ทะเบียนรถ ';}
  //           if(dataType=='zon'){preName='สาย ';}
  //           d.id = id;
  //           d.datatype = dataType;
  //           d.dataid = dataid;
  //           d.dataname = preName + dataName;
  //           d.qrcode = qr;
  //           setState(() {
  //             datas.add(d);
  //           });
  //         }else{
  //           List<ManualDataModel> fetchData = List();
  //           datas.forEach((d) { 
  //             if(d.id!=id){
  //               fetchData.add(d);
  //             }
  //           });
  //           datas = List();
  //           setState((){
  //             datas.addAll(fetchData);
  //           });            
  //         }
  //       }
  //     } else {
  //       appDebugLog('Error3!!! '+res['body']);
  //       Services().alertOK(context, "ผิดพลาด!!! #" + qr, body['message'].toString());
  //     }
  //   } else {
  //     appDebugLog('Error2!!! '+res['body'].toString());
  //     Services().alertOK(context, "ผิดพลาด!!! #" + qr, "statusCode: " + res['statusCode'].toString());
  //   }
  //   rowid='';
  //   inactive='0';
  // }).catchError((onError) {
  //   appDebugLog('Error1!!! saveDATA():  ' + onError.toString());
  //   Services().alertOK(context, "ผิดพลาด!!! #" + qr, onError.toString());
  //   rowid='';
  //   inactive='0';
  // });    
}  






}
