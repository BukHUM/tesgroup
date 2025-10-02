import 'package:flutter/material.dart';
import 'firstweight.component.dart';
import 'firstweight.controller.dart';

class FirstWeight extends StatefulWidget {
  final String paramsdatatype;
  FirstWeight({Key key, @required this.paramsdatatype}) : super(key: key);

  @override
  _FirstWeightState createState() => _FirstWeightState();
}

class _FirstWeightState extends State<FirstWeight> {
FirstWeightController contrl = new FirstWeightController();
FirstWeightComponent compnt = new FirstWeightComponent();
// FirstWeightHospital selHostPage = new FirstWeightHospital();



void initState() {
  contrl.setParamsDataType(this.widget.paramsdatatype,context,setState);
  contrl.host.id = "";
  contrl.host.onsiteid = "";
  contrl.host.onsitename = "";
  contrl.host.hospitalname = "";
  contrl.btSevices.initState(context);
  new Future.delayed(const Duration(milliseconds: 10),(){
    // contrl.getBinFirstWeightByHospital(context,setState);
  });
  super.initState();
}

  @override
  void dispose() {
    // Avoid memory leak (`setState` after dispose) and disconnect
    if (contrl.btSevices.isConnectedBluetooth){contrl.btSevices.connection.dispose();}
    super.dispose();
  }  

  
  


  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Text(contrl.txtTitle),
          centerTitle: true,
          actions: [
            // Container(
            //   padding: EdgeInsets.fromLTRB(0.0, 0.0, 10.0, 0.0),
            //   child: IconButton(
            //     icon: Icon(
            //       Icons.search,
            //       size: 40.0,
            //     ),
            //     onPressed: () {
            //       contrl.gotoSelectHospitalPage(context, setState, selHostPage);
            //     },
            //   ),
            // ),            
          ],
        ),
        body: Container(
          child: Column(
            children: <Widget>[
              compnt.compLblHospitalName(contrl.host),
              compnt.btnSearchHospital(context,contrl,setState),
              compnt.btnSearchOnSite(context,contrl,setState),
              compnt.txtBinNumber(context,contrl,setState),
              compnt.btnScanQrBIN(context,contrl,setState),
              Expanded(
                child: ListView(
                  children: <Widget>[
                    compnt.compTableQrCodeAndWeight(context, contrl, setState),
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
              Column(
                children: <Widget>[
                  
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
