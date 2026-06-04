import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_actions.dart';
import 'package:flutterapp/hosptransection/hosptransection_session.dart';
import 'package:flutterapp/hosptransection/hosptransection_sign_buttons.dart';
import 'package:flutterapp/hosptransection/hosptransection_speed_dial.dart';
import 'package:flutterapp/hosptransection/hosptransection_summary_header.dart';
import 'package:flutterapp/hosptransection/hosptransection_weight_table.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class HospTransction extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  const HospTransction({
    super.key,
    required this.parameters,
    required this.resultTransectionEMP,
  });

  @override
  State<HospTransction> createState() => _HospTransctionState();
}

class _HospTransctionState extends State<HospTransction> {
  final ScrollController scrollController = ScrollController();
  final HosptransectionSession _session = HosptransectionSession();
  final ScanQrBin _scanQrBin = ScanQrBin();

  late final HosptransectionActions _actions;

  @override
  void initState() {
    super.initState();
    _session.resultTransectionEMP = widget.resultTransectionEMP;
    _actions = HosptransectionActions(
      context: context,
      parameters: widget.parameters,
      session: _session,
      scanQrBin: _scanQrBin,
      onChanged: () => setState(() {}),
      isMounted: () => mounted,
    );
    GeoLocateServices().getUserLocation().then((gps) {
      _session.posGPS = gps;
    }).catchError((_) {
      if (!mounted) return;
      Services().flushBarAlert(
        context,
        'GPS error!!!',
        'ไม่สามารถค้นหาตำแหน่งของคุณได้!!!',
        15,
        true,
      );
    });
    Future.delayed(const Duration(milliseconds: 10), _bootstrap);
  }

  Future<void> _bootstrap() async {
    _scanQrBin.initStateBluetooth(context);
    await _reloadList();
  }

  Future<void> _reloadList() async {
    if (!mounted) return;
    setState(() => _session.isLoading = true);
    final shouldPop = await _actions.loadList();
    if (!mounted) return;
    if (shouldPop) {
      Navigator.of(context).pop();
    }
  }

  @override
  void dispose() {
    if (_scanQrBin.btSevices.isConnectedBluetooth) {
      _scanQrBin.btSevices.connection?.dispose();
    }
    scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(_session.datas);
      },
      child: TesScreenScaffold(
        title: 'บันทึกน้ำหนักมูลฝอย',
        actions: [
          IconButton(
            tooltip: 'โหลดใหม่',
            icon: const Icon(Icons.refresh),
            onPressed: _reloadList,
          ),
        ],
        body: ListView(
          shrinkWrap: true,
          controller: scrollController,
          children: <Widget>[
            if (_session.isLoading)
              const InlineLoadingBanner(message: 'กำลังโหลดรายการ…'),
            if (_session.isSavingNoData)
              const InlineLoadingBanner(message: 'กำลังบันทึก…'),
            const SizedBox(height: 20),
            Column(
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                HosptransectionSummaryHeader(
                  hospitalName: widget.parameters.hospitalname,
                  totalWasteWeight: _session.totalWasteWeight,
                  totalTankWeight: _session.totalTankWeight,
                ),
                HosptransectionWeightTable(
                  parameters: widget.parameters,
                  datas: _session.datas,
                  onDelete: _actions.deleteTransection,
                  onChangeTankToCar: _actions.changeTankToCar,
                ),
              ],
            ),
            const SizedBox(height: 80),
          ],
        ),
        floatingActionButton: HosptransectionSpeedDial(
          signCount: _session.sign,
          onScanQr: _actions.openScanQr,
          onPrintDocuments: _actions.openPrintDocuments,
        ),
        bottomNavigationBar: TesBottomBar(
          child: HosptransectionSignButtons(
            parameters: widget.parameters,
            datas: _session.datas,
            resultTransectionEMP: _session.resultTransectionEMP,
            onSignatureResult: (emp, signCount) {
              setState(() {
                _session.resultTransectionEMP = emp;
                _session.sign = signCount;
              });
            },
          ),
        ),
      ),
    );
  }
}
