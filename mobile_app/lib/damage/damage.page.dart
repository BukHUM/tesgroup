import 'package:flutter/material.dart';
import 'package:flutterapp/damage/damage.component.dart';
import 'package:flutterapp/damage/damage.controller.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class DamagePage extends StatefulWidget {
  const DamagePage({super.key});

  @override
  State<DamagePage> createState() => DamagePageState();
}

class DamagePageState extends State<DamagePage> {
  DamageController contrl = DamageController();
  DamageComponents compnt = DamageComponents();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      contrl.getBinsWaitApprove(context, setState);
    });
  }

  @override
  void dispose() {
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'แจ้งถังชำรุด / จำหน่ายถัง',
      actions: [
        IconButton(
          tooltip: 'โหลดใหม่',
          icon: const Icon(Icons.refresh),
          onPressed: () => contrl.getBinsWaitApprove(context, setState),
        ),
      ],
      body: Column(
        children: <Widget>[
          Expanded(
            child: ListView(
              children: <Widget>[
                const SizedBox(height: 15),
                compnt.tableQrCodeAndWeight(context, contrl, setState),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: TesBottomBar(
        child: Row(
          children: <Widget>[
            Expanded(child: compnt.btnScanQrBIN(context, contrl, setState)),
          ],
        ),
      ),
    );
  }
}
