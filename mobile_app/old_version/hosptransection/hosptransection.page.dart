import 'package:flutter/material.dart';
import 'package:flutter_speed_dial/flutter_speed_dial.dart';
import 'package:flutterapp/documents/imagesdoca5/imagesdoca5.page.dart';
// import 'package:flutterapp/documents/printdoc.page.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransectionenterdata.page.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:progress_dialog/progress_dialog.dart';



class HospTransction extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  HospTransction({Key key, @required this.parameters,this.resultTransectionEMP}) : super(key: key);


  @override
  _HospTransctionState createState() => _HospTransctionState();
}


class _HospTransctionState extends State<HospTransction> {
  ScrollController scrollController = new ScrollController();
  List<HospTransectionModel> datas = List();
  bool dialVisible = true;
  double heightBottom = 0.0;
  int _sign = 0;
  double totalTankWeight = 0;
  double totalWasteWeight = 0;
  ProgressDialog pr;
  ScanQrBin _scanQrBin = new ScanQrBin();
  dynamic _qrcodecanover;
  ResultTransectionEMP resultTransectionEMP;
  // dynamic _tankcar = [];
  dynamic _tankhos = [];
  
  
  // String qrcodeTEST = '01-0000001'; // #01425 , 01-0000001
  String qrcodeTEST = '01-0000003'; // #01425 , 01-0000001
  Position posGPS;

  @override
  void initState() {
    GeoLocateServices().getUserLocation()
    .then((gps) async {posGPS = gps;})
    .catchError((onError){Services().flushBarAlert(context, 'GPS error!!!', 'ไม่สามารถค้นหาตำแหน่งของคุณได้!!!', 15, true);});    

    new Future.delayed(const Duration(milliseconds: 10), setDataStartPage);
    super.initState();
  }
  setDataStartPage(){
    resultTransectionEMP = widget.resultTransectionEMP;

    _scanQrBin.initStateBluetooth(context);
    //reConnectBlutooth();
        
    setState(() {
      heightBottom = 256.0;// (MediaQuery.of(context).size.height/2)-300;
    });
    getData();
  }
  // reConnectBlutooth(){
  //   if(_scanQrBin.btSevices.isConnectedBluetooth==false){
  //     _scanQrBin.initStateBluetooth(context);
  //     new Future.delayed(const Duration(milliseconds: 1000), reConnectBlutooth);
  //   }   
  // }

  @override
  void dispose() {
    // Avoid memory leak (`setState` after dispose) and disconnect
    if (_scanQrBin.btSevices.isConnectedBluetooth){_scanQrBin.btSevices.connection.dispose();}
    super.dispose();
  }  


  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Container(height: 30, child: Text('บันทึกน้ำหนักมูลฝอย')),
          centerTitle: true,
          actions: [
            Container(
              padding: EdgeInsets.fromLTRB(0.0, 0.0, 10.0, 0.0),
              child: Row(
                children: <Widget>[
                  Container(
                    height: 60,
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
            ),
          ],
        ),
        body: ListView(shrinkWrap: true,
          controller: scrollController,
          //reverse: true,
          children: <Widget>[
            //SizedBox(height: heightBottom,),
            SizedBox(height: 20,),
            Column(
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                //Text('รายการบันทึกน้ำหนักมูลฝอย'),
                Text(widget.parameters.hospitalname,style: TextStyle(color: Colors.orange,fontSize: 16.0),),
                SizedBox(height: 3.0,),
                //Text('รายการบันทึกน้ำหนักมูลฝอย',style: TextStyle(color: Colors.black45,fontSize: 12.0),),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text('น้ำหนักขยะทั้งหมด   ',style: TextStyle(color: Colors.black45),),
                    // Text(Services().fnnum(totalTankWeight+totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 18.0),),
                    Text(Services().fnnum(totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 18.0),),
                    Text(' กก.',style: TextStyle(color: Colors.black45),),
                  ],
                ),
                SizedBox(height: 5,),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text('น้ำหนักถัง   ',style: TextStyle(color: Colors.black45,fontSize: 9,),),
                    Text(Services().fnnum(totalTankWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 9),),
                    Text(' กก.',style: TextStyle(color: Colors.black45,fontSize: 9),),
                    SizedBox(width: 5,),
                    Text('น้ำหนักขยะ+ถัง   ',style: TextStyle(color: Colors.black45,fontSize: 9,),),
                    Text(Services().fnnum(totalTankWeight+totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 9),),
                    Text(' กก.',style: TextStyle(color: Colors.black45,fontSize: 9),),
                    // SizedBox(width: 5,),
                    // Text('น้ำหนักขยะ   ',style: TextStyle(color: Colors.black45,fontSize: 9,),),
                    // Text(Services().fnnum(totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 9),),
                    // Text(' กก.',style: TextStyle(color: Colors.black45,fontSize: 9),),

                    // Text(Services().fnnum(totalTankWeight+totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 18.0),),
                  ],
                ),                
                SizedBox(height: 3,),
                dataTableWeight(),
                //showBody(),
              ],
            ),
            SizedBox(height: 150,),
          ],
        ),
        floatingActionButton: btnSelectButton(),
        bottomNavigationBar: BottomAppBar(color: Colors.green.shade100, child: showBtnBottomNavigationBar() ),         
      ),
    );
  }


  Widget dataTableWeight() {
    if (datas.length <= 0) {
      return SizedBox();
    }
    double fontSize = 13;
    double fontSizeData = 11;

    return DataTable(
      headingRowHeight: 40,
      dataRowHeight: 30,
      columnSpacing: 10.0,
      columns: [
        DataColumn(
            label: Text(
              'ถังขึ้นรถ  #',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'คิวอาร์โค้ด',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ขยะ',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง+ขยะ',
              // 'นน.ถัง+ขยะ    ถังขึ้นรถ',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        // DataColumn(label: Text(''), numeric: false, tooltip: ''),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                    Row(
                      children: <Widget>[
                        iconChangeTankToCAR(data),
                        SizedBox(width: 14,child: Text( data.seq,style:TextStyle(fontSize: fontSizeData),textAlign: TextAlign.right,),),
                      ],
                    ), onTap: () {
                  print('Selected ${data.seq}');
                }),
                DataCell(
                    Text(
                      data.qrcode,
                      style:
                          TextStyle(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.qrcode}');
                }),
                DataCell(
                    Text(
                      data.tankweight,
                      style:
                          TextStyle(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.tankweight}');
                }),
                DataCell(
                    Text(
                      data.wasteweight,
                      style:
                          TextStyle(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.wasteweight}');
                }),
                DataCell(
                    Row(
                    children: <Widget>[
                        Expanded(child: Container(width: 40, child: Text(data.tankwasteweight,style:TextStyle(fontSize: fontSizeData),textAlign: TextAlign.left,),),),
                        Container(
                          width: 42,
                          alignment: Alignment.center,
                          child: IconButton(
                            alignment: Alignment.center,
                            padding: EdgeInsets.all(0.0),
                            icon: Icon(Icons.delete_forever,color: Colors.red,size: 25,),
                            onPressed: () {deleteTransection(data);},
                          ),
                        ),
                        // iconChangeTankToCAR(data),
                        // Container(
                        //   width: 50,
                        //   alignment: Alignment.center,
                        //   child: IconButton(
                        //     alignment: Alignment.center,
                        //     padding: EdgeInsets.all(0.0),
                        //     icon: Icon(Icons.local_shipping,color: Colors.lightBlue,size: 25,),
                        //     onPressed: () {changeTankCAR(data);},
                        //   ),
                        // ),

                    ],
                    ),
                onTap: () {
                  print('Selected ${data.tankwasteweight}');
                }),
              ],
            ),
          )
          .toList(),
    );
  }
 
  Widget iconChangeTankToCAR(HospTransectionModel data){
      // if(data.moveto=="X"){
      if(widget.parameters.tankcar=="X"){
          if(data.moveto=='car'){
            return
            Container(
              width: 49,
              alignment: Alignment.center,
              child: IconButton(
                alignment: Alignment.center,
                padding: EdgeInsets.all(0.0),
                icon: Icon(Icons.local_shipping,color: Colors.blue,size: 25,),
                onPressed: () {changeTankCAR(data);},
              ),
            );    
          } else {
            return
            Container(
              width: 49,
              alignment: Alignment.center,
              child: IconButton(
                alignment: Alignment.center,
                padding: EdgeInsets.all(0.0),
                icon: Icon(Icons.report,color: Colors.orange,size: 25,),
                onPressed: () {print('****'); print(data.moveto); changeTankCAR(data);},
              ),
            );    
          }
      } else {
        if(widget.parameters.tankcar=="Y"){
          return
          Container(
            width: 49,
            alignment: Alignment.center,
            child: IconButton(
              alignment: Alignment.center,
              padding: EdgeInsets.all(0.0),
              icon: Icon(Icons.local_shipping,color: Colors.blue,size: 25,),
              onPressed: () {Services().alertOK(context, "ผิดพลาด!!!", "ระบบถูกต้้งค่า-ต้องขนย้ายถังขึ้นรถ!!!");print(data.moveto);},
            ),
          );         
        } else {
          if(widget.parameters.tankcar=="N"){
            return
            Container(
              width: 49,
              alignment: Alignment.center,
              child: IconButton(
                alignment: Alignment.center,
                padding: EdgeInsets.all(0.0),
                icon: Icon(Icons.report,color: Colors.orange,size: 25,),
                onPressed: () {Services().alertOK(context, "ผิดพลาด!!!", "ระบบถูกต้้งค่า-ไม่อนุญาตขนย้ายถัง!!!");print(data.moveto);},
              ),
            );             
          } else {
            return
            Container(
              width: 49,
              alignment: Alignment.center,
              child: IconButton(
                alignment: Alignment.center,
                padding: EdgeInsets.all(0.0),
                icon: Icon(Icons.report,color: Colors.orange,size: 25,),
                onPressed: () {Services().alertOK(context, "ผิดพลาด!!!", "ไม่พบการตั้งค่าโปรดติดต่อออฟฟิต!!!");print(data.moveto);},
              ),
            ); 
          }
        }
      }
  }

  

  changeTankCAR(HospTransectionModel dt){
    // print(dt.moveto);
    HospTransctionCtrl().saveTankChangeToCAR(context,widget, dt)
    .then((value){
      if(value!=null){
        setState(() {
          datas = value;
          Services().flushBarAlert(context, "เคลื่อนย้ายถัง", "เปลี่ยนการเคลื่อนย้ายถัง เรียบร้อยแล้ว", 5, true);
        });
      }
    });
    
  }



  Widget btnSignTES() {
    return RaisedButton(
      textColor: Colors.white,
      onPressed: () { 
        if(datas.length==0){
          Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่พบน้ำหนักมูลฝอยในรายการ!!!', 10, true);
          return null;
        }

        int tankCar = 0;
        for (var i = 0; i < datas.length; i++) {
          if(datas[i].moveto=='car'){tankCar++;}
        }
        if(tankCar < int.parse(widget.parameters.tankhos)){
          Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ถูกต้อง ('+tankCar.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
          return null;
        }

        // bool errqty = false;
        // if(datas.length > int.parse(widget.parameters.tankhos)){errqty=true;}
        // if(widget.parameters.tankcar=='X'){errqty=false;}

        // if(errqty==true){
        //   Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!',  'จำนวนถังขึ้นรถไม่ถูกต้อง ('+datas.length.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
        //   return null;
        // } else {
        //   int tankCar = 0;
        //   for (var i = 0; i < datas.length; i++) {
        //     if(datas[i].moveto=='car'){tankCar++;}
        //   }
        //   if(tankCar != int.parse(widget.parameters.tankhos) && errqty == true){
        //     Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ถูกต้อง ('+tankCar.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
        //     return null;
        //   }
        // }

        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => SignaturePage(parameters: widget.parameters,signatueType:'tes',resultTransectionEMP: resultTransectionEMP));
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              resultTransectionEMP = value.resultTransectionEMP;
              // print('resultTransectionEMP.tes_sign----------------------');
              // print(resultTransectionEMP.tes_sign);
              // print('resultTransectionEMP.hos_sign----------------------');
              // print(resultTransectionEMP.hos_sign);
              _sign=0;
              setState(() {
                if(resultTransectionEMP.tessign!='-'){_sign++;}
                if(resultTransectionEMP.hossign!='-'){_sign++;}
              });

              // getData();
            });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
      },
      padding: const EdgeInsets.all(0.0),
      child: Container(
        height: 50.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFF2962FF),
              Color(0xFF64B5F6),              
            ],
          ),
        ),
        //padding: const EdgeInsets.only(top: 18.0, bottom: 18.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            new Text('ลายเซ็นต์\nพนักงาน.TES.GROUP',textAlign: TextAlign.center, style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            //new Text('ส่งเปลี่ยนให้ รพ. (${qty}ถัง)',style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
          ],
        ),
      ),
    );
  }

  Widget btnSignHospital() {
    return RaisedButton(
      textColor: Colors.white,
      onPressed: () {
        if(datas.length==0){
          Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่พบน้ำหนักมูลฝอยในรายการ!!!', 10, true);
          return null;
        }


        int tankCar = 0;
        for (var i = 0; i < datas.length; i++) {
          if(datas[i].moveto=='car'){tankCar++;}
        }
        if(tankCar < int.parse(widget.parameters.tankhos)){
          Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ถูกต้อง ('+tankCar.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
          return null;
        }
        
        // bool errqty = false;
        // if(datas.length > int.parse(widget.parameters.tankhos)){errqty=true;}
        // if(widget.parameters.tankcar=='X'){errqty=false;}

        // if(errqty==true){
        //   Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!',  'จำนวนถังขึ้นรถไม่ถูกต้อง ('+datas.length.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
        //   return null;
        // } else {
        //   int tankCar = 0;
        //   for (var i = 0; i < datas.length; i++) {
        //     if(datas[i].moveto=='car'){tankCar++;}
        //   }
        //   if(tankCar != int.parse(widget.parameters.tankhos) && errqty == true){
        //     Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ถูกต้อง ('+tankCar.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
        //     return null;
        //   }
        // }


        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => SignaturePage(parameters: widget.parameters,signatueType:'hos',resultTransectionEMP: widget.resultTransectionEMP));
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              resultTransectionEMP = value.resultTransectionEMP;
              // print('resultTransectionEMP.tes_sign----------------------');
              // print(resultTransectionEMP.tes_sign);
              // print('resultTransectionEMP.hos_sign----------------------');
              // print(resultTransectionEMP.hos_sign);
              _sign=0;
              setState(() {
                if(resultTransectionEMP.tessign!='-'){_sign++;}
                if(resultTransectionEMP.hossign!='-'){_sign++;}
              });
              // getData();
            });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton        
      },
      //textColor: Colors.white,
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
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            new Text('ลายเซ็นต์\nจนท.โรงพยาบาล',textAlign: TextAlign.center,style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            //new Text('นำขึ้นรถ TES. (${qty}ถัง)',style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
          ],
        ),
      ),
    );
  }

  Widget showBtnBottomNavigationBar(){
    return Row(children: <Widget>[
      SizedBox(width: 2.0,),
      Expanded(child: 
        btnSignHospital(),
      ),
      SizedBox(width: 2.0,),
      Expanded(child: 
        btnSignTES(),
      ),
      SizedBox(width: 2.0,),
    ],
    );      
  }
  

  Widget btnSelectButton() {
    return 
    SpeedDial(
      // both default to 16
      marginRight: 18,
      marginBottom: 20,
      animatedIcon: AnimatedIcons.menu_close,
      animatedIconTheme: IconThemeData(size: 22.0),
      // this is ignored if animatedIcon is non null
      // child: Icon(Icons.add),
      //visible: dialVisible,
      // If true user is forced to close dial manually 
      // by tapping main button and overlay is not rendered.
      closeManually: false,
      curve: Curves.bounceIn,
      overlayColor: Colors.black,
      overlayOpacity: 0.5,
      onOpen: () => print('OPENING DIAL'),
      onClose: () => print('DIAL CLOSED'),
      tooltip: 'Speed Dial',
      heroTag: 'speed-dial-hero-tag',
      backgroundColor: Colors.greenAccent.shade400,
      foregroundColor: Colors.white,
      elevation: 8.0,
      shape: CircleBorder(),
      children: popBtn(),
    );
  }

  List<SpeedDialChild> popBtn(){
    // if(_sign<5){
    if(_sign<2){
      if(datas.length==0){
        return [
          popBtnScanQrcode(),
          // popBtnEnterData(),
          // popBtnNoWaste(),
        ].toList();
      } else {
        return [
          popBtnScanQrcode(),
          // popBtnEnterData(),
          //popBtnNoWaste(),
        ].toList();
      }
    } else {
      return [
        popBtnPrintImagesDocA5(),
        //popBtnPrintDoc('detail'),
        //popBtnPrintDoc('01/1'),
        // popBtnPrintDoc('01/2'),
        // popBtnPrintDoc('02'),
        // popBtnPrintDoc('03'),
        // popBtnPrintDoc('04'),
        // popBtnPrintDoc('05'),
      ].toList();
    }
  }


  SpeedDialChild popBtnPrintImagesDocA5(){
    return new
    SpeedDialChild(
      child: Image.asset('images/print_black.png'),  //Icon(Icons.accessibility),
      backgroundColor: Colors.white,
      // label: 'พิมพ์ ตช.01/1',
      // labelStyle: TextStyle(fontSize: 18.0,),
      labelWidget: Container(
        padding: EdgeInsets.fromLTRB(15, 5, 15, 8),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(10),
          color: Colors.white,
        ),
        child: Text('พิมพ์เอกสาร'),
      ),
      onTap: () {
        gotoPrintImageDocA5Page();
       },
    );    
  }
    gotoPrintImageDocA5Page(){
        MaterialPageRoute materialPageRoute =
        MaterialPageRoute(builder: (BuildContext context) => 
        ImagesDocA5Page(docno: widget.parameters.id,docname: "doc011,doc012"));
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              print(value);
              
            });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton     
  }

    
  SpeedDialChild popBtnScanQrcode(){
    return
    SpeedDialChild(
      child: Image.asset('images/qrcode24.png'),  //Icon(Icons.accessibility),
      backgroundColor: Colors.blueAccent.shade700,
      label: 'สแกนโค้ด',
      labelStyle: TextStyle(fontSize: 18.0),
      onTap: () {
        if(_sign>1){
          Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์แล้ว!!! รายการนี้จึงทำรายการ ไม่ได้อีก!!!', 15, true);
          return null;
        }
        // if(_scanQrBin.btSevices.isConnectedBluetooth==false){_scanQrBin.btSevices.initState(context);}
        _scanQrBin.btSevices.initState(context);
         new Future.delayed(const Duration(milliseconds: 500), (){
            if(_scanQrBin.btSevices.isConnectedBluetooth){
                _scanQrBin.scan(context,datas,widget.parameters).then((res){
                    // if(res!=''){subScanQrCode(res);}
                    if(res!=''){checkQRcodeOnSite(res);}
                });
            } else {
              // Services().alertOK(context, 'Blutooth!!!', 'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!');
              if(Services().runOnMobliePhone==false){
                //subScanQrCode(qrcodeTEST);
                qrcodeTEST='01-0000000';
                checkQRcodeOnSite(qrcodeTEST);
              } else {
                // _scanQrBin.btSevices.initState(context);
                Services().flushBarAlert(context, 'Blutooth!!!', 'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!', 15, true);
              }
            }
         });
        },
    );    
  }
  subScanQrCode(String qrCode){
    // print('subScanQrCode: <<<<<<<<<<<<<<<<' );
    _scanQrBin.subScanConfirm(context, qrCode, datas, widget.parameters,_qrcodecanover,posGPS)
    .then((res){
      //print(json.encode(res));
      if(res=='<[callagain]>'){
        subScanQrCode(qrCode);
      }else{
        setState(() { 
          datas = res;
          subTotalWeight();
        });                      
      }
    });    
  }

  checkQRcodeOnSite(String qrCode){
    // print(qrCode);
    // print('tank_hos---------------------------');
    // print(tank_hos);
    // print(tank_hos[0]["qr"]);
    // return;
    bool found = false;
    String onsite = '';
    if(qrCode=='01-0000000'){found=true;}


    if(found==false){
      for(int i=0;i<_tankhos.length;i++){
        String qr = _tankhos[i]["qr"];
        if(qrCode==qr){found=true; onsite=_tankhos[i]["onsite"]; break;}
      }
    }

    
    if(found==false){
      if(widget.parameters.tankcar=='Y'){
        qrCode = '';
        // print('ไม่มีคิวอาร์โค้ดในโรงพยาบาลนี้!!!');
        Services().alertOK(context, 'คิวอาร์โค้ดผิดพลาด!!!', 'ไม่มีคิวอาร์โค้ดในโรงพยาบาลนี้!!!');
      } else {
        found = true;
      }
    } 

    if(found==true){
      String paramzoneid = widget.parameters.zoneid;
      if(qrCode=='01-0000000'){paramzoneid=onsite;}
      // print(param_zoneid);
      // print(onsite);
      if(paramzoneid==onsite){
        if(posGPS==null){
          getGPS1(qrCode);
        } else {
          subScanQrCode(qrCode);
        }
      } else {
        Services().alertOK(context, 'คิวอาร์โค้ดผิดพลาด!!!', 'คิวอาร์โค้ดไม่ตรงสาย โปรดตรวจสอบถังเบอร์นี้!!!');
      }
    }
  }
  getGPS1(String qrCode) async{
    await GeoLocateServices().getUserLocation()
    .then((gps) async {
      posGPS = gps;
      subScanQrCode(qrCode);
    })
    .catchError((onError){
        Services().flushBarAlert(context, 'GPS error!!!', 'ไม่สามารถค้นหาตำแหน่งของคุณได้!!!', 15, true);
    });    
  }
  getGPS2() async{
    await GeoLocateServices().getUserLocation()
    .then((gps) async {
      posGPS = gps;
      gotoEnterDataPage();
    })
    .catchError((onError){
        Services().flushBarAlert(context, 'GPS error!!!', 'ไม่สามารถค้นหาตำแหน่งของคุณได้!!!', 15, true);
    });    
  }  

  subTotalWeight(){
    totalTankWeight = 0;
    totalWasteWeight = 0;
    for(int i=0;i<datas.length;i++){
      totalTankWeight += double.parse(datas[i].tankweight);
      totalWasteWeight += double.parse(datas[i].wasteweight);
    }    
  }


  SpeedDialChild popBtnEnterData(){
    return
    SpeedDialChild(
      //foregroundColor: Colors.black54,
      child: Icon(Icons.note_add,size: 34.0,),
      backgroundColor: Colors.redAccent.shade400,
      label: 'คีย์มือ',
      labelStyle: TextStyle(fontSize: 18.0),
      onTap: () {
        if(_sign>1){
          Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์แล้ว ไม่สามารถทำรายการนี้ได้อีก!!!', 10, true);
          return null;
        }
        print('คีย์มือ'); 
        if(posGPS==null){
          getGPS2();
        } else {
          gotoEnterDataPage();
        }
      },
    );
  }
  gotoEnterDataPage(){
        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => HospTransectionEnterData(
              parameters: widget.parameters,datas: datas,qrcodecanover:_qrcodecanover,posGPS:posGPS,btSevices: _scanQrBin.btSevices,));
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              print(value);
              totalTankWeight = 0;
              totalWasteWeight = 0;
              setState(() {
                datas = value;
                for(int i=0;i<datas.length;i++){
                  totalTankWeight += double.parse(datas[i].tankweight);
                  totalWasteWeight += double.parse(datas[i].wasteweight);
                }                
                //getData();
              });
            //getData();
        });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton     
  }
  SpeedDialChild popBtnNoWaste(){
    return
    SpeedDialChild(
      //foregroundColor: Colors.black54,
      child: Icon(Icons.priority_high,size: 30.0,color: Colors.black45,),
      backgroundColor: Colors.white,
      label: 'ไม่มีมูลฝอย',
      labelStyle: TextStyle(fontSize: 18.0),
      onTap: () {
        if(_sign>1){
          Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์แล้ว ไม่สามารถทำรายการนี้ได้อีก!!!', 10, true);
          return null;
        }
        print('ไม่มีมูลฝอย');
        saveNoData();
      },
    );
  }

  saveNoData() async {
    pr = new ProgressDialog(context);
    pr = ProgressDialog(context,
        type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    await pr.show();
    _scanQrBin.saveTransectionDTL(context, 'no-data-continue-save', '0.00','',false, widget.parameters,posGPS)
    .then((res){
      pr.hide();
      getData();
    }).catchError((onError){pr.hide();});
  }

  getData(){
    HospTransctionCtrl().getData(context, widget.parameters)
    .then((res){
      // print(res);
      if(res==null){
        Navigator.of(context).pop();
      }
      // _tankcar = res['tank_car'];
      _tankhos = res['tank_hos'];
      // print(tank_hos);
      totalTankWeight = 0;
      totalWasteWeight = 0;
      setState(() {
        datas = res['data'];
        _sign = res['sign'];
        _qrcodecanover=res['qrcode_can_over'];
        for(int i=0;i<datas.length;i++){
          totalTankWeight += double.parse(datas[i].tankweight);
          totalWasteWeight += double.parse(datas[i].wasteweight);
        }
      });
    })
    .catchError((onError){
      print('Error!!! getData():  '+onError.toString());
    });
  }

  deleteTransection(HospTransectionModel data){
    // print(data.qrcode);
    //_sign=0;
    if(_sign>1){
      Services().flushBarAlert(context, 'ผิดพลาด!!!', 'เนื่องจากลงลายเซ็นต์แล้ว จึงไม่สามารถลบรายการได้!!!', 10,true);
      return null;
    } else {
      Services().showDialogConfirm(context, 'ลบข้อมูล', 'ยืนยันลบข้อมูลนี้หรือไม่ !!!\nลบน้ำหนักถัง+ขยะ '+data.tankwasteweight.toString()+' กก.')
      .then((value){
        if(value==true){
          HospTransctionCtrl().deleteAndinsertTransectionDTL(context, data.transectionid, data.seq, data.qrcode)
          .then((res) {
            // print(res);
            setState(() {
              datas=res;
              subTotalWeight();
            });
          });
        }
      });
    }
  }

  BtnPOP propertiesBtnPOP(String docNo){
    double fontSize = 14.0;
    BtnPOP properties = new BtnPOP();
    if(docNo=='detail'){
      properties.label = new Text('พิมพ์ใบตรวจรับ นน.',style: TextStyle(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }    
    if(docNo=='01/1'){
      properties.label = new Text('พิมพ์ ตช.01/1',style: TextStyle(fontSize: fontSize),);
      properties.color = Colors.lightBlue.shade200;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='01/2'){
      properties.label = new Text('พิมพ์ ตช.01/2',style: TextStyle(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='02'){
      properties.label = new Text('พิมพ์ ตช.02',style: TextStyle(fontSize: fontSize),);
      properties.color = Colors.yellow.shade200;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='03'){
      properties.label = new Text('พิมพ์ ตช.03',style: TextStyle(fontSize: fontSize),);
      properties.color = Colors.pink.shade100;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='04'){
      properties.label = new Text('พิมพ์ ตช.04',style: TextStyle(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='05'){
      properties.label = new Text('พิมพ์ ตช.05',style: TextStyle(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }
    return properties;
  }

  Future<bool> _onWillPop() async {
    Navigator.pop(context, datas);
    return true;
  }

  test(){
    Services().alertOK(context, 'test', 'test123');
  }



}