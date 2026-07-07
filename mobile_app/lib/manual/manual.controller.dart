import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/offline/offline_pending_notifier.dart';
import 'package:flutterapp/offline/offline_sync_feedback.dart';
import 'package:flutterapp/offline/offline_transaction_draft.dart';
import 'package:flutterapp/offline/offline_transaction_draft_store.dart';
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
    if (dataType == 'hos') {
      final hospitalId = int.tryParse(dataid) ?? 0;
      if (hospitalId > 0) {
        final draft =
            await OfflineTransactionDraftStore.instance.findByHospitalId(
          hospitalId,
        );
        if (draft != null) {
          return draft.lines.asMap().entries.map((entry) {
            final line = entry.value;
            final d = ManualDataModel();
            d.no = (entry.key + 1).toString();
            d.tp = dataType;
            d.id = dataid;
            d.qid = line.qrId;
            d.wg = line.weightKg;
            return d;
          }).toList();
        }
      }
    }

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

  if (dataType == 'hos') {
    await _persistDraftLines();
    OfflinePendingNotifier.instance.bump();
    if (context.mounted) {
      OfflineSyncFeedback.showDraftSaved(context);
    }
    return '';
  }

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

  if (dataType == 'hos') {
    await _persistDraftLines();
    OfflinePendingNotifier.instance.bump();
    return;
  }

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

  Future<void> _persistDraftLines() async {
    final hospitalId = int.tryParse(dataid) ?? 0;
    if (hospitalId <= 0) return;

    final draft = await OfflineTransactionDraftStore.instance.getOrCreateForHospital(
      hospitalId: hospitalId,
      hospitalName: dataName,
    );

    final lines = datas.map((row) {
      final qrcode = getQrCodeInLocalStorage(row.qid);
      return OfflineDraftLine(
        qrcode: qrcode,
        qrId: row.qid,
        weightKg: row.wg,
        isScan: qrcode == '01-0000000' ? 'N' : 'Y',
      );
    }).toList();

    await OfflineTransactionDraftStore.instance.saveLines(
      clientTxnId: draft.clientTxnId,
      lines: lines,
    );
  }


}
