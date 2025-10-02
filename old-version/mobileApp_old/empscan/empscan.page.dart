import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.page.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:progress_dialog/progress_dialog.dart';

class EmpScan extends StatefulWidget {
  final HospitalsModel parameters;
  EmpScan({Key key, @required this.parameters}) : super(key: key);

  @override
  _EmpScanState createState() => _EmpScanState();
}

class _EmpScanState extends State<EmpScan> {
  List<EmpScanModel> datas = List();
  ResultTransectionEMP resultTransectionEMP = new ResultTransectionEMP();


  ProgressDialog pr;

  @override
  void initState() {
    resultTransectionEMP.datas = List();
    resultTransectionEMP.countCAR = '0';
    resultTransectionEMP.countDRIVER = '0';
    resultTransectionEMP.countWORKER = '0';
    resultTransectionEMP.countsign = 0;
    resultTransectionEMP.counttank = 0;
    resultTransectionEMP.sumwg = 0;

    new Future.delayed(const Duration(milliseconds: 100), getData);
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    //print(widget.parameters.toJson());
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Text('ทำรายการเก็บขน'),
          centerTitle: true,
          actions: [
            Container(
              padding: EdgeInsets.fromLTRB(0.0, 0.0, 10.0, 0.0),
              child: IconButton(
                icon: Icon(
                  Icons.refresh,
                  size: 40.0,
                ),
                onPressed: () {getData();},
              ),
            ),
          ],
        ),
        body: ListView(
          children: <Widget>[
            Container(
              height: MediaQuery.of(context).size.height - 200.0,
              child: Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: <Widget>[
                    Text('สแกนบัตรพนักงาน',style: TextStyle(fontSize: 24.0,color: Colors.black54),),
                    SizedBox(height: 8,),
                    Text('สำหรับเข้าเก็บขน-มูลฝอย',style: TextStyle(color: Colors.black38),),
                    SizedBox(height: 18,),
                    Text(widget.parameters.hospitalname,style: TextStyle(color: Colors.orange),),
                    SizedBox(height: 30,),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: <Widget>[
                        btnScanQrCAR(),
                        SizedBox(
                          width: 5.0,
                        ),
                        btnScanQrDRIVER(),
                        SizedBox(
                          width: 5.0,
                        ),
                        btnScanQrWORKER(),
                        SizedBox(
                          width: 5.0,
                        ),
                      ],
                    ),
                    SizedBox(
                      height: 25.0,
                    ),
                    dataTableCheckIN(),
                  ],
                ),
              ),
            )
          ],
        ),
        bottomNavigationBar: BottomAppBar(
          color: Colors.green.shade100,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              btnGotoTransection(),
            ],
          ),
        ),
      ),
    );
  }


  Widget btnScanQrCAR() {
    return Container(
      width: (MediaQuery.of(context).size.width / 3) - 15,
      child: RaisedButton(
        padding: EdgeInsets.fromLTRB(0, 8, 0, 8),
        onPressed: () {
          gotoScan('car_no');
        },
        child: Text('ทะเบียน\nรถยนต์ (${resultTransectionEMP.countCAR})', textAlign: TextAlign.center),
      ),
    );
  }

  Widget btnScanQrDRIVER() {
    return Container(
      width: (MediaQuery.of(context).size.width / 3) - 15,
      child: RaisedButton(
        padding: EdgeInsets.fromLTRB(0, 8, 0, 8),
        onPressed: () {
          gotoScan('driver');
        },
        child: Text(
          'พนักงาน\nขับรถ (${resultTransectionEMP.countDRIVER})',
          textAlign: TextAlign.center,
        ),
      ),
    );
  }

  Widget btnScanQrWORKER() {
    return Container(
      width: (MediaQuery.of(context).size.width / 3) - 15,
      child: RaisedButton(
        padding: EdgeInsets.fromLTRB(0, 8, 0, 8),
        onPressed: () {
          gotoScan('worker');
        },
        child:
            Text('พนักงาน\nเก็บขน (${resultTransectionEMP.countWORKER})', textAlign: TextAlign.center),
      ),
    );
  }

  Widget btnGotoTransection() {
    return Container(
      width: MediaQuery.of(context).size.width,
      child: RaisedButton.icon(
        color: Colors.green.shade400,
        padding: EdgeInsets.fromLTRB(0, 14, 0, 14),
        onPressed: () {gotoHospTransectionPage();},
        icon: Icon(
          Icons.playlist_add,
          size: 40.0,
          color: Colors.white,
        ),
        label: Text(
          '  เก็บขน  '+Services().fnnum(resultTransectionEMP.counttank,0)+' ถัง  /  นน. '+Services().fnnum(resultTransectionEMP.sumwg,2)+' กก.',
          style: TextStyle(
            fontSize: 18.0,
            color: Colors.white,
          ),
        ),
      ),
    );
  }

  Widget dataTableCheckIN() {
    if (datas.length <= 0) {
      return SizedBox();
    }
    return DataTable(
      columnSpacing: 15.0,
      columns: [
        DataColumn(
            label: Text(
              'รายการ',
              style: TextStyle(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'ชื่อพนักงาน',
              style: TextStyle(fontSize: 16.0),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text('วันเวลา-สแกน', style: TextStyle(fontSize: 16.0)),
            numeric: false,
            tooltip: ''),
        DataColumn(label: Text(''), numeric: false, tooltip: ''),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                    Text(
                      data.prename,
                      style:
                          TextStyle(color: EmpSacnController().setColor(data)),
                    ), onTap: () {
                  print('Selected ${data.prename}');
                }),
                DataCell(
                    Text(
                      data.localname,
                      style:
                          TextStyle(color: EmpSacnController().setColor(data)),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.localname}');
                }),
                DataCell(
                    Text(
                      data.scandate,
                      style:
                          TextStyle(color: EmpSacnController().setColor(data)),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.scandate}');
                }),
                DataCell(
                    //Text('',)
                    Container(
                      width: 0.0,
                      child: IconButton(
                        padding: EdgeInsets.all(0.0),
                        icon: Icon(Icons.delete_forever,color: Colors.red,size: 30,),
                        onPressed: () {showDialogDelete(data);},
                      ),
                    )
                    , onTap: () {
                  print('delete');
                  showDialogDelete(data);
                }),
              ],
            ),
          )
          .toList(),
    );
  }

  void gotoScan(String dtgroup) {
    if(resultTransectionEMP.countsign>2){
      Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์ครบ 3 แล้ว!!! จึงสแกนไม่ได้อีกต่อไป!!!', 10, true);
      return null;
    }     
    var param2 = {"dt_group": dtgroup, "transection_id": widget.parameters.id};
    EmpSacnController emp = new EmpSacnController();
    emp.gotoScanPage(widget.parameters, param2, context).then((res) {
      print("gotoScan() : " + res.toString());
      if (res != null) {
        setValue(emp.fillData(res));
      }
    }).catchError((err) {
      print('error!!! gotoScan() : ' + err.toString());
    });
  }

  Future getData() async {
    pr = new ProgressDialog(context);
    pr = ProgressDialog(context,
        type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    await pr.show();

    EmpSacnController emp = new EmpSacnController();
    String transectionid = widget.parameters.id.toString();
    emp.getData(transectionid, context).then((res) {
      pr.hide();
      setValue(res);
    }).catchError((err) {
      pr.hide();
      print('error4!!! getData(): ' + err.toString());
    });
  }

  void setValue(ResultTransectionEMP res) {
    setState(() {
      resultTransectionEMP = res;
    });
  }

  void showDialogDelete(EmpScanModel data){
    if(resultTransectionEMP.countsign>2){
      Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์ครบ 3 แล้ว!!! จึงสแกนไม่ได้อีกต่อไป!!!', 10, true);
      return null;
    }     
    Services().showDialogConfirm(context, 'ลบรายการ!!!', 'ยืนยันลบรายการหรือไม่?')
    .then((value){
      if(value==true){
        deleteData(data);
      }
    });
  }

  Future deleteData(EmpScanModel data) async {
    pr = new ProgressDialog(context);
    pr = ProgressDialog(context,type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    await pr.show();    
    EmpSacnController emp = new EmpSacnController();
    String rowid = data.rowid;
    emp.deleteData(rowid, context).then((res) {
      pr.hide();
      if(res!=null){setValue(res);}
    }).catchError((err) {
      pr.hide();
      print('error!!! deleteData():  ' + err.toString());
    });      
  }

  void gotoHospTransectionPage(){
    // Services().getGlobalVariable(Services().keyCarID).then((value){
    //   print('value---------------------------');
    //   print(value);
    // });
    if(resultTransectionEMP.countCAR=='0' || resultTransectionEMP.countDRIVER=='0' || resultTransectionEMP.countWORKER=='0'){
      Services().alertOK(context, 'สแกนบัตร!!!', 'โปรดสแกนให้ครบ!!!');
    } else {

      // EmpScanModel aaa = resultTransectionEMP.datas[0];
      // print(aaa.dt_group);
      // print(aaa.pre_name);
      // print(aaa.local_name);
      // print('***********************************************');
      // print(widget.parameters.tankcar);

      MaterialPageRoute materialPageRoute =
          MaterialPageRoute(builder: (BuildContext context) => HospTransction(parameters: widget.parameters, resultTransectionEMP:resultTransectionEMP));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            calcOnComback(value);
            //getData();
          });
      //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton    
    }
  }

  calcOnComback(List<HospTransectionModel> res){
    //List<HospTransectionModel> res = value;
    resultTransectionEMP.counttank = 0;
    resultTransectionEMP.sumwg = 0;
    int counttank = 0;
    double sumwg = 0;
    for(int i=0;i<res.length; i++){
      counttank++;
      sumwg += double.parse(res[i].wasteweight);
    }
    setState(() {
      resultTransectionEMP.counttank = counttank;
      resultTransectionEMP.sumwg = sumwg;
    });    
  }


  Future<bool> _onWillPop() async {
    // widget.parameters.sum_wg = Services().fnnum(resultTransectionEMP.sum_wg, 2);
    widget.parameters.sumwg = resultTransectionEMP.sumwg.toString();
    Navigator.pop(context, widget.parameters);
    
    return true;
  }


}
