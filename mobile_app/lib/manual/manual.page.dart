import 'package:flutter/material.dart';
import 'package:flutterapp/manual/manual_ui_search.dart';
import 'package:flutterapp/manual/manual_ui_tanks.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/mobile_offline_status_banner.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

import 'manual.controller.dart';
import 'manual.model.dart';

class ManualPage extends StatefulWidget {
  const ManualPage({super.key});

  @override
  State<ManualPage> createState() => _ManualPageState();
}

class _ManualPageState extends State<ManualPage> {
  ManualController contrl = ManualController();

  @override
  void initState() {
    super.initState();
    contrl.dataid = '';
    contrl.dataType = '';
    contrl.dataName = '';
    contrl.rowid = '';
    contrl.inactive = '0';
    contrl.scanQrBin.initStateBluetooth(context);
    Future.delayed(const Duration(milliseconds: 10), getDATA);
  }

  @override
  void dispose() {
    if (contrl.scanQrBin.btSevices.isConnectedBluetooth) {
      contrl.scanQrBin.btSevices.connection?.dispose();
    }
    super.dispose();
  }

  Widget detectBluetooth() {
    final connected = contrl.scanQrBin.btSevices.isConnectedBluetooth;
    return IconButton(
      icon: Icon(
        Icons.bluetooth,
        size: 28,
        color: connected ? AppTheme.primary600 : AppTheme.error,
      ),
      tooltip: connected ? 'บลูทูธเชื่อมต่อแล้ว' : 'บลูทูธไม่ได้เชื่อมต่อ',
      onPressed: () {},
    );
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(null);
      },
      child: TesScreenScaffold(
        title: 'ทำรายการฉุกเฉิน',
        onRefresh: () async => getDATA(),
        actions: [detectBluetooth()],
        body: Column(
          children: [
            const MobileOfflineStatusBanner(),
            Expanded(child: searchData()),
          ],
        ),
        bottomNavigationBar: btnScanQrCode(),
      ),
    );
  }

  Widget? btnScanQrCode() {
    if (contrl.dataid == '' ||
        contrl.dataName == contrl.txtClickSelectData) {
      return null;
    }
    return TesBottomBar(
      child: Row(
        children: [
          Expanded(
            flex: 3,
            child: TesGradientActionButton(
              label: 'สแกน+BT',
              subtitle: 'QR / บลูทูธ',
              height: 50,
              labelFontSize: 13,
              gradientColors: AppGradients.scanBin,
              onPressed: () {
                contrl.scanQR(context, setState).then((qrcode) {
                  if (!mounted) return;
                  if (qrcode != '') {
                    contrl.addQrCodeScanToLocalStorage(
                      context,
                      setState,
                      qrcode,
                      '',
                    );
                  }
                });
              },
            ),
          ),
          const SizedBox(width: AppTheme.gapSm),
          Expanded(
            flex: 2,
            child: TesGradientActionButton(
              label: 'ไม่มี QR',
              subtitle: 'กรอกน้ำหนัก',
              height: 50,
              labelFontSize: 13,
              gradientColors: AppGradients.checkIn,
              onPressed: () {
                Services()
                    .showDialogEnterData(
                      context,
                      'ไม่มีคิวอาร์',
                      'กรอกน้ำหนักขยะ(กก.)',
                    )
                    .then((weight) {
                  if (!mounted) return;
                  if (weight == '') return;
                  contrl.addQrCodeScanToLocalStorage(
                    context,
                    setState,
                    '01-0000000',
                    weight,
                  );
                });
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget searchData() {
    if (contrl.dataid != '') {
      return ManualTankPanel(
        contrl: contrl,
        onBack: () {
          contrl.filterSearchResults(
            context,
            setState,
            contrl.editingController.text,
          );
          setState(() {
            contrl.dataid = '';
            contrl.dataType = '';
            contrl.dataName = '';
          });
        },
        onDeleteRow: (index) {
          contrl.removeQrCodeScanToLocalStorage(context, setState, index);
        },
      );
    }

    return ManualSearchPanel(
      contrl: contrl,
      onSearchChanged: (value) {
        contrl.filterSearchResults(context, setState, value);
      },
      onItemTap: (index) {
        setState(() {
          contrl.dataid = contrl.allPOS[index].id;
          contrl.dataType = contrl.allPOS[index].type;
          contrl.dataName = contrl.allPOS[index].name;
        });
        contrl.getAddQrCodeLocalStorage().then((value) {
          contrl.datas = <ManualDataModel>[];
          setState(() {
            contrl.datas.addAll(value);
          });
        });
      },
    );
  }

  void getDATA() {
    contrl.dataid = '';
    contrl.getDATA().then((value) {
      setState(() {
        contrl.duplicatehost.addAll(value);
        contrl.allPOS.addAll(value);
      });
    });

    contrl.getAllQrCodeLocalStorage().then((value) {
      contrl.qrCODE.addAll(value);
    });
  }
}
