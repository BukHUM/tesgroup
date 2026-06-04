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
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';



class HospTransction extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  const HospTransction({
    super.key,
    required this.parameters,
    required this.resultTransectionEMP,
  });

  @override
  State<HospTransction> createState() => _HospTransctionState();
}


class _HospTransctionState extends State<HospTransction> {
  ScrollController scrollController = ScrollController();
  List<HospTransectionModel> datas = <HospTransectionModel>[];
  bool _isLoading = true;
  bool _isSavingNoData = false;
  bool dialVisible = true;
  double heightBottom = 0.0;
  int _sign = 0;
  double totalTankWeight = 0;
  double totalWasteWeight = 0;
  final ScanQrBin _scanQrBin = ScanQrBin();
  dynamic _qrcodecanover;
  late ResultTransectionEMP resultTransectionEMP;
  // dynamic _tankcar = [];
  dynamic _tankhos = [];
  
  
  // String qrcodeTEST = '01-0000001'; // #01425 , 01-0000001
  String qrcodeTEST = '01-0000003'; // #01425 , 01-0000001
  Position? posGPS;

  @override
  void initState() {
    super.initState();
    resultTransectionEMP = widget.resultTransectionEMP;
    GeoLocateServices().getUserLocation()
    .then((gps) async {posGPS = gps;})
    .catchError((onError){
      if (!mounted) return;
      Services().flushBarAlert(context, 'GPS error!!!', 'ไม่สามารถค้นหาตำแหน่งของคุณได้!!!', 15, true);
    });    

    Future.delayed(const Duration(milliseconds: 10), setDataStartPage);
  }
  setDataStartPage(){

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
    if (_scanQrBin.btSevices.isConnectedBluetooth) {
      _scanQrBin.btSevices.connection?.dispose();
    }
    super.dispose();
  }  


  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(datas);
      },
      child: TesScreenScaffold(
        title: 'บันทึกน้ำหนักมูลฝอย',
        actions: [
          IconButton(
            tooltip: 'โหลดใหม่',
            icon: const Icon(Icons.refresh),
            onPressed: () => getData(),
          ),
        ],
        body: ListView(shrinkWrap: true,
          controller: scrollController,
          //reverse: true,
          children: <Widget>[
            if (_isLoading) _loadingBanner(),
            if (_isSavingNoData) _savingBanner(),
            const SizedBox(height: 20),
            Column(
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                //Text('รายการบันทึกน้ำหนักมูลฝอย'),
                Text(
                  widget.parameters.hospitalname,
                  textAlign: TextAlign.center,
                  style: AppTheme.prompt(fontSize: 16, color: AppTheme.primary600),
                ),
                const SizedBox(height: 3.0),
                //Text('รายการบันทึกน้ำหนักมูลฝอย',style: TextStyle(color: Colors.black45,fontSize: 12.0),),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text('น้ำหนักขยะทั้งหมด   ', style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600)),
                    Text(Services().fnnum(totalWasteWeight,2), style: AppTheme.prompt(fontSize: 18, fontWeight: FontWeight.w700, color: AppTheme.primary600)),
                    Text(' กก.', style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600)),
                  ],
                ),
                SizedBox(height: 5,),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text('น้ำหนักถัง   ', style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600)),
                    Text(Services().fnnum(totalTankWeight,2), style: AppTheme.prompt(fontSize: 9, fontWeight: FontWeight.w600, color: AppTheme.primary600)),
                    Text(' กก.', style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600)),
                    const SizedBox(width: 5),
                    Text('น้ำหนักขยะ+ถัง   ', style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600)),
                    Text(Services().fnnum(totalTankWeight+totalWasteWeight,2), style: AppTheme.prompt(fontSize: 9, fontWeight: FontWeight.w600, color: AppTheme.primary600)),
                    Text(' กก.', style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600)),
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
            const SizedBox(height: 80),
          ],
        ),
        floatingActionButton: btnSelectButton(),
        bottomNavigationBar: TesBottomBar(child: showBtnBottomNavigationBar()),
      ),
    );
  }


  Widget dataTableWeight() {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    double fontSize = 13;
    double fontSizeData = 11;

    return DataTable(
      headingRowHeight: 40,
      dataRowMinHeight: 30,
      dataRowMaxHeight: 30,
      columnSpacing: 10.0,
      columns: [
        DataColumn(
            label: Text(
              'ถังขึ้นรถ  #',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'คิวอาร์โค้ด',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ขยะ',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง+ขยะ',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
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
                        SizedBox(width: 14,child: Text( data.seq,style:AppTheme.prompt(fontSize: fontSizeData),textAlign: TextAlign.right,),),
                      ],
                    ), onTap: () {
                  appDebugLog('Selected ${data.seq}');
                }),
                DataCell(
                    Text(
                      data.qrcode,
                      style:
                          AppTheme.prompt(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.qrcode}');
                }),
                DataCell(
                    Text(
                      data.tankweight,
                      style:
                          AppTheme.prompt(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.tankweight}');
                }),
                DataCell(
                    Text(
                      data.wasteweight,
                      style:
                          AppTheme.prompt(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.wasteweight}');
                }),
                DataCell(
                    Row(
                    children: <Widget>[
                        Expanded(child: SizedBox(width: 40, child: Text(data.tankwasteweight,style:AppTheme.prompt(fontSize: fontSizeData),textAlign: TextAlign.left,),),),
                        Container(
                          width: 42,
                          alignment: Alignment.center,
                          child: IconButton(
                            alignment: Alignment.center,
                            padding: EdgeInsets.all(0.0),
                            icon: const Icon(Icons.delete_forever,color: AppTheme.error,size: 25,),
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
                  appDebugLog('Selected ${data.tankwasteweight}');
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
                icon: Icon(Icons.local_shipping,color: AppTheme.primary600,size: 25,),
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
                icon: const Icon(Icons.report,color: AppTheme.warning,size: 25,),
                onPressed: () {appDebugLog('****'); appDebugLog(data.moveto); changeTankCAR(data);},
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
              icon: Icon(Icons.local_shipping,color: AppTheme.primary600,size: 25,),
              onPressed: () {Services().alertOK(context, "ผิดพลาด!!!", "ระบบถูกต้้งค่า-ต้องขนย้ายถังขึ้นรถ!!!");appDebugLog(data.moveto);},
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
                icon: const Icon(Icons.report,color: AppTheme.warning,size: 25,),
                onPressed: () {Services().alertOK(context, "ผิดพลาด!!!", "ระบบถูกต้้งค่า-ไม่อนุญาตขนย้ายถัง!!!");appDebugLog(data.moveto);},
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
                icon: const Icon(Icons.report,color: AppTheme.warning,size: 25,),
                onPressed: () {Services().alertOK(context, "ผิดพลาด!!!", "ไม่พบการตั้งค่าโปรดติดต่อออฟฟิต!!!");appDebugLog(data.moveto);},
              ),
            ); 
          }
        }
      }
  }

  

  changeTankCAR(HospTransectionModel dt){
    // appDebugLog(dt.moveto);
    HospTransctionCtrl().saveTankChangeToCAR(context,widget, dt)
    .then((value){
      setState(() {
        if (value != null) {
          datas = value;
        }
        Services().flushBarAlert(context, "เคลื่อนย้ายถัง", "เปลี่ยนการเคลื่อนย้ายถัง เรียบร้อยแล้ว", 5, true);
      });
        });
    
  }



  Widget btnSignTES() {
    return TesGradientActionButton(
      label: 'ลายเซ็นต์',
      subtitle: 'พนักงาน TES.GROUP',
      height: 50,
      gradientColors: const [Color(0xFF2962FF), Color(0xFF64B5F6)],
      onPressed: () {
        if(datas.isEmpty){
          Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่พบน้ำหนักมูลฝอยในรายการ!!!', 10, true);
          return;
        }

        int tankCar = 0;
        for (var i = 0; i < datas.length; i++) {
          if(datas[i].moveto=='car'){tankCar++;}
        }
        if(tankCar < int.parse(widget.parameters.tankhos)){
          Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ถูกต้อง ($tankCar/${widget.parameters.tankhos} ถัง)!!!');
          return;
        }

        final materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => SignaturePage(parameters: widget.parameters,signatueType:'tes',resultTransectionEMP: resultTransectionEMP));
        Navigator.of(context)
            .push(materialPageRoute)
            .then((Object? value) {
              if (!mounted) return;
              if (value == null) return;
              final dyn = value as dynamic;
              resultTransectionEMP = dyn.resultTransectionEMP as ResultTransectionEMP;
              _sign=0;
              setState(() {
                if(resultTransectionEMP.tessign!='-'){_sign++;}
                if(resultTransectionEMP.hossign!='-'){_sign++;}
              });
            });
      },
    );
  }

  Widget btnSignHospital() {
    return TesGradientActionButton(
      label: 'ลายเซ็นต์',
      subtitle: 'จนท.โรงพยาบาล',
      height: 50,
      gradientColors: const [Color(0xFFF57F17), Color(0xFFFDD835)],
      onPressed: () {
        if(datas.isEmpty){
          Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่พบน้ำหนักมูลฝอยในรายการ!!!', 10, true);
          return;
        }


        int tankCar = 0;
        for (var i = 0; i < datas.length; i++) {
          if(datas[i].moveto=='car'){tankCar++;}
        }
        if(tankCar < int.parse(widget.parameters.tankhos)){
          Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ถูกต้อง ($tankCar/${widget.parameters.tankhos} ถัง)!!!');
          return;
        }

        final materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => SignaturePage(parameters: widget.parameters,signatueType:'hos',resultTransectionEMP: widget.resultTransectionEMP));
        Navigator.of(context)
            .push(materialPageRoute)
            .then((Object? value) {
              if (!mounted) return;
              if (value == null) return;
              final dyn = value as dynamic;
              resultTransectionEMP = dyn.resultTransectionEMP as ResultTransectionEMP;
              _sign=0;
              setState(() {
                if(resultTransectionEMP.tessign!='-'){_sign++;}
                if(resultTransectionEMP.hossign!='-'){_sign++;}
              });
            });
      },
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
    return Padding(
      padding: const EdgeInsets.only(right: 18, bottom: 20),
      child: SpeedDial(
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
      onOpen: () => appDebugLog('OPENING DIAL'),
      onClose: () => appDebugLog('DIAL CLOSED'),
      tooltip: 'Speed Dial',
      heroTag: 'speed-dial-hero-tag',
      backgroundColor: AppTheme.success,
      foregroundColor: Colors.white,
      elevation: 8.0,
      shape: CircleBorder(),
      children: popBtn(),
    ),
    );
  }

  List<SpeedDialChild> popBtn(){
    // if(_sign<5){
    if(_sign<2){
      if(datas.isEmpty){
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
    return SpeedDialChild(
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

  void gotoPrintImageDocA5Page() {
    final materialPageRoute = MaterialPageRoute(
      builder: (BuildContext context) => ImagesDocA5Page(
        docno: widget.parameters.id,
        docname: "doc011,doc012",
      ),
    );
    Navigator.of(context).push(materialPageRoute).then((value) {
      appDebugLog(value);
    });
  }

    
  SpeedDialChild popBtnScanQrcode(){
    return
    SpeedDialChild(
      child: Image.asset('images/qrcode24.png'),  //Icon(Icons.accessibility),
      backgroundColor: AppTheme.primary700,
      label: 'สแกนโค้ด',
      labelStyle: AppTheme.prompt(fontSize: 18),
      onTap: () {
        if(_sign>1){
          Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์แล้ว!!! รายการนี้จึงทำรายการ ไม่ได้อีก!!!', 15, true);
          return;
        }
        // if(_scanQrBin.btSevices.isConnectedBluetooth==false){_scanQrBin.btSevices.initState(context);}
        _scanQrBin.btSevices.initState(context);
         Future.delayed(const Duration(milliseconds: 500), (){
            if (!mounted) return;
            if(_scanQrBin.btSevices.isConnectedBluetooth){
                _scanQrBin.scan(context,datas,widget.parameters).then((res){
                    if (!mounted) return;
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
    // appDebugLog('subScanQrCode: <<<<<<<<<<<<<<<<' );
    _scanQrBin.subScanConfirm(context, qrCode, datas, widget.parameters,_qrcodecanover,posGPS!)
    .then((res){
      //appDebugLog(json.encode(res));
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
    // appDebugLog(qrCode);
    // appDebugLog('tank_hos---------------------------');
    // appDebugLog(tank_hos);
    // appDebugLog(tank_hos[0]["qr"]);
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
        // appDebugLog('ไม่มีคิวอาร์โค้ดในโรงพยาบาลนี้!!!');
        Services().alertOK(context, 'คิวอาร์โค้ดผิดพลาด!!!', 'ไม่มีคิวอาร์โค้ดในโรงพยาบาลนี้!!!');
      } else {
        found = true;
      }
    } 

    if(found==true){
      String paramzoneid = widget.parameters.zoneid;
      if(qrCode=='01-0000000'){paramzoneid=onsite;}
      // appDebugLog(param_zoneid);
      // appDebugLog(onsite);
      if(paramzoneid==onsite){
        subScanQrCode(qrCode);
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
        if (!mounted) return;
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
        if (!mounted) return;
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
      labelStyle: AppTheme.prompt(fontSize: 18),
      onTap: () {
        if(_sign>1){
          Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์แล้ว ไม่สามารถทำรายการนี้ได้อีก!!!', 10, true);
          return;
        }
        appDebugLog('คีย์มือ'); 
        gotoEnterDataPage();
            },
    );
  }
  gotoEnterDataPage(){
        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => HospTransectionEnterData(
              parameters: widget.parameters,datas: datas,qrcodecanover:_qrcodecanover,posGPS:posGPS!,btSevices: _scanQrBin.btSevices,));
        Navigator.of(context)
            .push(materialPageRoute)
            .then((Object? value) {
              if (!mounted) return;
              appDebugLog(value);
              if (value == null) return;
              totalTankWeight = 0;
              totalWasteWeight = 0;
              final list = value as List<HospTransectionModel>;
              setState(() {
                datas = list;
                for(int i=0;i<datas.length;i++){
                  totalTankWeight += double.parse(datas[i].tankweight);
                  totalWasteWeight += double.parse(datas[i].wasteweight);
                }
              });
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
      labelStyle: AppTheme.prompt(fontSize: 18),
      onTap: () {
        if(_sign>1){
          Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์แล้ว ไม่สามารถทำรายการนี้ได้อีก!!!', 10, true);
          return;
        }
        appDebugLog('ไม่มีมูลฝอย');
        saveNoData();
      },
    );
  }

  Widget _loadingBanner() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Row(
        children: [
          const SizedBox(
            width: 16,
            height: 16,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(
            'กำลังโหลดรายการ…',
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }

  Widget _savingBanner() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Row(
        children: [
          const SizedBox(
            width: 16,
            height: 16,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(
            'กำลังบันทึก…',
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }

  Future<void> saveNoData() async {
    if (_isSavingNoData || posGPS == null) return;
    setState(() => _isSavingNoData = true);
    try {
      await _scanQrBin.saveTransectionDTL(
        context,
        'no-data-continue-save',
        '0.00',
        '',
        false,
        widget.parameters,
        posGPS!,
      );
      if (!mounted) return;
      await getData();
    } catch (e) {
      appDebugLog('saveNoData: $e');
    } finally {
      if (mounted) {
        setState(() => _isSavingNoData = false);
      }
    }
  }

  Future<void> getData() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      final res = await HospTransctionCtrl().getData(context, widget.parameters);
      if (!mounted) return;
      if (res == null) {
        Navigator.of(context).pop();
        return;
      }
      _tankhos = res['tank_hos'];
      totalTankWeight = 0;
      totalWasteWeight = 0;
      final list = res['data'] as List<HospTransectionModel>;
      for (final item in list) {
        totalTankWeight += double.parse(item.tankweight);
        totalWasteWeight += double.parse(item.wasteweight);
      }
      setState(() {
        datas = list;
        _sign = res['sign'] as int;
        _qrcodecanover = res['qrcode_can_over'];
        _isLoading = false;
      });
    } catch (onError) {
      appDebugLog('Error!!! getData(): $onError');
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  deleteTransection(HospTransectionModel data){
    // appDebugLog(data.qrcode);
    //_sign=0;
    if(_sign>1){
      Services().flushBarAlert(context, 'ผิดพลาด!!!', 'เนื่องจากลงลายเซ็นต์แล้ว จึงไม่สามารถลบรายการได้!!!', 10,true);
      return null;
    } else {
      Services().showDialogConfirm(context, 'ลบข้อมูล', 'ยืนยันลบข้อมูลนี้หรือไม่ !!!\nลบน้ำหนักถัง+ขยะ ${data.tankwasteweight} กก.')
      .then((value){
        if(value==true){
          if (!mounted) return;
          HospTransctionCtrl().deleteAndinsertTransectionDTL(context, data.transectionid, data.seq, data.qrcode)
          .then((res) {
            if (!mounted) return;
            // appDebugLog(res);
            setState(() {
              if (res != null) {
                datas = res;
              }
              subTotalWeight();
            });
          });
        }
      });
    }
  }

  BtnPOP propertiesBtnPOP(String docNo){
    double fontSize = 14.0;
    BtnPOP properties = BtnPOP();
    if(docNo=='detail'){
      properties.label = Text('พิมพ์ใบตรวจรับ นน.',style: AppTheme.prompt(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }    
    if(docNo=='01/1'){
      properties.label = Text('พิมพ์ ตช.01/1',style: AppTheme.prompt(fontSize: fontSize),);
      properties.color = Colors.lightBlue.shade200;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='01/2'){
      properties.label = Text('พิมพ์ ตช.01/2',style: AppTheme.prompt(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='02'){
      properties.label = Text('พิมพ์ ตช.02',style: AppTheme.prompt(fontSize: fontSize),);
      properties.color = Colors.yellow.shade200;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='03'){
      properties.label = Text('พิมพ์ ตช.03',style: AppTheme.prompt(fontSize: fontSize),);
      properties.color = Colors.pink.shade100;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='04'){
      properties.label = Text('พิมพ์ ตช.04',style: AppTheme.prompt(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }
    if(docNo=='05'){
      properties.label = Text('พิมพ์ ตช.05',style: AppTheme.prompt(fontSize: fontSize),);
      properties.color = Colors.white;
      properties.icon  = 'images/print_black.png';
    }
    return properties;
  }

  test(){
    Services().alertOK(context, 'test', 'test123');
  }



}
