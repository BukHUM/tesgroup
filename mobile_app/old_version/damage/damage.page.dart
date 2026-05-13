import 'package:flutter/material.dart';
import 'package:flutterapp/damage/damage.component.dart';
import 'package:flutterapp/damage/damage.controller.dart';

class DamagePage extends StatefulWidget {
  @override
  _DamagePageState createState() => _DamagePageState();
}

class _DamagePageState extends State<DamagePage> {
DamageController contrl = new DamageController();
DamageComponents compnt = new DamageComponents();



void initState() {
  new Future.delayed(const Duration(milliseconds: 10),(){
    contrl.getBinsWaitApprove(context, setState);
    // ...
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
          title: Text('แจ้งถังชำรุด / จำหน่ายถัง'),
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
                  contrl.getBinsWaitApprove(context, setState);
                  // contrl.gotoSelectHospitalPage(context, setState, selHostPage);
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
                    SizedBox(height: 15,),
                    compnt.tableQrCodeAndWeight(context, contrl, setState),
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
                  compnt.btnScanQrBIN(context,contrl,setState),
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