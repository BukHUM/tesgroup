import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkin/scan.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class CheckIN extends StatefulWidget {
  const CheckIN({super.key});

  @override
  State<CheckIN> createState() => _CheckINState();
}

class _CheckINState extends State<CheckIN> {
  String serverDateTime = "";
  List<MapDataLocalCheckIN> datas = <MapDataLocalCheckIN>[];
  dynamic chkinUserinfo;


  final keyLocalCheckIN = 'LocalCheckIN';

  @override
  void initState() {
    super.initState();
    getLocalCheckIN();
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(chkinUserinfo);
      },
      child: TesScreenScaffold(
        title: 'รายการสแกนเข้างาน',
        onRefresh: () async => getLocalCheckIN(),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.pop(context, chkinUserinfo),
        ),
        actions: [
          IconButton(
            tooltip: 'สแกน',
            icon: Padding(
              padding: const EdgeInsets.all(2),
              child: Image.asset('images/qrcode.png'),
            ),
            onPressed: gotoScanPage,
          ),
        ],
        body: Center(
          child: SingleChildScrollView(
            physics: tesRefreshScrollPhysics,
            padding: const EdgeInsets.all(AppTheme.screenPaddingH),
            child: Column(
              children: <Widget>[
                const SizedBox(height: 10),
                Text(
                  'รายการสแกนเข้างาน: ',
                  style: GoogleFonts.prompt(
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.success,
                  ),
                ),
                dataTableCheckIN(),
                const SizedBox(height: 10),
                Text(
                  serverDateTime,
                  style: GoogleFonts.prompt(
                    fontSize: 15,
                    color: AppTheme.primary600,
                  ),
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: 220,
                  child: btnClear(),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: 220,
                  height: 76,
                  child: btnScanQrCheckIN(),
                ),
                const SizedBox(height: 32),
              ],
            ),
          ),
        ),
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
    return TesGradientActionButton(
      label: 'สแกนบัตรเข้างาน',
      height: 76,
      gradientColors: const [
        Color(0xFFF59E0B),
        Color(0xFFFBBF24),
      ],
      onPressed: gotoScanPage,
    );
  }

  Widget btnClear() {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }

    return TesGradientActionButton(
      label: 'ล้างข้อมูล',
      height: 50,
      gradientColors: const [
        Color(0xFFDC2626),
        Color(0xFFF87171),
      ],
      onPressed: () {
        Services()
            .alertYesNo(context, 'แน่ใจหรือไม่?', 'ยืนยันลบรายการสแกนเข้างาน')
            .then((value) {
          if (value == true) {
            clearLocalDataCheckIN();
          }
        });
      },
    );
  }

  void clearLocalDataCheckIN() {
    Services sv = Services();
    sv.setGlobalVariable(keyLocalCheckIN, '').then((value) {
      setState(() {
        datas = <MapDataLocalCheckIN>[];
      });
    }).catchError((onError) {
      appDebugLog(onError);
    });
  }

  getLocalCheckIN() async {
    // appDebugLog('getLocalCheckIN()');
    Services sv = Services();
    sv.getGlobalVariable('LocalCheckIN').then((value) {
      appDebugLog(value);

      if (value != '') {
        final d = json.decode(value) as List<dynamic>;
        final helper = MapDataLocalCheckIN(fullname: '', checkin: '');
        setState(() {
          datas = helper.toMyLIST(d, null);
        });
      } else {
        setState(() {
          datas = <MapDataLocalCheckIN>[];
        });
      }
    }).catchError((onError) {
      appDebugLog('err->getLocalCheckIN(): $onError');
      setState(() {
        datas = <MapDataLocalCheckIN>[];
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
                  appDebugLog('Selected ${data.fullname}');
                }),
                DataCell(
                    Text(
                      data.checkin,
                    ), onTap: () {
                  appDebugLog('Selected ${data.checkin}');
                }),
              ],
            ),
          )
          .toList(),
    );
  }


  // Future<PositionAndAddress> getGeoLocate() async{
  //   PositionAndAddress pos = await GeoLocateServices().getPositionAndAddress();
  //   appDebugLog(pos.position);
  //   appDebugLog(pos.address);
  //   appDebugLog(' ${pos.address.locality}, ${pos.address.adminArea},${pos.address.subLocality}, ${pos.address.subAdminArea},${pos.address.addressLine}, ${pos.address.featureName},${pos.address.thoroughfare}, ${pos.address.subThoroughfare}');
  //   return pos;
  // }


}
