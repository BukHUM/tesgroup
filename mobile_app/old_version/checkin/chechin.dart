// import 'dart:convert';
//import 'dart:developer';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkin/scan.dart';
import 'dart:async';

import 'package:flutterapp/utils/services.dart';

class CheckIN extends StatefulWidget {
  @override
  _CheckINState createState() => _CheckINState();
}

class _CheckINState extends State<CheckIN> {
  String serverDateTime = "";
  List datas = List();
  dynamic chkinUserinfo;


  final keyLocalCheckIN = 'LocalCheckIN';

  @override
  void initState() {
    getLocalCheckIN();
    //serverDateTime = checkIN.serverDateTime;
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
            centerTitle: true,
            actions: [
              Container(
                  padding: EdgeInsets.fromLTRB(0.0, 0.0, 5.0, 0.0),
                  child: IconButton(
                      icon: Container(
                        color: Colors.white,
                        padding: EdgeInsets.all(2.0),
                        child: Image.asset('images/qrcode.png'),
                      ),
                      onPressed: () {
                        gotoScanPage();
                      }))
            ],
            title: Text(
              'รายการสแกนเข้างาน',
            )),
        body: Center(
          child: SingleChildScrollView(
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: <Widget>[
                Column(
                  children: <Widget>[
                    SizedBox(
                      height: 10.0,
                    ),
                    Text(
                      'รายการสแกนเข้างาน: ',
                      style:
                          TextStyle(fontSize: 16.0, color: Colors.green[500]),
                    ),
                    dataTableCheckIN(),
                    SizedBox(
                      height: 10.0,
                    ),
                    Text(
                      serverDateTime,
                      style:
                          TextStyle(fontSize: 16.0, color: Colors.green[500]),
                    ),
                    SizedBox(
                      height: 10.0,
                    ),
                    btnClear(),
                    SizedBox(
                      height: 10.0,
                    ),
                    btnScanQrCheckIN(),
                    SizedBox(
                      height: 200.0,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<bool> _onWillPop() async {
    Navigator.pop(context, chkinUserinfo);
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

  void gotoScanPage() {
    MaterialPageRoute materialPageRoute =
        MaterialPageRoute(builder: (BuildContext context) => Scan());
    Navigator.of(context)
        .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
        .then((res) {
          chkinUserinfo = res;
          getLocalCheckIN();
        });
    //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
  }

  Widget btnScanQrCheckIN() {
    return RaisedButton(
      onPressed: () {
        gotoScanPage();
      },
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(10.0),
        side: BorderSide(color: Colors.red),
      ),
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 200.0,
        height: 75.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFFF57F17),
              Color(0xFFFDD835),
            ],
          ),
          borderRadius: BorderRadius.all(
            Radius.circular(10.0),
          ),
        ),
        padding: const EdgeInsets.only(top: 18.0, bottom: 18.0),
        child: const Text('สแกนบัตรเข้างาน',
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
      ),
    );
  }

  Widget btnClear() {
    if (datas.length <= 0) {
      return SizedBox();
    }

    return RaisedButton(
      onPressed: () {
        new Services()
            .alertYesNo(context, 'แน่ใจหรือไม่?', 'ยืนยันลบรายการสแกนเข้างาน')
            //confClear()
            .then((value) {
          if (value == true) {
            clearLocalDataCheckIN();
          }
        });
      },
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(10.0),
        side: BorderSide(color: Colors.red),
      ),
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        width: 200.0,
        height: 50.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFFF44336),
              Color(0xFFEF9A9A),
            ],
          ),
          borderRadius: BorderRadius.all(
            Radius.circular(10.0),
          ),
        ),
        //padding: const EdgeInsets.only(top: 5.0, bottom: 5.0),
        child: const Text('ล้างข้อมูล',
            style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: Colors.white)),
      ),
    );
  }

  void clearLocalDataCheckIN() {
    Services sv = Services();
    sv.setGlobalVariable(keyLocalCheckIN, '').then((value) {
      setState(() {
        datas = List();
      });
    }).catchError((onError) {
      print(onError);
    });
  }

  getLocalCheckIN() async {
    // print('getLocalCheckIN()');
    Services sv = Services();
    sv.getGlobalVariable('LocalCheckIN').then((value) {
      print(value);

      // if (value != '') {
      //   var d = json.decode(value);
      //   //print(d);
      //   final x = MapDataLocalCheckIN();
      //   datas = x.toMyLIST(d, null);
      //   setState(() {
      //     datas = x.toMyLIST(d, null);
      //   });
      //   //print(datas.length);
      // } else {
      //   setState(() {
      //     datas = List();
      //   });
      // }
    }).catchError((onError) {
      print('err->getLocalCheckIN(): ' + onError.toString());
      setState(() {
        datas = List();
      });
    });
  }

  Widget dataTableCheckIN() {
    return DataTable(
      columns: [
        DataColumn(label: Text('ชื่อพนักงาน'), numeric: false, tooltip: ''),
        DataColumn(
            label: Text('วัน-เวลาสแกนบัตร'), numeric: false, tooltip: ''),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                    Text(
                      data.fullname,
                    ), onTap: () {
                  print('Selected ${data.fullname}');
                }),
                DataCell(
                    Text(
                      data.checkin,
                    ), onTap: () {
                  print('Selected ${data.checkin}');
                }),
              ],
            ),
          )
          .toList(),
    );
  }


  // Future<PositionAndAddress> getGeoLocate() async{
  //   PositionAndAddress pos = await GeoLocateServices().getPositionAndAddress();
  //   print(pos.position);
  //   print(pos.address);
  //   print(' ${pos.address.locality}, ${pos.address.adminArea},${pos.address.subLocality}, ${pos.address.subAdminArea},${pos.address.addressLine}, ${pos.address.featureName},${pos.address.thoroughfare}, ${pos.address.subThoroughfare}');
  //   return pos;
  // }


}
