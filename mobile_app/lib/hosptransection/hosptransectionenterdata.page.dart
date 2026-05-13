import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'bluetooth.controller.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';


class HospTransectionEnterData extends StatefulWidget {
  final HospitalsModel parameters;
  final List<HospTransectionModel> datas;
  final dynamic qrcodecanover;
  final Position posGPS;
  final BluetoothServices btSevices;
  const HospTransectionEnterData({
    super.key,
    required this.parameters,
    required this.datas,
    required this.qrcodecanover,
    required this.posGPS,
    required this.btSevices,
  });

  @override
  State<HospTransectionEnterData> createState() => _HospTransectionEnterDataState();
}

class _HospTransectionEnterDataState extends State<HospTransectionEnterData> {
  TextEditingController fieldQrcode = TextEditingController();
  TextEditingController fieldWeight = TextEditingController();
  TextEditingController fieldMoveTo = TextEditingController();
  List<HospTransectionModel> datas = <HospTransectionModel>[];

  ProgressDialog? pr;

  late BluetoothServices btSevices;
  List<ManualQrCodeModel> qrCODE = <ManualQrCodeModel>[];


  @override
  void initState() {
    super.initState();
    Future.delayed(const Duration(milliseconds: 10), (){
          btSevices = widget.btSevices;
          HospTransectionModel tmp = HospTransectionModel();
          tmp.id = "";
          tmp.qrcode = "";
          tmp.seq = "";
          tmp.qrid = "";
          tmp.tankwasteweight = "";
          tmp.tankweight = "";
          tmp.transectionid = "";
          tmp.wastetypeid = "";
          tmp.wasteweight = "";        
          setState(() {
            //fieldMoveTo.text = 'hos';
            for(int i=0;i<1;i++){
              datas.add(tmp);
            }
          });
          getData();
          getAllQrCodeLocalStorage().then((value) {
            qrCODE.addAll(value);
          });
      }
    );
  }
  


  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(datas);
      },
      child: TesScreenScaffold(
        title: 'บันทึกน้ำหนักมูลฝอย(คีย์มือ)',
        actions: [
          IconButton(
            tooltip: 'สแกนคิวอาร์',
            icon: Icon(
              FontAwesomeIcons.qrcode,
              size: 22.0,
              color: AppTheme.primary700,
            ),
            onPressed: () => scanQrCODE(),
          ),
        ],
        body: ListView(
          children: <Widget>[
            Column(
              children: <Widget>[
                SizedBox(height: 10.0,),
                Card(
                  margin: EdgeInsets.fromLTRB(15, 10, 15, 0),
                  child: Container( 
                    padding: EdgeInsets.fromLTRB(15, 10, 15, 15),
                    child: Column(
                      children: <Widget>[
                        Text('เพิ่มรายการเก็บขน (คีย์มือ)',style: AppTheme.prompt(fontSize: 14),),
                        //SizedBox(height: 0.0,),
                        txtQR(),
                        txtWeight(),
                        SizedBox(height: 12.0,),
                        // ตัวเลือกปลายทางถัง — ใช้ RadioGroup (รวมทั้งกลุ่มในวิดเจ็ตเดียว)
                        // radioMoveToChoiceList(),
                        // Row(
                        //   children: <Widget>[
                        //     SizedBox(width: 10,),
                        //     Expanded(child: radioMoveToChoiceRow()),
                        //     SizedBox(width: 10,),
                        //   ],
                        // ),
                        SizedBox(height: 12.0,),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            btnGetWeight(),
                            SizedBox(width: 10.0,),              
                            btnSAVE(),
                        ],)
                    ],),
                  )
                ,),
                SizedBox(height: 20.0,),
                SizedBox(height: 10.0,),
                dataTableWeight(),
                SizedBox(height: 50.0,),
              ],
            ),
          ], 
        ),
      ),
    );
  }

Future<String> getDataFromBluetooth() async{
  String qtyWeight = '';
  btSevices.initState(context);
  await Future.delayed(const Duration(milliseconds: 500), () {
    if (!mounted) return;
    if(btSevices.isConnectedBluetooth){
      qtyWeight = btSevices.stringData.toString().replaceAll('+', '').replaceAll('kg', '').trim();    
    } else {
      // reConnectBlutooth();
      Services().alertOK(context, 'Blutooth!!!', 'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!');
    }
  });
  return qtyWeight;
}



Widget btnGetWeight(){
  return Expanded(
    child: TesGradientActionButton(
      label: 'นน.บนเครื่องชั่ง',
      height: 48,
      gradientColors: const [AppTheme.primary700, AppTheme.primary500],
      onPressed: (){
      getDataFromBluetooth().then((qtyWeight) {
        if (!mounted) return;
        if(qtyWeight!=''){
          String qrCode = '0';
          if(fieldQrcode.text.toString().trim() == ''){fieldQrcode.text = qrCode;}
          fieldWeight.text = qtyWeight;
          saveData();
        }
      }).catchError((onError){
        if (!mounted) return;
        Services().alertOK(context, 'Blutooth!!!', 'Error!!! $onError');
      });
    },
  ),
  );
}

Widget txtQR(){
  return
  Container(
    padding: EdgeInsets.fromLTRB(15, 0, 15, 0),
    //width: 250.0,
    child: TextField(
      controller: fieldQrcode,
      decoration: InputDecoration(
          labelText: 'กรอกคิวอาร์โค้ด',
          labelStyle: AppTheme.prompt(
            color: AppTheme.success,
          )),
    ),
  );
}
Widget txtWeight(){
  return
  Container(
    padding: EdgeInsets.fromLTRB(15, 0, 15, 0),
    //width: 250.0,
    child: TextField(
      keyboardType: TextInputType.number,
      //inputFormatters: <TextInputFormatter>[WhitelistingTextInputFormatter.digitsOnly],
      controller: fieldWeight,
      decoration: InputDecoration(
          labelText: 'กรอกน้ำหนัก',
          labelStyle: AppTheme.prompt(
            color: AppTheme.success,
          )),
    ),
  );  
}

  /// ค่าที่ใช้กับ [RadioGroup] — รองรับเฉพาะ `hos` / `car` (ค่าอื่นถือเป็น `car`)
  String _moveToGroupValue() {
    return fieldMoveTo.text == 'hos' ? 'hos' : 'car';
  }

  void _setMoveTo(String value) {
    setState(() {
      fieldMoveTo.text = value;
    });
  }

  /// แถวกะทัดรัด: สองตัวเลือกในกลุ่มเดียว (เดิมแยก [radioMoveToHospital1] + [radioMoveToCar1])
  Widget radioMoveToChoiceRow() {
    return RadioGroup<String>(
      groupValue: _moveToGroupValue(),
      onChanged: (String? value) {
        if (value == null) return;
        _setMoveTo(value);
      },
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          SizedBox(
            width: 20,
            child: Radio<String>(
              value: 'hos',
              activeColor: const Color(0xFFF9A825),
            ),
          ),
          TextButton(
            style: TextButton.styleFrom(padding: EdgeInsets.zero),
            onPressed: () => _setMoveTo('hos'),
            child: Text(
              'นำถังไว้ที่เดิม',
              style: AppTheme.prompt(color: const Color(0xFFF59E0B), fontWeight: FontWeight.w600),
            ),
          ),
          const SizedBox(width: 8),
          SizedBox(
            width: 20,
            child: Radio<String>(
              value: 'car',
              activeColor: const Color(0xFF2196F3),
            ),
          ),
          TextButton(
            style: TextButton.styleFrom(padding: EdgeInsets.fromLTRB(5, 0, 0, 0)),
            onPressed: () => _setMoveTo('car'),
            child: Text(
              'นำถังขึ้นรถ-TES.',
              style: AppTheme.prompt(color: AppTheme.primary600, fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }

  /// รายการแบบ ListTile (เดิมแยก [radioMoveToHospital] + [radioMoveToCar])
  Widget radioMoveToChoiceList() {
    return RadioGroup<String>(
      groupValue: _moveToGroupValue(),
      onChanged: (String? value) {
        if (value == null) return;
        _setMoveTo(value);
      },
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          ListTile(
            onTap: () => _setMoveTo('hos'),
            title: Text(
              'นำถังไว้ที่เดิม',
              style: AppTheme.prompt(color: const Color(0xFFF59E0B), fontWeight: FontWeight.w600),
            ),
            leading: Radio<String>(
              value: 'hos',
              activeColor: const Color(0xFFF9A825),
            ),
          ),
          ListTile(
            onTap: () => _setMoveTo('car'),
            title: Text(
              'นำถังขึ้นรถ-TES.',
              style: AppTheme.prompt(color: AppTheme.primary600, fontWeight: FontWeight.w600),
            ),
            leading: Radio<String>(
              value: 'car',
              activeColor: const Color(0xFF2196F3),
            ),
          ),
        ],
      ),
    );
  }

Widget btnSAVE(){
  fieldMoveTo.text = 'car';
  return Expanded(
    child: TesGradientActionButton(
      label: 'บันทึกข้อมูล',
      height: 48,
      gradientColors: const [Color(0xFF059669), AppTheme.success],
      onPressed: (){
      saveData();
    },
  ),
  );
}

saveData(){
      String q = fieldQrcode.text.toString().trim();
      if(q == '' || fieldWeight.text.toString().trim() == '' || fieldMoveTo.text.toString().trim() == ''){
        Services().flushBarAlert(context, 'ข้อมูลไม่ครบ!!!', 'โปรดทำรายการให้ครบถ้วนก่อน!!!', 10, true);
        return null;
      }
      
      bool qrcodeCanOver = false;
      if(fieldQrcode.text.toString().trim()=="0"){
        qrcodeCanOver = true;
      }else{
        qrcodeCanOver = checkQrcodeCanOver();
      }
      if(qrcodeCanOver==false){return null;}

      if(q!='0'){
        if(getQrIdInLocalStorage(q)==''){
          Services().alertOK(context, "คิวอาร์โค้ด!!!", "ไม่พบคิวอาร์โค้ดถังนี้ในระบบ!!!");
          return null;
        }
      }


      ScanQrBin().showDialogConfirmEnterDATA(context, 'ยืนยันบันทึก', 'ยืนยันบันทึกข้อมูล กดปุ่ม ตกลง')
      .then((value) async{
        if(value==true){
          if (!mounted) return;
          final prDialog = ProgressDialog(context,
              type: ProgressDialogType.plain, isDismissible: true, showLogs: true);
          await prDialog.show();
          if (!mounted) {
            prDialog.hide();
            return;
          }
          ScanQrBin().saveTransectionDTL(context, fieldQrcode.text, fieldWeight.text,fieldMoveTo.text,false, widget.parameters,widget.posGPS)
          .then((res){
            if (!mounted) return;
            prDialog.hide();
            // appDebugLog('saved: '+res.toString());
            if(res==null){
              Services().flushBarAlert(context, 'ผิดพลาด!!!', 'โปรดตรวจสอบข้อมูลและลองใหม่อีกครั้ง', 15,true);
            } else {
                setState(() {
                  datas = HospTransectionModel().toMyLIST(res.jsonData, null);
                  // fieldQrcode.text = '';
                  fieldMoveTo.text = '';
                  fieldWeight.text = '';
                });
            }
          }).catchError((onError){
            if (!mounted) return;
            prDialog.hide();
          });
        }
      });
}

  bool checkQrcodeCanOver(){
  String qrcode = fieldQrcode.text;
  appDebugLog(qrcode);
  bool res = true;
    for(int i=0;i<datas.length;i++){
      String qr = datas[i].qrcode;
      if(qrcode==qr){
        res=false;
        break;
      }
    }

    if(res==false){
      appDebugLog(widget.qrcodecanover);
      if(widget.qrcodecanover!=null){
          for(int i=0;i<widget.qrcodecanover.length;i++){
            dynamic qrcanover = widget.qrcodecanover[i];
            if(qrcanover['qrcode'].toString()==qrcode){
              res = true;
              break;
            }
          }
      }
    }

    if(res==false){Services().alertOK(context, 'คิวอาร์โค้ดซ้ำ#$qrcode', 'ไม่สามารถสแกนคิวอาร์โค้ดซ้ำได้!!!');}
  return res;
}

  void getData() async{
    // pr = new ProgressDialog(context);
    // pr = ProgressDialog(context,
    //     type: ProgressDialogType.plain, isDismissible: true, showLogs: true);
    // await pr.show();

    // Services sv = Services();
    // var param = {"transection_id":widget.parameters.id};
    // appDebugLog('param: '+param.toString());
    // sv.apiUrl = 'api/gettransectiondtl';
    // sv.postData(param)
    // .then((res){
    //   datas = List();
    //   pr.hide();
    //   if(res['statusCode'].toString()=='200'){
    //     var body = json.decode(res['body']);
    //     appDebugLog(body);
    //     if(body['fnsuccess'].toString()=='true'){
    //       var jsn = json.decode(json.encode(body['data']));
    //       setState(() {
    //         datas = HospTransectionModel().toMyLIST(jsn, null);
    //       });
    //     } else {
    //       appDebugLog('Error!!! msg: '+body['fnsuccess'].toString());
    //     }
    //   } else {
    //     appDebugLog('Error!!! statusCode: '+res['statusCode'].toString());
    //   }
    // })
    // .catchError((onError){
    //   datas = List();
    //   pr.hide();
    //   appDebugLog('Error!!! getData(): '+onError.toString());
    // });
    datas = widget.datas;
  }  


  Future<String>  scanQrCODE() async {
    String qrcode = '';
    try {
      qrcode = (await scanBarcodeOrQr(context)) ?? '';
    } catch (e) {
      appDebugLog('Error scanQrCODE: $e');
    }
    if (!mounted) return qrcode;
    String qrid = getQrIdInLocalStorage(qrcode);
    if(qrid==''){
      qrcode='';
      Services().alertOK(context, "คิวอาร์โค้ด!!!", "ไม่พบคิวอาร์โค้ดถังนี้ในระบบ!!!");}
    else{
      fieldQrcode.text = qrcode;
      
    }
    return qrcode;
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
  



  
    Widget dataTableWeight() {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    return DataTable(
      columnSpacing: 15.0,
      columns: [
        DataColumn(
            label: Text(
              '#',
              style: AppTheme.prompt(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'คิวอาร์โค้ด',
              style: AppTheme.prompt(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง',
              style: AppTheme.prompt(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ขยะ',
              style: AppTheme.prompt(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง+ขยะ',
              style: AppTheme.prompt(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                    Text(
                      data.seq,
                      style:
                          AppTheme.prompt(fontSize: 13),
                    ), onTap: () {
                  appDebugLog('Selected ${data.seq}');
                }),
                DataCell(
                    Text(
                      data.qrcode,
                      style:
                          AppTheme.prompt(fontSize: 13),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.qrcode}');
                }),
                DataCell(
                    Text(
                      data.tankweight,
                      style:
                          AppTheme.prompt(fontSize: 13),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.tankweight}');
                }),
                DataCell(
                    Text(
                      data.wasteweight,
                      style:
                          AppTheme.prompt(fontSize: 13),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.wasteweight}');
                }),
                DataCell(
                    Row(
                    children: <Widget>[
                    Expanded(child: SizedBox(width: 60, child: Text(data.tankwasteweight,style:AppTheme.prompt(fontSize: 13),textAlign: TextAlign.left,),),),
                    IconButton(
                        alignment: Alignment.centerLeft,
                        padding: EdgeInsets.all(0.0),
                        icon: Icon(Icons.delete_forever,color: Colors.red,size: 30,),
                        onPressed: () {
                        Services().showDialogConfirm(context, 'ลบข้อมูล', 'ยืนยันลบข้อมูลนี้หรือไม่ !!!\nลบน้ำหนักถัง+ขยะ ${data.tankwasteweight} กก.')
                        .then((value){
                          if(value==true){
                            if (!mounted) return;
                            HospTransctionCtrl().deleteAndinsertTransectionDTL(context,data.transectionid, data.seq,data.qrcode)
                            .then((res) {
                              if (!mounted) return;
                              setState(() {
                                if (res != null) {
                                  datas = res;
                                }
                              });
                            });
                          }
                        });                          
                        },
                    ),
                    ],
                    ),
                  onTap: () {
                  appDebugLog('Selected ${data.tankwasteweight}');
                }),
                // DataCell(
                //     //Text('',)
                //     Container(
                //       width: 0.0,
                //       child: IconButton(
                //         padding: EdgeInsets.all(0.0),
                //         icon: Icon(Icons.delete_forever,color: Colors.red,size: 30,),
                //         onPressed: () {},
                //       ),
                //     )
                //     , onTap: () {
                //   ///appDebugLog('delete');
                //   Services().showDialogConfirm(context, 'ลบข้อมูล', 'ยืนยันลบข้อมูลนี้หรือไม่ !!!\nลบน้ำหนักถัง+ขยะ '+data.tank_waste_weight.toString()+' กก.')
                //   .then((value){
                //     if(value==true){
                //       HospTransctionCtrl().deleteAndinsertTransectionDTL(context,data.transection_id, data.seq)
                //       .then((res) {
                //         setState(() {
                //           datas=res;
                //         });
                //       });
                //     }
                //   });
                // }),
              ],
            ),
          )
          .toList(),
    );
  }











}
