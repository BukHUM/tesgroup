import 'dart:convert';
import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/utils/services.dart';

class ManualController {
  ScanQrBin scanQrBin = new ScanQrBin();
  
  TextEditingController editingController = TextEditingController();
  List<ManualAllPOSModel> duplicatehost = List();
  List<ManualAllPOSModel> allPOS = List();
  List<ManualQrCodeModel> qrCODE = List();
  List<ManualDataModel> datas = List();

  String dataType;
  String dataid;
  String dataName;
  String rowid;
  String inactive;
  final txtClickSelectData = '(กดเลือกข้อมูลที่นี่)';
  

  Future<List<ManualAllPOSModel>> getDATA() async{
    List<ManualAllPOSModel> dt = List();
    // Services().setGlobalVariable(Services().keyManualAddQRCODE,"[]").then((value){}); // CLEAR
    await Services().getGlobalVariable(Services().keyAllPOS).then((value){
      print(value);
      var d = json.decode(value);
      dt =  ManualAllPOSModel().toMyLIST(d, null);
      // print(dt.length);
      return dt;
    });
    return dt;
  }

  Future<List<ManualQrCodeModel>> getAllQrCodeLocalStorage() async{
    List<ManualQrCodeModel> dt = List();
    String manualAddQRCODE = '';
    await Services().getGlobalVariable(Services().keyQRCODE).then((value) {
      manualAddQRCODE = value;
      // print(value);
      // print('-------2----------');      
      if(manualAddQRCODE!=''){
        var d = json.decode(manualAddQRCODE);
        dt = ManualQrCodeModel().toMyLIST(d, null);
      }
      // print(jsonEncode(dt));
      // print('-------2----------');
    });
    return dt;
  }

  Future<List<ManualDataModel>> getAddQrCodeLocalStorage() async{
    List<ManualDataModel> dt = List();
    List<ManualDataModel> tmp = List();
    String manualAddQRCODE = '';
    await Services().getGlobalVariable(Services().keyManualAddQRCODE).then((value) {
      print(value);
      manualAddQRCODE = value;
      if(manualAddQRCODE!=''){
        var d = json.decode(manualAddQRCODE);
        dt = ManualDataModel().toMyLIST(d, null);
      }
      dt.forEach((r) { 
        if(r.tp==dataType && r.id==dataid){
          ManualDataModel d = new ManualDataModel();
          d.no=(tmp.length+1).toString();
          d.tp=r.tp;
          d.id=r.id;
          d.qid=r.qid;
          d.wg=r.wg;
          tmp.add(d);
        }
      });
      // print(dt.length);
    });
    return tmp;
    //return dt;
  }

  void filterSearchResults(BuildContext context, setState, String query) {
  List<ManualAllPOSModel> dummySearchList = List<ManualAllPOSModel>();
  dummySearchList.addAll(duplicatehost);
  if(query.isNotEmpty) {
    List<ManualAllPOSModel> dummyListData = List();
    dummySearchList.forEach((item) {
      if(item.name.toUpperCase().contains(query.toUpperCase())) {
        dummyListData.add(item);
      }
    });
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

    // qr='01-0000103';
    return qr;
  }

  String getQrIdInLocalStorage(String qrcode){
  String qrid = '';
  print(qrcode);
  print(qrCODE.length);
  qrCODE.forEach((d) { 
    // print(d.qrcode);
    if(d.qrcode==qrcode){qrid=d.id; }
  });
  return qrid; 
}

  String getQrCodeInLocalStorage(String qrid){
    String qrCode = '';
    if(qrid=="0"){
      qrCode="01-0000000";
    }else{
      qrCODE.forEach((d) { 
        if(d.id==qrid){qrCode=d.qrcode; return qrCode;}
      });
    }
    return qrCode;
  }

  String getTankWeightInLocalStorage(String qrid){
    String tankWeight = '0.00';
    qrCODE.forEach((d) { 
      if(d.id==qrid){
        tankWeight=Services().fnnum(d.tankweight.replaceAll("null", "0.00"), 2);
        return tankWeight;
      }
    });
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
  
  // print(qrid);
  // print(weight);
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
  // print('tankWeight: ' + tankWeight.toString());
  // weight = (double.parse(weight) - tankWeight).toString();
  // if(double.parse(weight)<0){weight='0.00';}

  weight = Services().fnnum(weight, 2);
  ManualDataModel d = new ManualDataModel();
  d.no=datas.length.toString();
  d.tp=dataType;
  d.id=dataid;
  d.qid=qrid;
  d.wg=weight;
  setState(() {
      datas.add(d);
  });
  // print(datas.length);

  List<ManualDataModel> dt = List();
  List<ManualDataModel> tmp = List();
  String manualAddQRCODE = '';
  await Services().getGlobalVariable(Services().keyManualAddQRCODE).then((value) {
    // print(value);
    manualAddQRCODE = value;
    if(manualAddQRCODE!=''){
      var d = json.decode(manualAddQRCODE);
      tmp = ManualDataModel().toMyLIST(d, null);
      tmp.forEach((r){
        if(r.id!=dataid){
          dt.add(r);
        }
      });
      dt.addAll(datas);
      // datas = dt;
    }
  });


  String strQRCODE = jsonEncode(dt); //json.encode(datas);
  // print(strQRCODE.length);
  print(strQRCODE);
  Services().setGlobalVariable(Services().keyManualAddQRCODE, strQRCODE).then((value) {
    return "OK";
  });
  return "";
}

void removeQrCodeScanToLocalStorage(BuildContext context,setState,int index) async {
  List<ManualDataModel> tmp = List();
  int i = 0;
  datas.forEach((r){
    if(i!=index){
      ManualDataModel d = new ManualDataModel();
      d.no=(tmp.length+1).toString();
      d.tp=r.tp;
      d.id=r.id;
      d.qid=r.qid;
      d.wg=r.wg;
      tmp.add(d);
    }
    i++;
  });
  // print(tmp.length);
  setState(() {    
    datas = List();
    if(tmp.length>0){
      datas.addAll(tmp);
    }
  });


  List<ManualDataModel> dt = List();
  tmp = List();
  String manualAddQRCODE = '';
  await Services().getGlobalVariable(Services().keyManualAddQRCODE).then((value) {
    // print(value);
    manualAddQRCODE = value;
    if(manualAddQRCODE!=''){
      var d = json.decode(manualAddQRCODE);
      tmp = ManualDataModel().toMyLIST(d, null);
      tmp.forEach((r){
        if(r.id!=dataid){
          dt.add(r);
        }
      });
      dt.addAll(datas);
      // datas = dt;
    }
  });

  // print(datas.length);
  String strQRCODE = json.encode(dt);
  // print(strQRCODE);
  Services().setGlobalVariable(Services().keyManualAddQRCODE, strQRCODE);
}

  void saveDataToServer(BuildContext context, setState,String qr) async{
  // String weight = scanQrBin.getDataFromBluetooth();
  // Services sv = new Services();
  // final params = {"id":rowid, "data_id": dataid,"data_type": dataType,"qrcode": qr,"weight": weight,"inactive": inactive};
  // // print(params);
  // sv.apiUrl = 'api/manual/data/save';
  // await sv.postData(params,context,null).then((res) {
  //   if (res['statusCode'] == 200) {
  //     final body = json.decode(res['body']);
  //     print(body);
  //     if (body['fnsuccess'] == 'true') {
  //       print('id='+body['id'].toString());
  //       String id = body['id'].toString();
  //       print('id1='+id);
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
  //       print('Error3!!! '+res['body']);
  //       Services().alertOK(context, "ผิดพลาด!!! #" + qr, body['message'].toString());
  //     }
  //   } else {
  //     print('Error2!!! '+res['body'].toString());
  //     Services().alertOK(context, "ผิดพลาด!!! #" + qr, "statusCode: " + res['statusCode'].toString());
  //   }
  //   rowid='';
  //   inactive='0';
  // }).catchError((onError) {
  //   print('Error1!!! saveDATA():  ' + onError.toString());
  //   Services().alertOK(context, "ผิดพลาด!!! #" + qr, onError.toString());
  //   rowid='';
  //   inactive='0';
  // });    
}  






}