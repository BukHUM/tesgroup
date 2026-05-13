// import 'dart:convert';
// import 'dart:ffi';
// import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.page.dart';
import 'package:flutterapp/factory/factory.page.dart';
import 'package:flutterapp/firstweight/firstweight.page.dart';
import 'package:flutterapp/home/testshare.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.page.dart';
import 'package:intl/intl.dart';
import 'dart:async';

import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/hospitals/hospitals.page.dart';

// import 'package:flutterapp/printpos/printpos.dart';


class MyHome extends StatefulWidget {
  final dynamic userinfo;
  MyHome({Key key, @required this.userinfo}) : super(key: key);


  @override
  _MyHomeState createState() => _MyHomeState();
}

class _MyHomeState extends State<MyHome> {
  DateTime _dateTimeServer;
  bool isShowError = true;
  bool isNeedCheckIN = false;

  @override
  void initState() {
    // print(widget.userinfo);
    checkTimeDIFF();
    fetchGetDateTime();
    _dateTimeServer = DateTime(1900, 01, 01); //DateTime.now();
    // Timer.periodic(Duration(seconds: 1), (Timer t) => _getTime());
    _getTime();
    super.initState();
  }
  checkTimeDIFF(){
    int diff = int.parse(widget.userinfo['checkin_diff_hh'].toString().replaceAll('null', '999'));
    if(diff>15){isNeedCheckIN=true;}    
  }

  
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: SingleChildScrollView(
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: <Widget>[
              Column(
                //mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  textCompany(),
                  SizedBox(
                    height: 20.0,
                  ),
                  logoImage(),
                  showDateTime(),
                  SizedBox(
                    height: 30.0,
                  ),
                  sizeBox(0),
                  btnHospitalTransection(),
                  // Row(children: <Widget>[btnHospitalTransection(),SizedBox(width: 1,),btnFactoryTransection(),],),
                  sizeBox(5),
                  btnFactoryTransection(),
                  sizeBox(25),
                  btnScanQrCheckIN(),
                  SizedBox(height: 3.0,),
                  btnRequestChangePosition(),
                  SizedBox(height: 3.0,),
                  btnScanQrSaveFirstWeight(),
                  SizedBox(height: 3.0,),
                  // btnScanQrSavePositionToHosFac(),
                  // // Row(children: <Widget>[btnScanQrSaveFirstWeight(),SizedBox(width: 5,),btnScanQrSendDamagedBin(),],),
                  // SizedBox(
                  //   height: 3.0,
                  // ),
                  btnSignOUT(),
                  SizedBox(
                    height: 15.0,
                  ),
                  Container(
                    alignment: Alignment.center,
                    child: Text('MobileApp Version. ' + Services().appVersion,style: TextStyle(fontSize: 11),),
                  )
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget sizeBox(double myHeight){
    if(isNeedCheckIN==true){myHeight=0;}
    return
    SizedBox(
      height: myHeight,
    );
  }

  Widget boxButtonPage() {
    return null;
  }

  Widget textCompany() {
    return Text(
      Services().companyShotName,
      style: TextStyle(fontSize: 14.0, fontWeight: FontWeight.bold),
    );
  }

  Widget logoImage() {
    return Container(
      width: 125.0,
      height: 125.0,
      margin: const EdgeInsets.only(bottom: 20.0),
      child: Image.asset('images/logo.png'),
    );
  }

  Widget showDateTime() {
    var _showDateTime =
        DateFormat('dd/MM/yyyy HH:mm:ss').format(_dateTimeServer).toString();
    return Column(
      children: <Widget>[
        Text('Server DateTime:'),
        Text(
          _showDateTime,
          style: TextStyle(fontSize: 18.0, fontWeight: FontWeight.bold),
        ),
        isShowError
            ? Text('Wait date and time on the server...',
                style: TextStyle(color: Colors.red, fontSize: 10.0),
              )
            : SizedBox(),
      ],
    );
  }

  Widget btnScanQrCheckIN() {
    return RaisedButton(
      onPressed: () {
        isShowError = false;
        if (isShowError) {
        } else {
          MaterialPageRoute materialPageRoute =
              MaterialPageRoute(builder: (BuildContext context) => CheckInPrepare());
          Navigator.of(context)
              .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
              .then((res) {
                isNeedCheckIN=res;
              });
          //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
        }
      },
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 350.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFFF57F17),
              Color(0xFFFDD835),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 10, bottom: 11),
        child: const Text('สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ',
            style: TextStyle(fontSize: 18,color: Colors.white, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
      ),
    );
  }
  
  Widget btnScanQrSaveFirstWeight() {
    return RaisedButton(
      onPressed: () {
        isShowError = false;
        if (isShowError) {
        } else {
          MaterialPageRoute materialPageRoute =
              MaterialPageRoute(builder: (BuildContext context) => FirstWeight(paramsdatatype: '',));
          Navigator.of(context)
              .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
              .then((res) {
                // ...
              });
          //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
        }
      },
      padding: const EdgeInsets.all(0.0),
      child: Container(
        // width: 173.0,
        width: 350.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF311B92),
              Color(0xFF9575CD),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 10, bottom: 11),
        child: const Text('เก็บน้ำหนักถังครั้งแรก',
            // style: TextStyle(fontSize: 12,color: Colors.white, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
            style: TextStyle(fontSize: 18,color: Colors.white, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
      ),
    );
  }

  Widget btnScanQrSavePositionToHosFac() {
    return RaisedButton(
      onPressed: () {
        isShowError = false;
        if (isShowError) {
        } else {
          MaterialPageRoute materialPageRoute =
              MaterialPageRoute(builder: (BuildContext context) => FirstWeight(paramsdatatype:'setposition'));
          Navigator.of(context)
              .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
              .then((res) {
                // ...
              });
          //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
        }
      },
      padding: const EdgeInsets.all(0.0),
      child: Container(
        // width: 173.0,
        width: 350.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF640058),
              Color(0xFFFF00B2),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 10, bottom: 11),
        child: const Text('ระบุสถานที่เก็บถัง',
            // style: TextStyle(fontSize: 12,color: Colors.white, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
            style: TextStyle(fontSize: 18,color: Colors.white, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
      ),
    );
  }


  Widget btnScanQrSendDamagedBin() {
    return RaisedButton(
      onPressed: () {
        isShowError = false;
        if (isShowError) {
          // ...
        } else {

          MaterialPageRoute materialPageRoute =
              MaterialPageRoute(builder: (BuildContext context) => TestShare());
          Navigator.of(context)
              .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
              .then((res) {
                // isNeedCheckIN=res;
              });
          //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton

          // MaterialPageRoute materialPageRoute =
          //     MaterialPageRoute(builder: (BuildContext context) => DamagePage());
          // Navigator.of(context)
          //     .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          //     .then((res) {
          //       // isNeedCheckIN=res;
          //     });
          // //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
        }
      },
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 172.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF000000),
              Color(0xFF797979),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 7, bottom: 8),
        child: const Text('แจ้งถังชำรุดเสียหาย\nแจ้งจำหน่ายถัง',
            style: TextStyle(fontSize: 12,color: Colors.white, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
      ),
    );
  }

  Widget btnHospitalTransection() {
    if(isNeedCheckIN==true){return SizedBox(height: 0,);}

    return RaisedButton(
      onPressed: () {
        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => Hospitals());
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              //...
            });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
      },
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 350.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF2ECC00),
              Color(0xFF86FF62),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 8, bottom: 9),
        child: const Text('รายการเก็บขนมูลฝอย\nโรงพยาบาล',
            style: TextStyle(fontSize: 15,color: Colors.white, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
      ),
    );
  }

  Widget btnFactoryTransection() {
    if(isNeedCheckIN==true){return SizedBox(height: 0,);}
    
    return RaisedButton(
      onPressed: () {
        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => FactoryPage());
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              //...
            });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton        
      },
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 350.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF009FFF),
              Color(0xFF8ED4FF),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 8, bottom: 9),
        child: const Text('รายการส่งมูลฝอย\nโรงงานเผา',
            style: TextStyle(fontSize: 15,color: Colors.white,  fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
      ),
    );
  }

  Widget btnRequestChangePosition() {
    if(isNeedCheckIN==true){return SizedBox(height: 0,);}
    
    return RaisedButton(
      onPressed: () {
        // String txt = "~€…‘’“”•–— กขฃคฅฆงจฉชซฌญฎฏฐฑฒณดตถทธนบปผฝพฟภมยรฤลฦวศษสหฬอฮ ะาิีุู -_+*/.{}";
        // for (var i = 0; i < txt.length; i++) {
        //   var aaa = txt.codeUnitAt(i);
        //   print(aaa);
        // }

        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => ReqChangePosPage());
            // MaterialPageRoute(builder: (BuildContext context) => PrintPOS());
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              //...
            });
        
      },
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 350.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF643E00),
              Color(0xFF643E00),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 8, bottom: 9),
        child: const Text('ร้องขอเปลี่ยนข้อมูลถัง',
            style: TextStyle(fontSize: 18,color: Colors.white,  fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
      ),
    );
  }




  Widget btnSignOUT(){
    return RaisedButton(
      onPressed: () {
        Services().setGlobalVariable(Services().keyUserProfile, '')
        .then((value) {
          Services().setGlobalVariable(Services().keyToken, '')
          .then((value) {
            MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => Login());
            //Navigator.of(context).push(materialPageRoute); //เร้าท์นี้จะทำให้มีปุ่ม backButton
            Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton        
          });
        });
      },
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 350.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFFFF0000),
              Color(0xFFFF7777),
            ],
          ),
        ),
        padding: const EdgeInsets.only(top: 10, bottom: 11),
        child: const Text('ออกจากระบบ',
            style: TextStyle(fontSize: 18, color: Colors.white, fontWeight: FontWeight.bold)),
      ),
    );
  }


  void _getTime() {
    var _nextDateTimeServer = _dateTimeServer.add(new Duration(seconds: 1));
    setState(() {
      _dateTimeServer = _nextDateTimeServer;
    });
    new Future.delayed(const Duration(milliseconds: 1000), _getTime);
  }

  void fetchGetDateTime() {
    Services sv = Services();
    sv.showLoading=false;
    var params = {};
    sv.apiUrl = "api/getdatetime";
    sv.getData(params,context,null).then((value) {
      var res = MapHTTP.fromJson(value);
      // print(res.statusCode);
      // print(res.body);
      // print(res.body.fnsuccess);
      // print(res.body.data);
      // print(res.body.message);
      // print(res.body.data['serverDate']);

      if (res.statusCode == '200') {
        setState(() {
          isShowError = false;
          _dateTimeServer =
              DateTime.parse(res.body.data['serverDate'].toString());
        });
      }
    }).catchError((onError) {
      isShowError = true;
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







}
