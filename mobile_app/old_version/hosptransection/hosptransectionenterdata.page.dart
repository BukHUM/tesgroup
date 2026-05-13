import 'dart:convert';

import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:progress_dialog/progress_dialog.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'bluetooth.controller.dart';


class HospTransectionEnterData extends StatefulWidget {
  final HospitalsModel parameters;
  final List<HospTransectionModel> datas;
  final dynamic qrcodecanover;
  final Position posGPS;
  final BluetoothServices btSevices;
  HospTransectionEnterData({Key key, @required this.parameters, this.datas, this.qrcodecanover, this.posGPS, this.btSevices}) : super(key: key);

  @override
  _HospTransectionEnterDataState createState() => _HospTransectionEnterDataState();
}

class _HospTransectionEnterDataState extends State<HospTransectionEnterData> {
  TextEditingController fieldQrcode = new TextEditingController();
  TextEditingController fieldWeight = new TextEditingController();
  TextEditingController fieldMoveTo = new TextEditingController();
  List<HospTransectionModel> datas = List();

  ProgressDialog pr;

  BluetoothServices btSevices;// = new BluetoothServices();  
  List<ManualQrCodeModel> qrCODE = List();


  @override
  void initState() {
    new Future.delayed(const Duration(milliseconds: 10), (){
          btSevices = this.widget.btSevices;
          HospTransectionModel tmp = new HospTransectionModel();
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
    super.initState();
  }
  


  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Text('บันทึกน้ำหนักมูลฝอย(คีย์มือ)'),
          centerTitle: true,
          actions: [
            Container(
              padding: EdgeInsets.fromLTRB(0.0, 0.0, 10.0, 0.0),
              child: IconButton(
                icon: Icon(
                  FontAwesomeIcons.qrcode,
                  // IconData(0xe956, fontFamily: 'MaterialIcons'), // iconQrcode
                  // Icons.refresh,
                  size: 35.0,
                ),
                onPressed: () {
                  scanQrCODE();
                },
              ),
            ),
          ],
        ),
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
                        Text('เพิ่มรายการเก็บขน (คีย์มือ)',style: TextStyle(fontSize: 14),),
                        //SizedBox(height: 0.0,),
                        txtQR(),
                        txtWeight(),
                        SizedBox(height: 12.0,),
                        //radioMoveToHospital(),
                        //radioMoveToCar(),
                        // Row(
                        //   children: <Widget>[
                        //     SizedBox(width: 10,),
                        //     Expanded(child: radioMoveToHospital1(),),
                        //     radioMoveToCar1(),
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
  await new Future.delayed(const Duration(milliseconds: 500), () {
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
  return
  RaisedButton(
    child: Container(padding: EdgeInsets.fromLTRB(0, 13, 0, 13), child: Text('นน.บนเครื่องชั่ง',style: TextStyle(fontSize: 14.0,),)),
    onPressed: (){
      getDataFromBluetooth().then((qtyWeight) {
        if(qtyWeight!=''){
          String qrCode = '0';
          if(fieldQrcode.text.toString().trim() == ''){fieldQrcode.text = qrCode;}
          fieldWeight.text = qtyWeight;
          saveData();
        }
      }).catchError((onError){
        Services().alertOK(context, 'Blutooth!!!', 'Error!!! ' + onError.toString());
      });
    },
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
          labelStyle: TextStyle(
            color: Colors.green.shade200,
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
          labelStyle: TextStyle(
            color: Colors.green.shade200,
          )),
    ),
  );  
}

Widget radioMoveToHospital1(){
  return 
    Row(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Container(
        width: 20,
        child: 
        Radio(
          activeColor: Color(0xFFF9A825),
          //focusColor: Color(0xFFF9A825),
          //hoverColor: Color(0xFFF9A825),
          value: 'hos',
          groupValue: fieldMoveTo.text,
          onChanged: (String value) { 
            setState(() {
              fieldMoveTo.text = 'hos';
            });                        
          },),
        ),
        FlatButton(
          padding: EdgeInsets.all(0),
          onPressed: (){
            setState(() {
              fieldMoveTo.text = 'hos';
            });          
          },
          child: Text('นำถังไว้ที่เดิม',style: TextStyle(color: Color(0xFFF9A825),),),
          ),
      ],
    );
}
Widget radioMoveToCar1(){
  return 
    Row(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Container(
        width: 20,
        child: 
        Radio(
          activeColor: Color(0xFF2196F3),
          //focusColor: Color(0xFFF9A825),
          //hoverColor: Color(0xFFF9A825),
          value: 'car',
          groupValue: fieldMoveTo.text,
          onChanged: (String value) { 
            setState(() {
              fieldMoveTo.text = 'car';
            });                        
          },),
        ),
        FlatButton(
        padding: EdgeInsets.fromLTRB(5, 0, 0, 0),
        onPressed: (){
          setState(() {
            fieldMoveTo.text = 'car';
          });          
        },
        child: Text('นำถังขึ้นรถ-TES.',style: TextStyle(color: Color(0xFF2196F3),),),            
        ),
    ],
    );
}

Widget radioMoveToHospital(){
  return 
    ListTile(
      onTap: (){
          setState(() {
            fieldMoveTo.text = 'hos';
          });
      },
      title: const Text('นำถังไว้ที่เดิม',style: TextStyle(color: Color(0xFFF9A825),),),
      leading: Radio(
        activeColor: Color(0xFFF9A825),
        //focusColor: Color(0xFFF9A825),
        //hoverColor: Color(0xFFF9A825),
        value: 'hos',
        groupValue: fieldMoveTo.text,
        onChanged: (String value) { 
          setState(() {
            fieldMoveTo.text = 'hos';
          });                        
        },
      ),
    );
}
Widget radioMoveToCar(){
  return 
    ListTile(
      onTap: (){
          setState(() {
            fieldMoveTo.text = 'car';
          });
      },
      title: const Text('นำถังขึ้นรถ-TES.',style: TextStyle(color: Color(0xFF2196F3),),),
      leading: Radio(
        activeColor: Color(0xFF2196F3),
        value: 'car',
        groupValue: fieldMoveTo.text,
        onChanged: (String value) {
          setState(() {
            fieldMoveTo.text = 'car';
          });                        
          },
      ),
    );  
}

Widget btnSAVE(){
  fieldMoveTo.text = 'car';
  return
  RaisedButton(
    child: Container(padding: EdgeInsets.fromLTRB(5, 10, 5, 10), child: Text('บันทึกข้อมูล',style: TextStyle(fontSize: 18.0,),)),
    onPressed: (){
      saveData();
    },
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
          pr = new ProgressDialog(context);
          pr = ProgressDialog(context,
              type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
          await pr.show();          
          ScanQrBin().saveTransectionDTL(context, fieldQrcode.text, fieldWeight.text,fieldMoveTo.text,false, widget.parameters,widget.posGPS)
          .then((res){
            pr.hide();
            // print('saved: '+res.toString());
            if(res.toString()=='null'){
              Services().flushBarAlert(context, 'ผิดพลาด!!!', 'โปรดตรวจสอบข้อมูลและลองใหม่อีกครั้ง', 15,true);
            } else {
                setState(() {
                  datas = HospTransectionModel().toMyLIST(res.jsonData, null);
                  // fieldQrcode.text = '';
                  fieldMoveTo.text = '';
                  fieldWeight.text = '';
                });
            }
          }).catchError((onError){pr.hide();});
        }
      });
}

  bool checkQrcodeCanOver(){
  String qrcode = fieldQrcode.text;
  print(qrcode);
  bool res = true;
    for(int i=0;i<datas.length;i++){
      String qr = datas[i].qrcode;
      if(qrcode==qr){
        res=false;
        break;
      }
    }

    if(res==false){
      print(widget.qrcodecanover);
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

    if(res==false){Services().alertOK(context, 'คิวอาร์โค้ดซ้ำ#'+qrcode, 'ไม่สามารถสแกนคิวอาร์โค้ดซ้ำได้!!!');}
  return res;
}

  void getData() async{
    // pr = new ProgressDialog(context);
    // pr = ProgressDialog(context,
    //     type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    // await pr.show();

    // Services sv = Services();
    // var param = {"transection_id":widget.parameters.id};
    // print('param: '+param.toString());
    // sv.apiUrl = 'api/gettransectiondtl';
    // sv.postData(param)
    // .then((res){
    //   datas = List();
    //   pr.hide();
    //   if(res['statusCode'].toString()=='200'){
    //     var body = json.decode(res['body']);
    //     print(body);
    //     if(body['fnsuccess'].toString()=='true'){
    //       var jsn = json.decode(json.encode(body['data']));
    //       setState(() {
    //         datas = HospTransectionModel().toMyLIST(jsn, null);
    //       });
    //     } else {
    //       print('Error!!! msg: '+body['fnsuccess'].toString());
    //     }
    //   } else {
    //     print('Error!!! statusCode: '+res['statusCode'].toString());
    //   }
    // })
    // .catchError((onError){
    //   datas = List();
    //   pr.hide();
    //   print('Error!!! getData(): '+onError.toString());
    // });
    datas = widget.datas;
  }  


  Future<String>  scanQrCODE() async {
    // _datas = datas;

    final _flashOnController = TextEditingController(text: "Flash on");
    final _flashOffController = TextEditingController(text: "Flash off");
    final _cancelController = TextEditingController(text: "Exit scan");

    var _aspectTolerance = 0.00;
    var _selectedCamera = -1;
    var _useAutoFocus = true;
    var _autoEnableFlash = false;

    String qrcode = '';
    String msg = '';
    
    try {
      var options = ScanOptions(
        strings: {
          "cancel": _cancelController.text,
          "flash_on": _flashOnController.text,
          "flash_off": _flashOffController.text,
        },
        //restrictFormat: selectedFormats,
        useCamera: _selectedCamera,
        autoEnableFlash: _autoEnableFlash,
        android: AndroidOptions(
          aspectTolerance: _aspectTolerance,
          useAutoFocus: _useAutoFocus,
        ),
      );

      await BarcodeScanner.scan(options: options)
      .then((result){
        qrcode = result.rawContent;
      }).catchError((onError){print('Error:  '+onError.toString());});
    } on PlatformException catch (e) {
      var result = ScanResult(
        type: ResultType.Error,
        format: BarcodeFormat.unknown,
      );

      if (e.code == BarcodeScanner.cameraAccessDenied) {
        qrcode = '';
        msg = 'The user did not grant the camera permission!';
        result.rawContent = msg;
      } else {
        qrcode = '';
        msg = 'Unknown error: $e';
        result.rawContent = msg;
      }
    }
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
  



  Future<bool> _onWillPop() async {
    Navigator.pop(context, datas);
    return true;
  }

  
    Widget dataTableWeight() {
    if (datas.length <= 0) {
      return SizedBox();
    }
    return DataTable(
      columnSpacing: 15.0,
      columns: [
        DataColumn(
            label: Text(
              '#',
              style: TextStyle(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'คิวอาร์โค้ด',
              style: TextStyle(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง',
              style: TextStyle(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ขยะ',
              style: TextStyle(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง+ขยะ',
              style: TextStyle(fontSize: 16.0),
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
                          TextStyle(),
                    ), onTap: () {
                  print('Selected ${data.seq}');
                }),
                DataCell(
                    Text(
                      data.qrcode,
                      style:
                          TextStyle(),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.qrcode}');
                }),
                DataCell(
                    Text(
                      data.tankweight,
                      style:
                          TextStyle(),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.tankweight}');
                }),
                DataCell(
                    Text(
                      data.wasteweight,
                      style:
                          TextStyle(),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.wasteweight}');
                }),
                DataCell(
                    Row(
                    children: <Widget>[
                    Expanded(child: Container(width: 60, child: Text(data.tankwasteweight,style:TextStyle(),textAlign: TextAlign.left,),),),
                    IconButton(
                        alignment: Alignment.centerLeft,
                        padding: EdgeInsets.all(0.0),
                        icon: Icon(Icons.delete_forever,color: Colors.red,size: 30,),
                        onPressed: () {
                        Services().showDialogConfirm(context, 'ลบข้อมูล', 'ยืนยันลบข้อมูลนี้หรือไม่ !!!\nลบน้ำหนักถัง+ขยะ '+data.tankwasteweight.toString()+' กก.')
                        .then((value){
                          if(value==true){
                            HospTransctionCtrl().deleteAndinsertTransectionDTL(context,data.transectionid, data.seq,data.qrcode)
                            .then((res) {
                              setState(() {
                                datas=res;
                              });
                            });
                          }
                        });                          
                        },
                    ),
                    ],
                    ),
                  onTap: () {
                  print('Selected ${data.tankwasteweight}');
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
                //   ///print('delete');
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
