import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_speed_dial/flutter_speed_dial.dart';
import 'package:flutterapp/documents/imagesdoca5/imagesdoca5.page.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:signature/signature.dart';
import 'package:flutterapp/utils/app_debug_log.dart';


class SignaturePage extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  final String signatueType;
  const SignaturePage({
    super.key,
    required this.parameters,
    required this.signatueType,
    required this.resultTransectionEMP,
  });
    
  @override
  State<SignaturePage> createState() => _SignaturePageState();
}

class _SignaturePageState extends State<SignaturePage> {
  TextEditingController fieldSignName = TextEditingController();
  int _sign = 0;

  final SignatureController _controller = SignatureController(
      penStrokeWidth: 5,
      penColor: AppTheme.primary700,
      exportBackgroundColor: Colors.transparent,
  );
  // var _signatureCanvas = Signature(
  //   controller: _controller,
  //   width: 300,
  //   height: 300,
  //   backgroundColor: Colors.lightBlueAccent,
  // );

  Uint8List dataImageTES = Uint8List(0);
  Uint8List dataImageHOS = Uint8List(0);
  Uint8List dataImageFAC = Uint8List(0);

// double totalTankWeight = 0;
double totalWasteWeight = 0;


  @override
  void initState() {
    super.initState();
    _controller.addListener(() {
      // Reserved for live preview of strokes if needed.
    });
    Future.delayed(const Duration(milliseconds: 10), getSignature);
    // getSignature();
  }


  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop('OK');
      },
      child: TesScreenScaffold(
        title: 'ลงลายเซ็นต์ ${signatueTypeName()}',
        body: ListView(
          children: <Widget>[
            Padding(
              padding: const EdgeInsets.all(8.0),
              child: Text(
                widget.parameters.hospitalname,
                textAlign: TextAlign.center,
                style: AppTheme.prompt(fontSize: 14, color: AppTheme.primary600),
              ),
            ),
            //SIGNATURE CANVAS
            Signature(
              controller: _controller,
              height: MediaQuery.of(context).size.height / 2.5,
              backgroundColor: AppTheme.gray200,
            ),
            //OK AND CLEAR BUTTONS
            Container(
              color: AppTheme.gray200,
              padding: EdgeInsets.fromLTRB(15, 0, 15, 15),
              //width: 250.0,
              child: TextField(
                controller: fieldSignName,
                decoration: InputDecoration(
                    isDense: true,
                    labelText: 'กรอกชื่อตัวบรรจง..ที่นี่...',
                    labelStyle: AppTheme.prompt(
                      fontSize: 14,
                      color: AppTheme.gray600,
                    )),
              ),
            ),
            SizedBox(height: 15,),
            Container(
              decoration: const BoxDecoration(color: AppTheme.gray800),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                mainAxisSize: MainAxisSize.max,
                children: <Widget>[
                  //SHOW EXPORTED IMAGE IN NEW ROUTE
                  IconButton(
                    icon: const Icon(Icons.check),
                    iconSize: 40.0,
                    color: AppTheme.primary600,
                    onPressed: () {
                      if (_controller.isNotEmpty) {
                          _controller.toPngBytes().then((value){
                            if (value != null) {
                              confirmSaveSignature(value);
                            }
                          });
                      }
                    },
                  ),
                  //CLEAR CANVAS
                  IconButton(
                    icon: const Icon(Icons.clear),
                    iconSize: 40.0,
                    color: AppTheme.primary600,
                    onPressed: () {
                      setState(() => _controller.clear());
                    },
                  ),
                ],
              ),
            ),
            listSignature(),
            SizedBox(height: 35.0,),
          ],
        ),
        floatingActionButton: btnSelectButton(),
      ),
    );
  }



  Widget listSignature(){
    Widget listContent = const SizedBox.shrink();
    if(widget.signatueType=='tes'){listContent = listSignatureByTES();}
    if(widget.signatueType=='hos'){listContent = listSignatureByHOS();}
    if(widget.signatueType=='fac'){listContent = listSignatureByFAC();}
    return listContent;
  }
  Widget listSignatureByTES(){
    return Column(
      children: <Widget>[
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ พนักงานขับรถ.TES',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('tes'),
          ),
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ เจ้าหน้าที่โรงพยาบาล',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('hos'),
          ),
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ เจ้าหน้าที่โรงกำจัดมูลฝอย',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('fac'),
          ),
      ],
    );
  }
  Widget listSignatureByHOS(){
    return Column(
      children: <Widget>[
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ เจ้าหน้าที่โรงพยาบาล',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('hos'),
          ),
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ พนักงานขับรถ.TES',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('tes'),
          ),
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ เจ้าหน้าที่โรงกำจัดมูลฝอย',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('fac'),
          ),
      ],
    );
  }
  Widget listSignatureByFAC(){
    return Column(
      children: <Widget>[
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ เจ้าหน้าที่โรงกำจัดมูลฝอย',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('fac'),
          ),
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ พนักงานขับรถ.TES',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('tes'),
          ),
          Container(
            padding: EdgeInsets.fromLTRB(0, 5, 0, 5),
            child: Text('ลายเซ็นต์ เจ้าหน้าที่โรงพยาบาล',textAlign: TextAlign.center,),
          ),
          Card(
            child: signImage('hos'),
          ),
      ],
    );
  }  


  Widget signImage(signType){
    Widget widget;
    Uint8List dataImage = Uint8List(0);
    Color color = Colors.grey.shade100;
    if(signType=='tes'){dataImage=dataImageTES;color=AppTheme.primaryContainer;}
    if(signType=='hos'){dataImage=dataImageHOS;color=const Color(0xFFFFF7ED);}
    if(signType=='fac'){dataImage=dataImageFAC;color=AppTheme.gray200;}

    widget = Container(
              color:  color, 
              height: MediaQuery.of(context).size.height / 7 ,padding: EdgeInsets.all(15), 
              width:  MediaQuery.of(context).size.width,
              child:  Image.memory(dataImage)
            ,);
      return widget;
  }

  String signatueTypeName(){
    if(widget.signatueType=='tes'){ return 'พนักงานขับรถ.TES'; }
    if(widget.signatueType=='hos'){ return 'เจ้าหน้าที่โรงพยาบาล'; }
    if(widget.signatueType=='fac'){ return 'เจ้าหน้าที่โรงกำจัด'; }
    return '';
  }


  confirmSaveSignature(Uint8List dataImage){
    if(fieldSignName.text.trim()==""){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'โปรดกรอกชื่อตัวบรรจงก่อน!!!', 10,true);return false;}
    if(widget.signatueType=='tes'){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่สามารถแก้ไขลายเซ็นต์พนักงานขับรถได้แล้ว!!!', 10,true);return false;}
    if(widget.signatueType=='hos'){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่สามารถแก้ไขลายเซ็นต์เจ้าหน้าที่โรงพยาบาลได้แล้ว!!!', 10,true);return false;}
    if(widget.signatueType=='fac'){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่สามารถแก้ไขลายเซ็นต์เจ้าหน้าที่โรงกำจัดมูลฝอยได้แล้ว!!!', 10,true);return false;}

    ScanQrBin().showDialogConfirmEnterDATA(context, 'ยืนยันบันทึก', 'ยืนยันบันทึกข้อมูล กดปุ่ม ตกลง')
    .then((value){
      //appDebugLog(value);
      if(value==true){
        saveSignature(dataImage)
        .then((res) async{
          if (!mounted) return;
          // appDebugLog('---------------------');
          // appDebugLog(res);
          if(res==true){
            if (!mounted) return;
            appDebugLog(widget.signatueType);
            if(widget.signatueType=='fac'){
              // new Future.delayed(const Duration(milliseconds: 250), (){
              //   Services().loadingService(context).hide().then((value) {
              //     gotoPrintImageDocA5Page();
              //   });
              // });
              Navigator.of(context).pop(widget);
            } else{
              Navigator.of(context).pop(widget);
              // Navigator.of(context).pop(widget);              
            }
          }
        })
        .catchError((onError){appDebugLog('Error!!! saveSignature():  $onError');});
      }
    });
  }

  Future<bool> saveSignature(Uint8List dataImage) async { 
    bool success = false;
    String png64 =  base64Encode(dataImage);
    // "data:image/png;base64, " + ...
    // Uint8List bytes = base64.decode(png64);

    // PositionAndAddress pos = await GeoLocateServices().getPositionAndAddress();
    // String _latitude = pos.position.latitude.toString();
    // String _longitude = pos.position.longitude.toString();
    // String _chkaddress = pos.fullAddress;

    // var fsh = new Services().flushBarAlert(context, 'ค้นหาตำแหน่ง...', 'โปรดรอสักครู่ กำลังค้นหาตำแหน่ง...', 30, false);
    
    Services().loadingService(context).show();
    await GeoLocateServices().getPositionAndAddress().then((pos) async{
    if (!mounted) return;
    // fsh.dismiss(true);
    final p = pos.position;
    String latitude = (p?.latitude ?? 0).toString();
    String longitude = (p?.longitude ?? 0).toString();
    String chkaddress = pos.fullAddress;

    String transectionid = widget.parameters.id;
    Services sv = Services();
    var param = {"transection_id":transectionid,"sign_type":widget.signatueType,"base64":png64,"latitude":latitude,"longitude":longitude,"chk_address":chkaddress,"sign_name":fieldSignName.text};
    // appDebugLog('param: '+param.toString());
    sv.apiUrl = 'api/transectiondtl/signature/save';
    await sv.postData(param,context,null)
    .then((res) async{
      if (!mounted) return;
      Services().loadingService(context).hide();
      // appDebugLog('-----------------------------');
      // appDebugLog(res);
      if(res['statusCode'].toString()=='200'){
        var body = json.decode(res['body']);
        //appDebugLog(body);
        if(body['fnsuccess'].toString()=='true'){
          //var jsn = json.decode(json.encode(body['data']));

          _sign = 0;
          setState(() {
            if(widget.signatueType=='tes'){dataImageTES=dataImage;_sign++;widget.resultTransectionEMP.tessign=png64; widget.resultTransectionEMP.tessignname=fieldSignName.text.trim();}
            if(widget.signatueType=='hos'){dataImageHOS=dataImage;_sign++;widget.resultTransectionEMP.hossign=png64; widget.resultTransectionEMP.hossignname=fieldSignName.text.trim();}
            if(widget.signatueType=='fac'){dataImageFAC=dataImage;_sign++;widget.resultTransectionEMP.facsign=png64; widget.resultTransectionEMP.facsignname=fieldSignName.text.trim();}            
          });


          int tmp = 0;
          if (dataImageTES.isNotEmpty) tmp++;
          if (dataImageHOS.isNotEmpty) tmp++;
          if (dataImageFAC.isNotEmpty) tmp++;
          if (tmp == 2 || tmp == 3) {
            if (!mounted) return;
            final docParam = tmp == 2
                ? 'doc011,doc012'
                : 'doc02,doc03,doc04,doc05';
            sv.apiUrl =
                'api/mobile/documents/a5?no=${Uri.encodeQueryComponent(transectionid)}&doc=${Uri.encodeQueryComponent(docParam)}';
            await sv.getData(null, context, null);
            if (!mounted) return;
          }


          _controller.clear();
          success=true;
        } else {
          appDebugLog('Error3!!! saveSignature():  ${res['msg']}');
        }
      }else{
        appDebugLog('Error2!!! saveSignature():  ${res['statusCode']}');
      }
    })
    .catchError((onError){
      if (!mounted) return;
      Services().loadingService(context).hide();
      appDebugLog('Error1!!! saveSignature():  $onError');
    });


    }).catchError((onError){
        if (!mounted) return;
        Services().loadingService(context).hide();
    });

    return success;
  }

  getSignature() {
    
    dataImageTES = Uint8List(0);
    dataImageHOS = Uint8List(0);
    dataImageFAC = Uint8List(0);
    
    fieldSignName.text='';
    if(widget.signatueType=='tes'){fieldSignName.text = widget.resultTransectionEMP.drivername;}
    
    _sign = 0;

    String base64TES = widget.resultTransectionEMP.tessign;
    String base64HOS = widget.resultTransectionEMP.hossign;
    String base64FAC = widget.resultTransectionEMP.facsign;
    Uint8List dataImage;

    totalWasteWeight = widget.resultTransectionEMP.sumwg;
    // appDebugLog('--------------------');
    // appDebugLog(totalWasteWeight);

    if(base64TES!='' && base64TES!='-'){
      dataImage = base64.decode(base64TES);
      setState(() {_sign++; dataImageTES=dataImage;});
    }
    if(base64HOS!='' && base64HOS!='-'){
      dataImage = base64.decode(base64HOS);
      setState(() {_sign++; dataImageHOS=dataImage;});
    }
    if(base64FAC!='' && base64FAC!='-'){
      dataImage = base64.decode(base64FAC);
      setState(() {_sign++; dataImageFAC=dataImage;});
    }
  }

  getSignature1() async{
    dataImageTES = Uint8List(0);
    dataImageHOS = Uint8List(0);
    dataImageFAC = Uint8List(0);
    fieldSignName.text='';
    _sign = 0;


    String transectionid = widget.parameters.id;
    Services sv = Services();
    var param = {"transection_id":transectionid};
    // appDebugLog('param: '+param.toString());
    sv.apiUrl = 'api/transectiondtl/signature/get';
    await sv.postData(param,context,null)
    .then((res){
      if(res['statusCode'].toString()=='200'){
        var body = json.decode(res['body']);
        //appDebugLog(body);
        if(body['fnsuccess'].toString()=='true'){
          //var jsn = json.decode(json.encode(body['data']));
          String base64TES = body['base64_tes'].toString().replaceAll('null', '');
          String base64HOS = body['base64_hos'].toString().replaceAll('null', '');
          String base64FAC = body['base64_fac'].toString().replaceAll('null', '');
          Uint8List dataImage;

          totalWasteWeight = double.parse(body['total_waste_weight'].toString());

          if(base64TES!=''){
            dataImage = base64.decode(base64TES);
            setState(() {_sign++; dataImageTES=dataImage;});
          }
          if(base64HOS!=''){
            dataImage = base64.decode(base64HOS);
            setState(() {_sign++; dataImageHOS=dataImage;});
          }
          if(base64FAC!=''){
            dataImage = base64.decode(base64FAC);
            setState(() {_sign++; dataImageFAC=dataImage;});
          }

          _controller.clear();
        } else {
          appDebugLog('Error3!!! getSignature():  ${res['msg']}');
        }
      }else{
        appDebugLog('Error2!!! getSignature():  ${res['statusCode']}');
      }
    })
    .catchError((onError){
      appDebugLog('Error1!!! getSignature():  $onError');
    });    
  }

  Widget btnSelectButton() {
    if(_sign<3){
      return const SizedBox.shrink();
    }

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
        return [
          popBtnPrintDoc(""),
          // popBtnPrintDoc('01/1'),
          // popBtnPrintDoc('01/2'),
          // popBtnPrintDoc('02'),
          // popBtnPrintDoc('03'),
          // popBtnPrintDoc('04'),
          // popBtnPrintDoc('05'),
        ].toList();
  }
  void gotoPrintImageDocA5Page() {
      final materialPageRoute =
      MaterialPageRoute(builder: (BuildContext context) => 
      ImagesDocA5Page(docno: widget.parameters.id,docname: "doc02,doc03,doc04,doc05"));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            
          });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton     
  }    


  SpeedDialChild popBtnPrintDoc(String docNo){
    // BtnPOP properties = propertiesBtnPOP(docNo);
    return SpeedDialChild(
      // child: Image.asset(properties.icon),  //Icon(Icons.accessibility),
      child: Image.asset('images/print_black.png'),
      // backgroundColor: properties.color,
      backgroundColor: Colors.white,
      labelWidget: Container(
        padding: EdgeInsets.fromLTRB(15, 5, 15, 8),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(10),
          color: Colors.white,
        ),
        // child: properties.label,
        child: Text('พิมพ์เอกสาร'),
      ),
      onTap: () {
        gotoPrintImageDocA5Page();
        // ConnectivityServices wifi = new ConnectivityServices();
        // wifi.checkConnect(Services().printerIP)
        // .then((value1) {
        //     if(Services().runOnMobliePhone==false){value1='wifi';}
        //     //  appDebugLog('value1: ' + value1);
        //     if(value1=='wifi'){
        //         // appDebugLog('>>>>>>>>>>>>>>>>>>>>>>> docNo: ' + docNo);
        //         FeildData feildData = PrintDataModel().getFeildData(widget);
        //         feildData.hosweight = Services().fnnum(totalWasteWeight,2);
        //         feildData.facweight = Services().fnnum(totalWasteWeight,2);
        //         if(docNo=='detail'){
        //           // PrintDetail printDetail = new PrintDetail(context: context, datas: datas, feildData: feildData);
        //           // printDetail.printDocument();
        //         }else{
        //           var printDoc = new PrintDocumentA5(context: context,feildData: feildData,printDocName: docNo);
        //           printDoc.printDocument();
        //         }
        //     } else {
        //         Services().flushBarAlert(context, 'WIFI', 'การเชิ่อมต่อ WIFI ผิดพลาด!!!', 15, true);
        //     }
        // })
        // .catchError((onError){
        //   appDebugLog("err!!! popBtnPrintDoc()!!!");
        //   appDebugLog(onError);
        // });
       },
    );    
  }
 


  BtnPOP propertiesBtnPOP(String docNo){
    double fontSize = 14.0;
    BtnPOP properties = BtnPOP();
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



}
