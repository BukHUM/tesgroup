import 'package:flutter/material.dart';
import 'package:flutterapp/damage/damage.component.dart';
import 'package:flutterapp/damage/damage.controller.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class DamagePage extends StatefulWidget {
  const DamagePage({super.key});

  @override
  State<DamagePage> createState() => DamagePageState();
}

class DamagePageState extends State<DamagePage> {
  DamageController contrl = DamageController();
  DamageComponents compnt = DamageComponents();
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      _loadList();
    });
  }

  Future<void> _loadList() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      await contrl.getBinsWaitApprove(context, setState);
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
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
          onPressed: _loadList,
        ),
      ],
      body: Column(
        children: <Widget>[
          Expanded(
            child: ListView(
              children: <Widget>[
                if (_isLoading)
                  const InlineLoadingBanner(message: 'กำลังโหลดรายการ…'),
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
