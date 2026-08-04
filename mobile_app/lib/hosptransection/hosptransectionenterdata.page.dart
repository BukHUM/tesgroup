import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_actions.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_form_card.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_lines_table.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_qr_cache.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_session.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:geolocator/geolocator.dart';

class HospTransectionEnterData extends StatefulWidget {
  final HospitalsModel parameters;
  final List<HospTransectionModel> datas;
  final dynamic qrcodecanover;
  final Position posGPS;
  final BluetoothServices btSevices;

  const HospTransectionEnterData({
    super.key,
    required this.parameters,
    required this.datas,
    required this.qrcodecanover,
    required this.posGPS,
    required this.btSevices,
  });

  @override
  State<HospTransectionEnterData> createState() =>
      _HospTransectionEnterDataState();
}

class _HospTransectionEnterDataState extends State<HospTransectionEnterData> {
  final HosptransectionEnterDataSession _session =
      HosptransectionEnterDataSession();
  final HosptransectionEnterDataQrCache _qrCache =
      HosptransectionEnterDataQrCache();

  late final HosptransectionEnterDataActions _actions;

  @override
  void initState() {
    super.initState();
    _actions = HosptransectionEnterDataActions(
      context: context,
      parameters: widget.parameters,
      posGPS: widget.posGPS,
      qrcodeCanOver: widget.qrcodecanover,
      session: _session,
      qrCache: _qrCache,
      btServices: widget.btSevices,
      onChanged: () => setState(() {}),
      isMounted: () => mounted,
    );
    Future.delayed(const Duration(milliseconds: 10), _bootstrap);
  }

  Future<void> _bootstrap() async {
    _actions.syncLinesFromParent(widget.datas);
    await _qrCache.load();
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    _session.dispose();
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
        title: 'บันทึกน้ำหนักมูลฝอย(คีย์มือ)',
        onRefresh: _bootstrap,
        actions: [
          IconButton(
            tooltip: 'สแกนคิวอาร์',
            icon: Icon(
              FontAwesomeIcons.qrcode.data,
              size: 22,
              color: AppTheme.primary700,
            ),
            onPressed: _actions.scanQrIntoField,
          ),
        ],
        body: ListView(
          physics: tesRefreshScrollPhysics,
          children: <Widget>[
            Column(
              children: <Widget>[
                const SizedBox(height: 10),
                HosptransectionEnterDataFormCard(
                  session: _session,
                  onReadScale: () => _actions.applyScaleWeightAndSave(),
                  onSave: () => _actions.save(),
                ),
                const SizedBox(height: 20),
                HosptransectionEnterDataLinesTable(
                  datas: _session.datas,
                  onDelete: _actions.deleteLine,
                ),
                const SizedBox(height: 50),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
