import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'dart:convert';

import 'package:flutterapp/utils/services.dart';

class Scan extends StatefulWidget {
  @override
  _ScanState createState() => _ScanState();
}

class _ScanState extends State<Scan> {
  String scanResult = "...";
  String _fullName = '';
  String _checkin = '';
  String _qrcode = '';
  dynamic userinfo;
  
  
  final _flashOnController = TextEditingController(text: "Flash on");
  final _flashOffController = TextEditingController(text: "Flash off");
  final _cancelController = TextEditingController(text: "Cancel");

  var _aspectTolerance = 0.00;
  var _selectedCamera = -1;
  var _useAutoFocus = true;
  var _autoEnableFlash = false;


  @override
  void initState() {
    scanQr();
    super.initState();
  }

  Future scanQr() async {
    var qrcode='';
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

      var result = await BarcodeScanner.scan(options: options);
      qrcode = result.rawContent; // .toString();
      //print("scan: " + qrcode);
      //qrcode = '12345';
      if(Services().runOnMobliePhone==false){
        if (qrcode==''){qrcode='02-0000001';}
      }
      if (qrcode==''){
        Navigator.pop(context);
        return false;
      }
      // setState(() => scanResult = 'กำลังตรวจสอบ: ' + qrcode);
    } on PlatformException catch (e) {
      // print('---------------------------------------------');
      // print(e.message);
      qrcode='';
      // var result = ScanResult(
      //   type: ResultType.Error,
      //   format: BarcodeFormat.unknown,
      // );

      if (e.code == BarcodeScanner.cameraAccessDenied) {
        Services().alertOK(context, 'Camera Access Denied', 'The user did not grant the camera permission!!!');
        // setState(() {
        //   result.rawContent = 'The user did not grant the camera permission!';
        // });
      } else {
        Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
        //result.rawContent = 'Unknown error: $e';
      }
      // setState(() {
      //   scanResult = result.toString();
      // });
    }
    if(qrcode!=''){checkQrCode(qrcode);}
  }

  void checkQrCode(String qrcode) async{
    var flsh = Services().flushBarAlert(context, 'GPS', 'กำลังค้นหาพิกัด...', 60, true);
    PositionAndAddress pos = await GeoLocateServices().getPositionAndAddress();
    flsh.dismiss(context);
    String _latitude = pos.position.latitude.toString();
    String _longitude = pos.position.longitude.toString();
    String _chkaddress = pos.fullAddress;
    
    Services sv = Services();
    var param = {"qrcode": qrcode,"latitude":_latitude,"longitude":_longitude,"chk_address":_chkaddress};
    sv.apiUrl = 'api/checkin';
    sv.postData(param,context,null).then((value) {
      print('----------------------------------------------');
      print('checkQrCode: '+ value.toString());

      var res = MapHTTP.fromJson(value);
      // print(res.statusCode);
      // print(res.body);
      // print(res.body.fnsuccess);
      // print(res.body.data);
      // print(res.body.message);
      // print(res.body.data['serverDate']);

      if (res.statusCode == '200') {
        //...

        //qrcode = '55555';
        if(res.body.fnsuccess.toString()=='false'){
          Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!')
          .then((value) {
            Navigator.pop(context);
          });
          return;
        }
        userinfo = res.body.data[0];
        setState(() {
          _fullName = userinfo['full_name'];
          _checkin = userinfo['checkin'];
          _qrcode = qrcode;
          //scanResult = "QrCode: ${qrcode} ชื่อ: ${fullName} \n เวลาสแกนเข้างาน: ${checkin}";
        });

        
        Services sv = Services();
        List<MapDataLocalCheckIN> data = List();
        sv.getGlobalVariable(sv.keyLocalCheckIN).then((value) {
          //print(value);
          if (value == '') {
            data.add(MapDataLocalCheckIN.fromJson(
                {"full_name": _fullName, "checkin": _checkin}));
          } else {
            var d = json.decode(value);
            final x = MapDataLocalCheckIN();
            var newData = {"full_name": _fullName, "checkin": _checkin};
            data = x.toMyLIST(d,newData);
            //data.add(MapDataLocalCheckIN.fromJson({"full_name": _fullName, "checkin": _checkin}));
          }
          //print('data: ' + json.encode(data));
          sv
              .setGlobalVariable(sv.keyLocalCheckIN, json.encode(data))
              .then((value) {})
              .catchError((onError) {
            print('err-1: ' + onError.toString());
          });
        }).catchError((onError) {
          print('err-2: ' + onError.toString());
        });
      } else {
        print(res.statusCode);
        print(res.body.message);
      }
    }).catchError((onError) {
      showDialog(
        context: context,
        builder: (context) => new AlertDialog(
          title: new Text('Error in DateTime Server!!!'),
          content: new Text(onError),
          actions: <Widget>[
            new FlatButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: new Text('OK'),
            ),
          ],
        ),
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
        onWillPop: _onWillPop,
        child: Scaffold(
          appBar: AppBar(
            centerTitle: true,
            title: Text('สแกนบัตรเข้างาน'),
          ),
          body: SafeArea(
            child: Center(
                  child: Column(
                mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  Text(
                    'Qrcode: ' + _qrcode, style:  TextStyle(fontSize: 18.0,color: Colors.orange.shade300,),
                  ),
                  SizedBox(height: 10.0,),
                  Text(
                    'ชื่อพนักงาน:',style:  TextStyle(fontSize: 14.0,color: Colors.black26,),
                  ),
                  Text(
                    _fullName,style:  TextStyle(fontSize: 20.0,color: Colors.green[400],),
                  ),                  
                  SizedBox(height: 10.0,),
                  Text(
                    'เวลาสแกน: ' + _checkin,style:  TextStyle(fontSize: 18.0,color: Colors.blue[300],),
                  ),
                  SizedBox(
                    height: 50.0,
                  ),
                  btnOK(),
                  SizedBox(height: 30.0,),
                ],
              )),
          ),
        ));
  }


  Widget btnOK() {
    if(_fullName==''){
      return SizedBox(height: 0,);
    }
    return RaisedButton(
      onPressed: () { Navigator.pop(context, userinfo); },
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(10.0),
        side: BorderSide(color: Colors.lightBlue),
      ),
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 250.0,
        height: 65.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF03A9F4),
              Color(0xFFE1F5FE),
            ],
          ),
          borderRadius: BorderRadius.all(
            Radius.circular(10.0),
          ),
        ),
        //padding: const EdgeInsets.only(top: 5.0, bottom: 5.0),
        child: const Text('บันทึกเวลาเรียบร้อยแล้ว',
            style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                color: Colors.black87)),
      ),
    );
  }


  Future<bool> _onWillPop() async {
    Navigator.pop(context, userinfo);
    return true;
  }
  // Future<bool> _onWillPop() async {
  //   return (await showDialog(
  //         context: context,
  //         builder: (context) => new AlertDialog(
  //           title: new Text('Are you sure?'),
  //           content: new Text('Do you want to exit an App'),
  //           actions: <Widget>[
  //             new FlatButton(
  //               onPressed: () => Navigator.of(context).pop(false),
  //               child: new Text('No'),
  //             ),
  //             new FlatButton(
  //               onPressed: () => Navigator.of(context).pop(true),
  //               child: new Text('Yes'),
  //             ),
  //           ],
  //         ),
  //       )) ??
  //       false;
  // }

}

