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

  @override
  void initState() {
    super.initState();
    contrl.setParamsDataType(widget.paramsdatatype, context, setState);
    contrl.resetHostSelection();
    contrl.btSevices.initState(context);
  }

  @override
  void dispose() {
    if (contrl.btSevices.isConnectedBluetooth) {
      contrl.btSevices.connection?.dispose();
    }
    contrl.fieldBinNumber.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: contrl.txtTitle,
      body: ListView(
        padding: const EdgeInsets.only(bottom: AppTheme.gapXl),
        children: <Widget>[
          compnt.setupPanel(contrl, setState),
          compnt.txtBinNumber(context, contrl, setState),
          compnt.btnScanQrBIN(context, contrl, setState),
          compnt.compTableQrCodeAndWeight(context, contrl, setState),
        ],
      ),
    );
  }
}
