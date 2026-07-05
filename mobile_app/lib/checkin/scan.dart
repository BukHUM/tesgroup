import 'package:flutter/material.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'dart:convert';

import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class Scan extends StatefulWidget {
  const Scan({super.key});

  @override
  State<Scan> createState() => _ScanState();
}

class _ScanState extends State<Scan> {
  String scanResult = "...";
  String _fullName = '';
  String _checkin = '';
  String _qrcode = '';
  dynamic userinfo;

  @override
  void initState() {
    scanQr();
    super.initState();
  }

  Future scanQr() async {
    var qrcode = '';
    try {
      final result = await scanBarcodeOrQr(context);
      if (!mounted) return;
      qrcode = result ?? '';
      if (Services().runOnMobliePhone == false) {
        if (qrcode == '') {
          qrcode = '02-0000001';
        }
      }
      if (qrcode == '') {
        Navigator.pop(context);
        return false;
      }
    } catch (e) {
      if (!mounted) return;
      Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
    }
    if (qrcode != '') {
      checkQrCode(qrcode);
    }
  }

  void checkQrCode(String qrcode) async{
    var flsh = Services().flushBarAlert(context, 'GPS', 'กำลังค้นหาพิกัด...', 60, true);
    PositionAndAddress pos = await GeoLocateServices().getPositionAndAddress();
    if (!mounted) {
      flsh?.dismiss(true);
      return;
    }
    flsh?.dismiss(true);
    String latitude = pos.position!.latitude.toString();
    String longitude = pos.position!.longitude.toString();
    String chkaddress = pos.fullAddress;
    
    Services sv = Services();
    var param = {"qrcode": qrcode,"latitude":latitude,"longitude":longitude,"chk_address":chkaddress};
    sv.apiUrl = 'api/checkin';
    sv.postData(param,context,null).then((value) {
      if (!mounted) return;
      appDebugLog('----------------------------------------------');
      appDebugLog('checkQrCode: $value');

      var res = MapHTTP.fromJson(value);
      // appDebugLog(res.statusCode);
      // appDebugLog(res.body);
      // appDebugLog(res.body.fnsuccess);
      // appDebugLog(res.body.data);
      // appDebugLog(res.body.message);
      // appDebugLog(res.body.data['serverDate']);

      if (res.statusCode == '200') {
        //...

        //qrcode = '55555';
        if(res.body.fnsuccess.toString()=='false'){
          Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!')
          .then((value) {
            if (!mounted) return;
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
        List<MapDataLocalCheckIN> data = <MapDataLocalCheckIN>[];
        sv.getGlobalVariable(sv.keyLocalCheckIN).then((value) {
          //appDebugLog(value);
          if (value == '') {
            data.add(MapDataLocalCheckIN.fromJson(
                {"full_name": _fullName, "checkin": _checkin}));
          } else {
            var d = json.decode(value);
            final helper = MapDataLocalCheckIN(fullname: '', checkin: '');
            var newData = {"full_name": _fullName, "checkin": _checkin};
            data = helper.toMyLIST(d, newData);
            //data.add(MapDataLocalCheckIN.fromJson({"full_name": _fullName, "checkin": _checkin}));
          }
          //appDebugLog('data: ' + json.encode(data));
          sv
              .setGlobalVariable(sv.keyLocalCheckIN, json.encode(data))
              .then((value) {})
              .catchError((onError) {
            appDebugLog('err-1: $onError');
          });
        }).catchError((onError) {
          appDebugLog('err-2: $onError');
        });
      } else {
        appDebugLog(res.statusCode);
        appDebugLog(res.body.message);
      }
    }).catchError((onError) {
      if (!mounted) return;
      showDialog(
        context: context,
        builder: (context) => AlertDialog(
          title: Text('Error in DateTime Server!!!'),
          content: Text(onError.toString()),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: Text('OK'),
            ),
          ],
        ),
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
        canPop: false,
        onPopInvokedWithResult: (bool didPop, Object? result) {
          if (didPop || !context.mounted) return;
          Navigator.of(context).pop(userinfo);
        },
        child: TesScreenScaffold(
          title: 'สแกนบัตรเข้างาน',
          body: SafeArea(
            child: Center(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: <Widget>[
                    Text(
                      'Qrcode: $_qrcode',
                      textAlign: TextAlign.center,
                      style: AppTheme.prompt(
                        fontSize: 17,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.primary600,
                      ),
                    ),
                    const SizedBox(height: 10),
                    Text(
                      'ชื่อพนักงาน:',
                      style: AppTheme.prompt(
                        fontSize: 14,
                        color: AppTheme.gray600,
                      ),
                    ),
                    Text(
                      _fullName,
                      textAlign: TextAlign.center,
                      style: AppTheme.prompt(
                        fontSize: 20,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.success,
                      ),
                    ),
                    const SizedBox(height: 10),
                    Text(
                      'เวลาสแกน: $_checkin',
                      textAlign: TextAlign.center,
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.primary600,
                      ),
                    ),
                    const SizedBox(height: 28),
                    btnOK(),
                    const SizedBox(height: 24),
                  ],
                ),
              ),
            ),
          ),
        ));
  }


  Widget btnOK() {
    if (_fullName == '') {
      return const SizedBox.shrink();
    }
    return SizedBox(
      width: 280,
      child: FilledButton(
        onPressed: () => Navigator.pop(context, userinfo),
        child: const Text('บันทึกเวลาเรียบร้อยแล้ว'),
      ),
    );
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

