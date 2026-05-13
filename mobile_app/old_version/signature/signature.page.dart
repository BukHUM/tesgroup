import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_speed_dial/flutter_speed_dial.dart';
import 'package:flutterapp/documents/imagesdoca5/imagesdoca5.page.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:signature/signature.dart';
import 'package:http/http.dart' as http;


class SignaturePage extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  final String signatueType;
  SignaturePage({Key key, @required this.parameters,this.signatueType,this.resultTransectionEMP}) : super(key: key);
    
  @override
  _SignaturePageState createState() => _SignaturePageState();
}

class _SignaturePageState extends State<SignaturePage> {
  TextEditingController fieldSignName = new TextEditingController();
  String signatueType;
  int _sign = 0;

  final SignatureController _controller = SignatureController(
      penStrokeWidth: 5,
      penColor: Colors.blue.shade700, //.shade900,
      exportBackgroundColor: Colors.transparent,
  );
  // var _signatureCanvas = Signature(
  //   controller: _controller,
  //   width: 300,
  //   height: 300,
  //   backgroundColor: Colors.lightBlueAccent,
  // );

  Uint8List dataImageTES;
  Uint8List dataImageHOS;
  Uint8List dataImageFAC;

// double totalTankWeight = 0;
double totalWasteWeight = 0;


  @override
  void initState() {
    super.initState();
    // print(json.encode(widget.parameters));
    setState(() {
      signatueType = widget.signatueType;
    });
    _controller.addListener(() {
      // print("Value changed1");
      // setState(() {
      //   _controller.toPngBytes().then((value){dataImage=value;});
      // });
      });
    new Future.delayed(const Duration(milliseconds: 10), getSignature);
    // getSignature();
  }


  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Text('ลงลายเซ็นต์ '+signatueTypeName()),
          centerTitle: true,
        ),
        body: ListView(
          children: <Widget>[
            Padding(
              padding: const EdgeInsets.all(8.0),
              child: Text(widget.parameters.hospitalname,style: TextStyle(fontSize: 14.0,color: Colors.green),textAlign: TextAlign.center,),
            ),
            //SIGNATURE CANVAS
            Signature(
              controller: _controller,
              height: MediaQuery.of(context).size.height / 2.5,
              //backgroundColor: Colors.green.shade50,
              backgroundColor: Colors.black12,
            ),
            //OK AND CLEAR BUTTONS
            Container(
              color: Colors.black12,
              padding: EdgeInsets.fromLTRB(15, 0, 15, 15),
              //width: 250.0,
              child: TextField(
                controller: fieldSignName,
                decoration: InputDecoration(
                    isDense: true,
                    labelText: 'กรอกชื่อตัวบรรจง..ที่นี่...',
                    labelStyle: TextStyle(
                      // color: Colors.white, //Colors.green.shade200,
                    )),
              ),
            ),
            SizedBox(height: 15,),
            Container(
              decoration: const BoxDecoration(color: Colors.black),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                mainAxisSize: MainAxisSize.max,
                children: <Widget>[
                  //SHOW EXPORTED IMAGE IN NEW ROUTE
                  IconButton(
                    icon: const Icon(Icons.check),
                    iconSize: 40.0,
                    color: Colors.blue,
                    onPressed: () {
                      if (_controller.isNotEmpty) {
                          _controller.toPngBytes().then((value){
                            confirmSaveSignature(value);
                          });
                      }
                    },
                  ),
                  //CLEAR CANVAS
                  IconButton(
                    icon: const Icon(Icons.clear),
                    iconSize: 40.0,
                    color: Colors.blue,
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
    Widget widget;
    if(signatueType=='tes'){widget = listSignatureByTES();}
    if(signatueType=='hos'){widget = listSignatureByHOS();}
    if(signatueType=='fac'){widget = listSignatureByFAC();}
    return widget;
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
    Uint8List dataImage;
    Color color;
    if(signType=='tes'){dataImage=dataImageTES;color=Colors.blue.shade100;}
    if(signType=='hos'){dataImage=dataImageHOS;color=Colors.orange.shade100;}
    if(signType=='fac'){dataImage=dataImageFAC;color=Colors.red.shade100;}

    int tmp = 0;
    if(dataImageTES!=null){tmp++;}
    if(dataImageHOS!=null){tmp++;}
    if(dataImageFAC!=null){tmp++;}
    setState(() {
      _sign = tmp;
    });


    if(dataImage==null){
      widget = Container(color: color, height: MediaQuery.of(context).size.height / 7 ,padding: EdgeInsets.all(15),);
    } else {
      widget = Container(
                color:  color, 
                height: MediaQuery.of(context).size.height / 7 ,padding: EdgeInsets.all(15), 
                width:  MediaQuery.of(context).size.width,
                child:  Image.memory(dataImage)
              ,);
    }
    return widget;
  }

  String signatueTypeName(){
    if(signatueType=='tes'){ return 'พนักงานขับรถ.TES'; }
    if(signatueType=='hos'){ return 'เจ้าหน้าที่โรงพยาบาล'; }
    if(signatueType=='fac'){ return 'เจ้าหน้าที่โรงกำจัด'; }
    return '';
  }


  confirmSaveSignature(Uint8List dataImage){
    if(fieldSignName.text.trim()==""){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'โปรดกรอกชื่อตัวบรรจงก่อน!!!', 10,true);return false;}
    if(signatueType=='tes' && dataImageTES != null){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่สามารถแก้ไขลายเซ็นต์พนักงานขับรถได้แล้ว!!!', 10,true);return false;}
    if(signatueType=='hos' && dataImageHOS != null){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่สามารถแก้ไขลายเซ็นต์เจ้าหน้าที่โรงพยาบาลได้แล้ว!!!', 10,true);return false;}
    if(signatueType=='fac' && dataImageFAC != null){Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่สามารถแก้ไขลายเซ็นต์เจ้าหน้าที่โรงกำจัดมูลฝอยได้แล้ว!!!', 10,true);return false;}

    ScanQrBin().showDialogConfirmEnterDATA(context, 'ยืนยันบันทึก', 'ยืนยันบันทึกข้อมูล กดปุ่ม ตกลง')
    .then((value){
      //print(value);
      if(value==true){
        saveSignature(dataImage)
        .then((res) async{
          // print('---------------------');
          // print(res);
          if(res==true){
            print(signatueType);
            if(signatueType=='fac' && dataImageFAC != null){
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
        .catchError((onError){print('Error!!! saveSignature():  '+onError.toString());});
      }
    });
  }

  Future<bool> saveSignature(Uint8List dataImage) async { 
    bool success;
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
    // fsh.dismiss(true);
    String _latitude = pos.position.latitude.toString();
    String _longitude = pos.position.longitude.toString();
    String _chkaddress = pos.fullAddress;

    String transectionid = widget.parameters.id;
    Services sv = Services();
    var param = {"transection_id":transectionid,"sign_type":signatueType,"base64":png64,"latitude":_latitude,"longitude":_longitude,"chk_address":_chkaddress,"sign_name":fieldSignName.text};
    // print('param: '+param.toString());
    sv.apiUrl = 'api/transectiondtl/signature/save';
    await sv.postData(param,context,null)
    .then((res) async{
      Services().loadingService(context).hide();
      // print('-----------------------------');
      // print(res);
      if(res['statusCode'].toString()=='200'){
        var body = json.decode(res['body']);
        //print(body);
        if(body['fnsuccess'].toString()=='true'){
          //var jsn = json.decode(json.encode(body['data']));

          _sign = 0;
          setState(() {
            if(signatueType=='tes'){dataImageTES=dataImage;_sign++;widget.resultTransectionEMP.tessign=png64; widget.resultTransectionEMP.tessignname=fieldSignName.text.trim();}
            if(signatueType=='hos'){dataImageHOS=dataImage;_sign++;widget.resultTransectionEMP.hossign=png64; widget.resultTransectionEMP.hossignname=fieldSignName.text.trim();}
            if(signatueType=='fac'){dataImageFAC=dataImage;_sign++;widget.resultTransectionEMP.facsign=png64; widget.resultTransectionEMP.facsignname=fieldSignName.text.trim();}            
          });


          int tmp = 0;
          if(dataImageTES!=null){tmp++;}
          if(dataImageHOS!=null){tmp++;}
          if(dataImageFAC!=null){tmp++;}
          String url = '';
          String hostA5 = '';
          await Services().getwwwAPI().then((value) {
            hostA5 = value + '/eqmPDF/';
          });          
          if(tmp==2){url = hostA5 + "DocA5/?no="+transectionid+"&doc=doc011,doc012";}
          if(tmp==3){url = hostA5 + "DocA5/?no="+transectionid+"&doc=doc02,doc03,doc04,doc05";}
          // print('----------------------------');
          // print(tmp);
          // print(url);
          createA5Image(url);


          _controller.clear();
          success=true;
        } else {
          print('Error3!!! saveSignature():  '+res['msg'].toString());
        }
      }else{
        print('Error2!!! saveSignature():  '+res['statusCode'].toString());
      }
    })
    .catchError((onError){
      Services().loadingService(context).hide();
      print('Error1!!! saveSignature():  '+onError.toString());
    });


    }).catchError((onError){
        Services().loadingService(context).hide();
    });

    return success;
  }

  createA5Image(String url) async {
      if(url!=''){ 
        var res = await http.get(url);
        print(res);
        print('created A5 print image!!!'); 
      }
  }


  getSignature() {
    
    dataImageTES=null;
    dataImageHOS=null;
    dataImageFAC=null;
    
    fieldSignName.text='';
    if(widget.signatueType=='tes'){fieldSignName.text = widget.resultTransectionEMP.drivername;}
    
    _sign = 0;

    String base64TES = widget.resultTransectionEMP.tessign;
    String base64HOS = widget.resultTransectionEMP.hossign;
    String base64FAC = widget.resultTransectionEMP.facsign;
    Uint8List dataImage;

    totalWasteWeight = widget.resultTransectionEMP.sumwg;
    // print('--------------------');
    // print(totalWasteWeight);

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
    dataImageTES=null;
    dataImageHOS=null;
    dataImageFAC=null;
    fieldSignName.text='';
    _sign = 0;


    String transectionid = widget.parameters.id;
    Services sv = Services();
    var param = {"transection_id":transectionid};
    // print('param: '+param.toString());
    sv.apiUrl = 'api/transectiondtl/signature/get';
    await sv.postData(param,context,null)
    .then((res){
      if(res['statusCode'].toString()=='200'){
        var body = json.decode(res['body']);
        //print(body);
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
          print('Error3!!! getSignature():  '+res['msg'].toString());
        }
      }else{
        print('Error2!!! getSignature():  '+res['statusCode'].toString());
      }
    })
    .catchError((onError){
      print('Error1!!! getSignature():  '+onError.toString());
    });    
  }

  Widget btnSelectButton() {
    if(_sign<3){
      return SizedBox();
    }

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
  gotoPrintImageDocA5Page(){
      MaterialPageRoute materialPageRoute =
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
    return new
    SpeedDialChild(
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
        //     //  print('value1: ' + value1);
        //     if(value1=='wifi'){
        //         // print('>>>>>>>>>>>>>>>>>>>>>>> docNo: ' + docNo);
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
        //   print("err!!! popBtnPrintDoc()!!!");
        //   print(onError);
        // });
       },
    );    
  }
 


  BtnPOP propertiesBtnPOP(String docNo){
    double fontSize = 14.0;
    BtnPOP properties = new BtnPOP();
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
    // widget.parameters.sum_wg = Services().fnnum(resultTransectionEMP.sum_wg, 2);
    // Navigator.pop(context, widget);
    Navigator.pop(context, 'OK');
    
    return true;
  }


}