import 'package:flutter/material.dart';
import 'capture.component.dart';
import 'capture.controller.dart';



class CaptureBinPage extends StatefulWidget {
  final String qrcode;
  final String qrid;
  CaptureBinPage({Key key, @required this.qrcode,this.qrid}) : super(key: key);

  @override
  _CaptureBinPageState createState() => _CaptureBinPageState();
}

class _CaptureBinPageState extends State<CaptureBinPage> {
CaptureBinController contrl = new CaptureBinController();
CaptureBinComponent compnt = new CaptureBinComponent();
String qrcode;



void initState() {
  qrcode = widget.qrcode;
  contrl.qrid = widget.qrid;
  contrl.qrcode = widget.qrcode;
  new Future.delayed(const Duration(milliseconds: 10),(){
    // contrl.getBinsWaitApprove(context, setState);
    // ...
    contrl.getImageServer(context, setState);
  });
  super.initState();
}

  @override
  void dispose() {
    // Avoid memory leak (`setState` after dispose) and disconnect
    // if (contrl.btSevices.isConnectedBluetooth){contrl.btSevices.connection.dispose();}
    super.dispose();
  }  


  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Text('ภาพถ่ายถัง  #' + qrcode),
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
                  contrl.gotoOpenCameraPage(context, "", setState);
                  // contrl.getBinsWaitApprove(context, setState);
                },
              ),
            ),            
          ],
        ),
        body: Container(
          child: Column(
            children: <Widget>[
              // compnt.compLblHospitalName(contrl.host.hospital_name),
              Expanded(
                child: ListView(
                  children: <Widget>[
                    SizedBox(height: 35,),
                    compnt.boxImage(context, setState, contrl, contrl.img1, 1),
                    SizedBox(height: 35,),
                    compnt.boxImage(context, setState, contrl, contrl.img2, 2),
                    SizedBox(height: 35,),
                    compnt.boxImage(context, setState, contrl, contrl.img3, 3),
                    SizedBox(height: 35,),
                    compnt.boxImage(context, setState, contrl, contrl.img4, 4),
                    SizedBox(height: 35,),
                    compnt.boxImage(context, setState, contrl, contrl.img5, 5),
                    SizedBox(height: 35,),

                  ],
                ),
              ),
            ],
          ),
        ),
        bottomNavigationBar: BottomAppBar(
          color: Colors.green.shade100,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Row(
                children: <Widget>[
                  // compnt.btnScanQrBIN(context,contrl,setState),
                ],
              )
            ],
          ),
        ),
      ),
    );
  }












  Future<bool> _onWillPop() async {
    // widget.parameters.sum_wg = Services().fnnum(resultTransectionEMP.sum_wg, 2);
    // Navigator.pop(context, widget);
    
    return true;
  }





}