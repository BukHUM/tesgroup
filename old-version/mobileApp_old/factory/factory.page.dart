import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/factory/factory.controller.dart';
import 'package:flutterapp/factory/factorydtl/factorydtl.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:progress_dialog/progress_dialog.dart';

class FactoryPage extends StatefulWidget {
  @override
  _FactoryPageState createState() => _FactoryPageState();
}

class _FactoryPageState extends State<FactoryPage> {
  List<HospitalsModel> data = List();

  
  @override
  void initState() {
    new Future.delayed(const Duration(milliseconds: 10), getData);
    //new HospitalService().test();
    super.initState();
  }
  
      
  @override
  Widget build(BuildContext context) {

    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
      appBar: AppBar(
        title: Text('รายการกำจัดมูลฝอย'),
        centerTitle: true,
        actions: [
          Container(
            padding: EdgeInsets.fromLTRB(0.0, 0.0, 10.0, 0.0),
            child: IconButton(
              icon: Icon(
                Icons.refresh,
                size: 40.0,
              ),
              onPressed: () {
                getData();
              },
            ),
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
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      'วันที่: ' +
                          d.docdate +
                          '   #' +
                          d.orderno +
                          '    Ref.' +
                          d.refno,
                      style: textStyle1(),
                    ),
                    SizedBox(height: 8,),
                    Text(d.factoryname,style: textStyle4(),),
                    // SizedBox(height: 35,),
                    Text('ตำแหน่ง: '+d.faclat+','+d.faclong,style: textStyle5(),),
                  ],
                ),
                children: <Widget>[expandScanQrCode(d)],
              ),
            ),
          );
        }).toList(),
      ),
    ),
    );
  }

  TextStyle textStyle1() {
    return TextStyle(fontSize: 12);
  }
  TextStyle textStyle2() {
    return TextStyle(
        color: Colors.white, fontWeight: FontWeight.bold, fontSize: 18.0);
  }
  TextStyle textStyle3() {
    return TextStyle(
        color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14.0);
  }
  TextStyle textStyle4() {
    return TextStyle(
        color: Colors.orange.shade300, 
        fontWeight: FontWeight.bold, 
        fontSize: 14.0);
  }
  TextStyle textStyle5() {
    return TextStyle(
        color: Colors.orange.shade300, 
        //fontWeight: FontWeight.bold, 
        fontSize: 13.0);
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
          RaisedButton(
            onPressed: () {FactoryServices().openMapsSheet(context,d.factoryname,d.factoryname,d.faclat,d.faclong);},
            child: Text('แผนที่', style: textStyle2()),
            color: Colors.green.shade300,
            padding: EdgeInsets.fromLTRB(0.0, 20.0, 0.0, 20.0),
          ),
          RaisedButton(
            onPressed: () {gotoChangePage(d);},
            child: Text(' นำถังลง ', style: textStyle2()),
            color: Colors.orange.shade300,
            padding: EdgeInsets.fromLTRB(0.0, 20.0, 0.0, 20.0),
          ),
          RaisedButton(
            // onPressed: () {gotoSignPage(d);},
            onPressed: () {gotoFacoryDTLPage(d);},
            // onPressed: () {gotoPrintImageDocA5Page(d);},
            child: Column(
              children: <Widget>[
                Text('น้ำหนัก', style: textStyle2()),
                Text(Services().fnnum(d.sumwg, 2) +' กก', style: textStyle3()),
              ],
            ),
            color: Colors.blue.shade300,
            padding: EdgeInsets.fromLTRB(35.0, 11.0, 35.0, 10.0),
          ),
        ],
      ),
    );
  }

  void gotoChangePage(HospitalsModel parameters) {
    //print('parameters.dt_group:  '+parameters.dt_group.toString());
    MaterialPageRoute materialPageRoute =
        MaterialPageRoute(builder: (BuildContext context) => Change(parameters: parameters));
    Navigator.of(context)
        .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
        .then((value) {
        //getData();
    });
    //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
  }


  void gotoSignPage(HospitalsModel parameters) async {
    var pr = new ProgressDialog(context);
    pr = ProgressDialog(context,
        type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    await pr.show();

    EmpSacnController emp = new EmpSacnController();
    String transectionid = parameters.id.toString();
    emp.getData(transectionid, context).then((res) {
      // print('------------------------------------------');
      // print(res.tes_sign);
      pr.hide();
      ResultTransectionEMP resultTransectionEMP = res;
      MaterialPageRoute materialPageRoute =
          MaterialPageRoute(builder: (BuildContext context) => SignaturePage(parameters: parameters,signatueType:'fac',resultTransectionEMP:resultTransectionEMP));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            print('----------------');
            print(value);
          getData();
      });
      // setValue(res);
    }).catchError((err) {
      pr.hide();
      print('error4!!! getData(): ' + err.toString());
    });
  }


  void gotoFacoryDTLPage(HospitalsModel parameters) async {
    var pr = new ProgressDialog(context);
    pr = ProgressDialog(context,
        type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    await pr.show();

    EmpSacnController emp = new EmpSacnController();
    String transectionid = parameters.id.toString();
    emp.getData(transectionid, context).then((res) {
      // print('------------------------------------------');
      // print(res.tes_sign);
      pr.hide();
      ResultTransectionEMP resultTransectionEMP = res;
      MaterialPageRoute materialPageRoute =
          MaterialPageRoute(builder: (BuildContext context) => FactoryDTLPage(parameters: parameters,resultTransectionEMP:resultTransectionEMP));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            // print('----------------');
            // print(value);
            new Future.delayed(const Duration(milliseconds: 100), getData);
            // getData();
      });
      // setValue(res);
    }).catchError((err) {
      pr.hide();
      print('error4!!! getData(): ' + err.toString());
    });
  }

















  Future<bool> _onWillPop() async {
    // widget.parameters.sum_wg = Services().fnnum(resultTransectionEMP.sum_wg, 2);
    // Navigator.pop();
    
    return true;
  }





  void getData() async {

    setState(() {
      data = List();
    });
    new FactoryServices().getTransection(context).then((value) {
      // print(json.encode(value));
      setState(() {
        data = value;
      });
    }).catchError((onError) {
      print(onError);
    });
  }


}

