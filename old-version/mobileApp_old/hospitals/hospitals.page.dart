import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
// import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:progress_dialog/progress_dialog.dart';
import 'hospitals.controller.dart';

class Hospitals extends StatefulWidget {
  @override
  _HospitalsState createState() => _HospitalsState();
}

class _HospitalsState extends State<Hospitals> {
  List<HospitalsModel> data = List();
  dynamic hosCode = [];
  ProgressDialog pr;

  @override
  void initState() {
    new Future.delayed(const Duration(milliseconds: 10), getData);
    //new HospitalService().test();
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    // pr = new ProgressDialog(context);
    // pr = ProgressDialog(context,
    //     type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);

    return Scaffold(
      appBar: AppBar(
        title: Text('รายการเก็บขน'),
        centerTitle: true,
        actions: [
          Container(
            padding: EdgeInsets.fromLTRB(0.0, 0.0, 10.0, 0.0),
            child: 
            Stack(
              children: [
                IconButton(
                  icon: Icon(
                    // FontAwesomeIcons.qrcode,
                    Icons.refresh,
                    size: 30.0,
                  ),
                  onPressed: () {
                    getData();
                    // scanQRCODE();
                  },
                ),
                Container(
                  // alignment: Alignment(0,0.75), child: Text('โรงพยาบาล',style: TextStyle(fontSize: 9.0),),
                  alignment: Alignment(0,0.75), child: Text('  โหลดใหม่',style: TextStyle(fontSize: 9.0),),
                )
              ],
            )
          ),
        ],
      ),
      body: ListView(
        children: data.map((d) {
          return Card(
            child: Padding(
              padding:
                  EdgeInsets.only(top: 0.0, left: 6.0, right: 6.0, bottom: 6.0),
              child: ExpansionTile(
                title: Text(d.hospitalname),
                subtitle: Text(
                  'วันที่: ' +
                      d.docdate +
                      '   #' +
                      d.orderno +
                      '    Ref.' +
                      d.refno,
                  style: textStyle1(),
                ),
                children: <Widget>[expandScanQrCode(d)],
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  TextStyle textStyle1() {
    return TextStyle(fontSize: 12);
  }

  TextStyle textStyle2() {
    return TextStyle(
        color: Colors.white, fontWeight: FontWeight.bold, fontSize: 18.0,);
  }

  TextStyle textStyle3() {
    return TextStyle(
        color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14.0);
  }

  Widget expandScanQrCode(HospitalsModel d) {
    if (data.length <= 0) {
      return null;
    }
    return Container(
      padding: EdgeInsets.fromLTRB(0.0, 5.0, 0.0, 15.0),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Container(
            height: 60,
            child: RaisedButton(
              onPressed: () {HospitalService().openMapsSheet(context,d.hospitalname,d.hospitalname,d.hosptlat,d.hostlong);},
              child: Row(
                children: [
                  Text('แผนที่', style: textStyle2(),),
                ],
              ),
              color: Colors.green.shade300,
              // padding: EdgeInsets.fromLTRB(0.0, 20.0, 0.0, 20.0),
            ),
          ),
          Container(
            height: 60,
            child: RaisedButton(
              onPressed: () {gotoChangePage(d);},
              child: Column(
                children: <Widget>[
                  SizedBox(height: 5,),
                  Text(' นำถังลง', style: textStyle2(),textAlign: TextAlign.center,),
                  Text(d.tankhos + '/' + d.qty.toString() + ' ถัง', style: textStyle3(),textAlign: TextAlign.center,),
                  SizedBox(height: 5,),
                ],
              ),
              color: Colors.orange.shade300,
              // padding: EdgeInsets.fromLTRB(18.0, 20.0, 18.0, 20.0),
            ),
          ),
          Container(
            height: 60,
            child: RaisedButton(
              onPressed: () {gotoEmpScanPage(d);},
              child: Column(
                children: <Widget>[
                  SizedBox(height: 5,),
                  Text('เก็บขน', style: textStyle2()),
                  Text(Services().fnnum(d.sumwg, 2) +' กก', style: textStyle3()),
                  // SizedBox(height: 5,),
                ],
              ),
              color: Colors.blue.shade300,
              //padding: EdgeInsets.fromLTRB(0, 10, 0, 0),

            ),
          ),
        ],
      ),
    );
  }

  void gotoChangePage(HospitalsModel parameters) {
    MaterialPageRoute materialPageRoute =
        MaterialPageRoute(builder: (BuildContext context) => Change(parameters: parameters));
    Navigator.of(context)
        .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
        .then((value) {
          getData();
    });
    //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
  }

  void gotoEmpScanPage(HospitalsModel parameters){
    if(int.parse(parameters.tankhos) < int.parse(parameters.qty)){
      Services().alertOK(context, 'ลงถังไม่ครบ!!!', 'โปรดลงถังให้ครบก่อนเก็บขน (' + parameters.tankhos + '/' + parameters.qty + ' ถัง)' );
      return null;
    }
    MaterialPageRoute materialPageRoute =
        MaterialPageRoute(builder: (BuildContext context) => EmpScan(parameters: parameters));
    Navigator.of(context)
        .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
        .then((value) {
          HospitalsModel res = value;
          String id = res.id;
          for(int i=0;i<data.length;i++){
            if(id==data[i].id){
              setState(() {
                data[i].sumwg = res.sumwg;
              });
              break;
            }
          }
        //getData();
    });
    //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
  }

  void getData() {
    // pr = new ProgressDialog(context);
    // pr = ProgressDialog(context,type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    // await pr.show();
    hosCode = [];
    setState(() {
      data = List();
    });
    HospitalService hosServ = new HospitalService();
    hosServ.getTransection(context).then((value) {
      // pr.hide();
      hosCode = hosServ.hosCode;
      // print(hosCode);
      // print(value.length);
      setState(() {
        data = value;
      });
    }).catchError((onError) {
      // pr.hide();
      print(onError);
    });
  }

  void scanQRCODE(){
    // print(hosCode);
    new HospitalService().scanQrCODE().then((qr) {
      // Services().alertOK(context, "QRCODE", qr);
      // qr = 'RY001';
      // qr = 'ส-0024';
      // qr = 'พ-0029';
      if(qr!=''){
        if(hosCode!=[]){
          for (var d in hosCode) {
            String hospitalcode = d['hospital_code'];
            if(qr==hospitalcode){
              String hosid = d['id'];
              int foundHos = 0;
              HospitalsModel hos;
              for (HospitalsModel dt in data) {
                String dtHosid = dt.hospitalid;
                if(dtHosid==hosid){
                  foundHos++;
                  hos = dt;
                }
              }
              print(foundHos);
              if(foundHos==1){
                  if(int.parse(hos.tankhos) < int.parse(hos.qty)){
                    gotoChangePage(hos);
                  }else{
                    gotoEmpScanPage(hos);
                  }
              }else{
                if(foundHos==0){
                  Services().alertOK(context, qr, "ไม่พบรายการสำหรับโรงพยาบาลนี้!!!");
                } else {
                  Services().alertOK(context, qr, "พบโรงพยาบาลนี้มากกว่า 1 รายการ โปรดเลือกทำรายการด้วยตัวเอง");
                }
              }
              break;
            }
          }
        }
      }
    });
  }

}
