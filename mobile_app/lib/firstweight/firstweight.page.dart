import 'package:flutter/material.dart';
import 'package:flutterapp/firstweight/firstweight.component.dart';
import 'package:flutterapp/firstweight/firstweight.controller.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class FirstWeight extends StatefulWidget {
  final String paramsdatatype;
  const FirstWeight({super.key, required this.paramsdatatype});

  @override
  State<FirstWeight> createState() => _FirstWeightState();
}

class _FirstWeightState extends State<FirstWeight> {
FirstWeightController contrl = FirstWeightController();
FirstWeightComponent compnt = FirstWeightComponent();
// FirstWeightHospital selHostPage = new FirstWeightHospital();



@override
  void initState() {
  super.initState();
  contrl.setParamsDataType(widget.paramsdatatype,context,setState);
  contrl.host.id = "";
  contrl.host.onsiteid = "";
  contrl.host.onsitename = "";
  contrl.host.hospitalname = "";
  contrl.btSevices.initState(context);
  Future.delayed(const Duration(milliseconds: 10),(){
    // contrl.getBinFirstWeightByHospital(context,setState);
  });
  }

  @override
  void dispose() {
    // Avoid memory leak (`setState` after dispose) and disconnect
    if (contrl.btSevices.isConnectedBluetooth){contrl.btSevices.connection?.dispose();}
    super.dispose();
  }  

  
  


  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: contrl.txtTitle,
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: <Widget>[
          compnt.compLblHospitalName(contrl.host),
          compnt.btnSearchHospital(context, contrl, setState),
          compnt.btnSearchOnSite(context, contrl, setState),
          compnt.txtBinNumber(context, contrl, setState),
          compnt.btnScanQrBIN(context, contrl, setState),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.only(bottom: AppTheme.gapXl),
              children: <Widget>[
                compnt.compTableQrCodeAndWeight(context, contrl, setState),
              ],
            ),
          ),
        ],
      ),
    );
  }












}
