import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/geolocate.services.dart';

import 'package:flutterapp/utils/services.dart';
import 'package:progress_dialog/progress_dialog.dart';



class ScanQrEmp extends StatefulWidget {
  final HospitalsModel parameters;
  final parameters2;
  ScanQrEmp({Key key, @required this.parameters,this.parameters2}) : super(key: key);
  @override
  _ScanQrEmpState createState() => _ScanQrEmpState();
}

class _ScanQrEmpState extends State<ScanQrEmp> {
  String scanResult = "...";
  // String _fullName = '';
  // String _checkin = '';
  // String _qrcode = '';

  
  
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
      var qrcode = result.rawContent; // .toString();
      print(">>>>>>>>>>>>> scan: " + qrcode);
      // if(Services().runOnMobliePhone==false){qrcode='test';}
      //qrcode = '02-0000001'; // driver
      //qrcode = '789123'; // car
      if (qrcode=='' && Services().runOnMobliePhone==true){
        //Navigator.of(context).pop(null);
        Navigator.pop(context,null);
        return false;
      }
      setState(() => scanResult = 'กำลังตรวจสอบ: ' + qrcode);
      checkQrCode(qrcode);
    } on PlatformException catch (e) {
      var result = ScanResult(
        type: ResultType.Error,
        format: BarcodeFormat.unknown,
      );

      if (e.code == BarcodeScanner.cameraAccessDenied) {
        setState(() {
          result.rawContent = 'The user did not grant the camera permission!';
        });
      } else {
        result.rawContent = 'Unknown error: $e';
      }
      setState(() {
        scanResult = result.toString();
      });
    }
  }

  void checkQrCode(String qrcode) async {
    ProgressDialog pr; // = new ProgressDialog();
    pr = new ProgressDialog(context, type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    try {
    await pr.show();    
    } catch (e) {
    }    
    PositionAndAddress pos = await GeoLocateServices().getPositionAndAddress();
    String _latitude = pos.position.latitude.toString();
    String _longitude = pos.position.longitude.toString();
    String _chkaddress = pos.fullAddress;

    Services sv = Services();
    String dtgroup = widget.parameters2['dt_group'].toString();
    String transectionid =  widget.parameters2['transection_id'].toString();
    if(Services().runOnMobliePhone==false){
      if(dtgroup=='car_no'){qrcode='03-0000001';}
      if(dtgroup=='driver'){qrcode='02-0000001';}
      if(dtgroup=='worker'){qrcode='02-0000001';}
    }
    var param = {"qrcode": qrcode, "dt_group": dtgroup, "transection_id": transectionid,"latitude":_latitude,"longitude":_longitude,"chk_address":_chkaddress};
    sv.apiUrl = 'api/addEmployeeToTransection';
    sv.postData(param,context,null)
    .then((res) {
      pr.hide();
      //print('checkQrcode: '+ res.toString());
      Navigator.pop(context,res);
    })
    .catchError((onError) {
      pr.hide();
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
            title: Text('สแกนบัตรพนักงาน'),
          ),
         ));
  }


  Widget btnOK() {
    return RaisedButton(
      onPressed: () { Navigator.pop(context); },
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

