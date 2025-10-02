import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.controller.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:progress_dialog/progress_dialog.dart';


class Change extends StatefulWidget {
  final HospitalsModel parameters;

  Change({Key key, @required this.parameters}) : super(key: key);

  @override
  _ChangeState createState() => _ChangeState();
}

class _ChangeState extends State<Change> {
  ProgressDialog pr;
  List<TankChangeModel> dataGroup1 = List();
  List<TankChangeModel> dataGroup2 = List();

  String titleAppbar = 'ลงถัง(???)';
  String titleBody = '???';
  Position pos;
  String qty = '0';

  @override
  void initState() {
    new Future.delayed(const Duration(milliseconds: 10), getData);
    
    if(widget.parameters.dtgroup=='hos'){titleAppbar='โรงพยาบาล';titleBody=widget.parameters.hospitalname;}
    if(widget.parameters.dtgroup=='fac'){titleAppbar='โรงกำจัด';titleBody=widget.parameters.factoryname;}

    //new HospitalService().test();
    super.initState();
  }

  @override
  Widget build(BuildContext context) {


    return Scaffold(
      appBar: AppBar(
        title: Text('ลงถังไว้'+titleAppbar+''),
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
        children: <Widget>[
          SizedBox(height: 12.0,),
          Text(titleBody,textAlign: TextAlign.center,style: TextStyle(fontSize: 12.0,color: Colors.green.shade200),),
          SizedBox(height: 15.0,),
          Row(
            children: <Widget>[
              Expanded(
                child: Center(
                  child: Text('รายการถังใน'+titleAppbar,style: TextStyle(fontSize: 11.0,color: Colors.orange),),
                ),
              ),
              Expanded(
                child: Center(
                  child: Text('รายการถังในรถ TES.',style: TextStyle(fontSize: 11.0,color: Colors.blue),),
                ),
              ),
            ],
          ),
          Stack(children: <Widget>[
            // Container(padding: EdgeInsets.all(10.0), alignment: Alignment.topLeft, child: dataTableGroup(dataGroup1,Colors.orange,Colors.orange.shade300),),
            Container(padding: EdgeInsets.all(10.0), alignment: Alignment.topRight,child: dataTableGroup(dataGroup2,Colors.blue,Colors.blue.shade300),),
          ],),
        ],
      ),
      bottomNavigationBar: BottomAppBar(color: Colors.green.shade100, child: Row(children: <Widget>[
        // SizedBox(width: 2.0,),
        Expanded(child: 
          btnScanQrToHospital(),
        ),
        // SizedBox(width: 2.0,),
        // Expanded(child: 
        //   btnScanQrToCarTES(),
        // ),
        // SizedBox(width: 2.0,),
      ],),),      
    );
  }


  Widget dataTableGroup(List<TankChangeModel> dataGroup1,Color headColor,Color dataColor) {
    int i = 1;
    List<TankChangeModel> dataGroup = new List();
    for (var item in dataGroup1) {
      item.no = i.toString();
      if(item.id!="0"){dataGroup.add(item);i++;}
    }
    
      // if(dataGroup.length<=0){
      //   TankChangeModel empty = new TankChangeModel();
      //   empty.qr = '';
      //   empty.tankid = '';
      //   empty.tankweight = '';
      //   dataGroup.add(empty);
      //   dataGroup.add(empty);
      //   dataGroup.add(empty);
      // }

    return Container(
      padding: EdgeInsets.fromLTRB(0, 5, 0, 0),
      width: (MediaQuery.of(context).size.width-40) / 2, //185.5
      child: DataTable(
        //columnSpacing: 0.0,
        horizontalMargin: 0.0,
        headingRowHeight: 25.0,
        dataRowHeight: 28,
        columnSpacing: 0,
        columns: [
          // DataColumn(label: Container(height: 60.0, child: Text('#',style: TextStyle(color: headColor),)), numeric: false, tooltip: ''),
          DataColumn(label: Container(height: 60.0, child: Text('คิวอาร์โค้ด',style: TextStyle(color: headColor),)), numeric: false, tooltip: ''),
          DataColumn(label: Container(height: 60.0, child: Text('นน.ถัง(กก.)',style: TextStyle(color: headColor),)), numeric: true, tooltip: ''),
        ],
        rows: dataGroup
            .map(
              (data) => DataRow(
                cells: [
                  DataCell(
                      Container(
                        // color: Colors.red,
                        alignment: Alignment.centerLeft,
                        // width: 125.0,
                        child: Text(
                          (data.id=="0"?'(?)   ':data.no + '.  ') + data.qr,style: TextStyle(color: dataColor,fontSize: 11.0),
                        ),
                      ), onTap: () {
                    print('Selected ${data.qr}');
                  }),
                  DataCell(
                      Container(
                        // color: Colors.red,
                        alignment: Alignment.centerRight,
                        // width: 60.0,
                        child: Text(
                          data.tankweight,style: TextStyle(color: dataColor,fontSize: 11.0),
                        ),
                      ), onTap: () {
                    print('Selected ${data.tankweight}');
                  }),
                ],
              ),
            )
            .toList(),
      ),
    );
  }

  Widget btnScanQrToHospital() {
    // final String qty = dataGroup1.length.toString();
    return RaisedButton(
      textColor: Colors.white,
      onPressed: () {
        
        new TankChangeService().scanQr(context,'hos_fac',widget.parameters,dataGroup2,pos)
        .then((res) {
          // print('res-------------------');
          // print(res);
          if(res!=null){
            List<TankChangeModel> tmpDataGroup = List();
            String qr = res.qr;
            for(TankChangeModel tmp in dataGroup2){
              if(tmp.qr!=qr){
                tmpDataGroup.add(tmp);
              }
            }
            setState(() {
              qty = res.qtyscan;
              dataGroup1.add(res);
              dataGroup2 = tmpDataGroup;
            });
          }
        });
      },
      padding: const EdgeInsets.all(0.0),
      child: Container(
        height: 50.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFFF57F17),
              Color(0xFFFDD835),
            ],
          ),
        ),
        //padding: const EdgeInsets.only(top: 18.0, bottom: 18.0),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            // new SizedBox(height: 5.0,),
            new Image.asset('images/qrcode24.png'),
            new SizedBox(width: 6.0,),
            // new Text('สแกนคิวอาร์โค้ด',style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            // new Text('ลงถังไว้ '+titleAppbar+' (${qty}ถัง)',style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            // new Text('ลงถังไว้ '+titleAppbar+' ($qty ถัง)',style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            txtBtnScan(),
          ],
        ),
      ),
    );
  }
  
Widget txtBtnScan(){
  if(widget.parameters.dtgroup=='hos'){
    return new Text('ลงถังไว้ '+titleAppbar+' ($qty ถัง)',style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold));
  } else {
    return new Text('ลงถังไว้ '+titleAppbar,style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold));
  }
}

  void getData() async {
    // pr = new ProgressDialog(context);
    // pr = ProgressDialog(context,
    //     type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    var pr = Services().loadingService(context);
    await pr.show();
    setState(() {
      dataGroup1 = List();
      dataGroup2 = List();
    });
    
    GeoLocateServices gps = new GeoLocateServices();
    gps.getUserLocation().then((p){
        pos = p;
        final tnid = widget.parameters.id;
        final dtgroup = widget.parameters.dtgroup;
        final groupID = widget.parameters.groupid();
        new TankChangeService().getTankChange(dtgroup, groupID, context,tnid).then((value) {
          if(value==null){
            Services().alertOK(context, 'ทะเบียนรถผิดพลาด', 'โปรดสแกนทะเบียนรถ!!!')
            .then((value) {
              Navigator.of(context).pop();
            });
            return;
          }
          pr.hide();
          // print('group1: ' + value.group1.length.toString());
          // print('group2: ' + value.group2.length.toString());
          setState(() {
            qty = value.qtyscan;
            dataGroup1 = value.group1;
            dataGroup2 = value.group2;
          });
        }).catchError((onError) {
          pr.hide();
          print(onError);
        });
    }).catchError((onError){
      pr.hide();
      Services().alertOK(context, 'GPS Error!!!', 'GPS ผิดพลาด!!!').then((value){
        Navigator.of(context).pop();
      });
    });

  }
}
