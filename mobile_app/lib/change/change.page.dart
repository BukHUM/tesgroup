import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.controller.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/debug/debug_log_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';


class Change extends StatefulWidget {
  final HospitalsModel parameters;

  const Change({super.key, required this.parameters});

  @override
  State<Change> createState() => _ChangeState();
}

class _ChangeState extends State<Change> {
  List<TankChangeModel> dataGroup1 = <TankChangeModel>[];
  List<TankChangeModel> dataGroup2 = <TankChangeModel>[];
  List<HospitalAssignedTank> _assignedTanks = <HospitalAssignedTank>[];
  bool _isLoading = true;
  bool _isScanning = false;

  String titleAppbar = 'ลงถัง(???)';
  String titleBody = '???';
  Position? pos;
  String qty = '0';

  bool get _isHospitalDrop => widget.parameters.dtgroup == 'hos';

  @override
  void initState() {
    super.initState();
    if (widget.parameters.dtgroup == 'hos') {
      titleAppbar = 'โรงพยาบาล';
      titleBody = widget.parameters.hospitalname;
      _isLoading = false;
      unawaited(_loadHospitalDropPage());
    } else {
      if (widget.parameters.dtgroup == 'fac') {
        titleAppbar = 'โรงกำจัด';
        titleBody = widget.parameters.factoryname;
      }
      Future.delayed(const Duration(milliseconds: 10), getData);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) {
          _finishAndPop();
        }
      },
      child: TesScreenScaffold(
        title: _isHospitalDrop
            ? 'สแกนถังลงโรงพยาบาล'
            : 'ลงถังไว้$titleAppbar',
        onRefresh: () async {
          if (_isHospitalDrop) {
            await _loadHospitalDropPage();
          } else {
            await getData();
          }
        },
        body: _isHospitalDrop ? _hospitalDropBody() : _factoryDropBody(),
        bottomNavigationBar: TesBottomBar(
          child: Row(
            children: <Widget>[
              Expanded(child: btnScanQrToHospital()),
            ],
          ),
        ),
      ),
    );
  }

  Widget _hospitalDropBody() {
    return SingleChildScrollView(
      physics: tesRefreshScrollPhysics,
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        AppTheme.gapXl,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: <Widget>[
          if (_isLoading)
            const InlineLoadingBanner(
              message: 'กำลังโหลดรายการถังที่ลงแล้ว…',
            ),
          if (_isScanning)
            const InlineLoadingBanner(
              message: 'กำลังบันทึกถัง…',
            ),
          _hospitalTitle(),
          if (_assignedTanks.isNotEmpty) ...[
            const SizedBox(height: AppTheme.gapMd),
            _assignedTanksPanel(),
          ],
          const SizedBox(height: AppTheme.gapMd),
          dataTableGroup(
            dataGroup1,
            AppTheme.primary600,
            AppTheme.primary500,
            fullWidth: true,
            showDelete: true,
          ),
        ],
      ),
    );
  }

  Widget _factoryDropBody() {
    final droppedCount = _countBins(dataGroup1);
    final truckCount = _countBins(dataGroup2);

    return ListView(
      physics: tesRefreshScrollPhysics,
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        AppTheme.gapXl,
      ),
      children: <Widget>[
        if (_isLoading || _isScanning) _statusBanner(),
        _hospitalTitle(),
        const SizedBox(height: AppTheme.gapMd),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Expanded(
              child: _factoryBinPanel(
                title: 'รายการถังใน$titleAppbar',
                subtitle: 'ลงที่โรงกำจัดแล้ว',
                count: droppedCount,
                data: dataGroup1,
                headColor: AppTheme.gray700,
                dataColor: AppTheme.gray800,
                backgroundColor: AppTheme.gray50,
                borderColor: AppTheme.gray300,
                icon: Icons.check_circle_outline,
                iconColor: AppTheme.successDark,
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: _factoryBinPanel(
                title: 'รายการถังในรถเก็บขน',
                subtitle: 'รอสแกนลง',
                count: truckCount,
                data: dataGroup2,
                headColor: AppTheme.primary700,
                dataColor: AppTheme.primary700,
                backgroundColor: AppTheme.primary50,
                borderColor: AppTheme.primary200,
                icon: Icons.local_shipping_outlined,
                iconColor: AppTheme.primary600,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _factoryBinPanel({
    required String title,
    required String subtitle,
    required int count,
    required List<TankChangeModel> data,
    required Color headColor,
    required Color dataColor,
    required Color backgroundColor,
    required Color borderColor,
    required IconData icon,
    required Color iconColor,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: borderColor, width: 1.5),
        boxShadow: AppTheme.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(10, 10, 10, 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(icon, size: 16, color: iconColor),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        title,
                        style: AppTheme.prompt(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: headColor,
                          height: 1.2,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Text(
                  '$subtitle · $count ถัง',
                  style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray600),
                ),
              ],
            ),
          ),
          const Divider(height: 1, thickness: 1),
          Padding(
            padding: const EdgeInsets.fromLTRB(6, 4, 6, 8),
            child: dataTableGroup(
              data,
              headColor,
              dataColor,
            ),
          ),
        ],
      ),
    );
  }

  Widget _hospitalTitle() {
    return GestureDetector(
      onLongPress: () {
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => const DebugLogPage(),
          ),
        );
      },
      child: Text(
        titleBody,
        textAlign: TextAlign.center,
        style: AppTheme.prompt(fontSize: 14, color: AppTheme.primary600),
      ),
    );
  }

  Widget _assignedTanksPanel() {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppTheme.primary50,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.primary200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'ถังที่ผูกกับโรงพยาบาลนี้ (${_assignedTanks.length} ถัง)',
            style: AppTheme.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary700,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'สแกนลงได้เฉพาะถังในรายการนี้',
            style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray600),
          ),
          const SizedBox(height: 8),
          ..._assignedTanks.map(_assignedTankRow),
        ],
      ),
    );
  }

  Widget _assignedTankRow(HospitalAssignedTank tank) {
    final weight = tank.tankWeight.trim();
    final weightLabel = weight.isNotEmpty ? '$weight กก.' : '—';
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        children: [
          const Icon(Icons.qr_code_2, size: 16, color: AppTheme.primary600),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              tank.qr,
              style: AppTheme.prompt(
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: AppTheme.gray800,
              ),
            ),
          ),
          Text(
            weightLabel,
            style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }

  Widget dataTableGroup(
    List<TankChangeModel> dataGroup1,
    Color headColor,
    Color dataColor, {
    bool fullWidth = false,
    bool showDelete = false,
  }) {
    int i = 1;
    List<TankChangeModel> dataGroup = <TankChangeModel>[];
    for (var item in dataGroup1) {
      item.no = i.toString();
      if (item.id != '0') {
        dataGroup.add(item);
        i++;
      }
    }

    final rowH = showDelete ? 36.0 : 28.0;
    return SizedBox(
      width: double.infinity,
      child: DataTable(
        horizontalMargin: 0.0,
        headingRowHeight: 28.0,
        dataRowMinHeight: rowH,
        dataRowMaxHeight: rowH,
        columnSpacing: 0,
        columns: [
          DataColumn(
            label: Text('รหัสถัง', style: AppTheme.prompt(color: headColor, fontSize: 11)),
            numeric: false,
          ),
          DataColumn(
            label: Text('นน.ถัง(กก.)', style: AppTheme.prompt(color: headColor, fontSize: 11)),
            numeric: true,
          ),
          if (showDelete)
            DataColumn(
              label: Text('ลบ', style: AppTheme.prompt(color: headColor, fontSize: 11)),
            ),
        ],
        rows: dataGroup
            .map(
              (data) => DataRow(
                cells: [
                  DataCell(
                    Container(
                      alignment: Alignment.centerLeft,
                      child: Text(
                        (data.id == '0' ? '(?)   ' : '${data.no}.  ') +
                            data.displayCode,
                        style: AppTheme.prompt(color: dataColor, fontSize: 11.0),
                      ),
                    ),
                    onTap: () {
                      appDebugLog('Selected ${data.displayCode}');
                    },
                  ),
                  DataCell(
                    Container(
                      alignment: Alignment.centerRight,
                      child: Text(
                        data.tankweight,
                        style: AppTheme.prompt(color: dataColor, fontSize: 11.0),
                      ),
                    ),
                    onTap: () {
                      appDebugLog('Selected ${data.tankweight}');
                    },
                  ),
                  if (showDelete)
                    DataCell(
                      IconButton(
                        visualDensity: VisualDensity.compact,
                        padding: EdgeInsets.zero,
                        constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
                        icon: const Icon(Icons.delete_outline_rounded, size: 20),
                        color: AppTheme.error,
                        tooltip: 'ลบถัง',
                        onPressed: () => unawaited(_onDeleteDroppedTank(data)),
                      ),
                    ),
                ],
              ),
            )
            .toList(),
      ),
    );
  }

  Widget btnScanQrToHospital() {
    final droppedCount = _countBins(dataGroup1);
    final locked = !_isHospitalDrop && widget.parameters.factoryWeighingComplete;
    return TesGradientActionButton(
      label: _isHospitalDrop
          ? 'สแกนถังลงไว้โรงพยาบาล ($droppedCount ถัง)'
          : (locked ? 'ลงถังแล้ว' : 'ลงถังไว้ $titleAppbar'),
      height: 50,
      gradientColors: const [Color(0xFFF57F17), Color(0xFFFDD835)],
      enabled: !_isScanning && !locked,
      onPressed: () => unawaited(_onScanTank()),
    );
  }

  Widget _statusBanner() {
    final text = _isScanning ? 'กำลังบันทึกถัง…' : 'กำลังโหลดรายการถัง…';
    return Padding(
      padding: const EdgeInsets.only(bottom: AppTheme.gapMd),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const SizedBox(
            width: 16,
            height: 16,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(text, style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600)),
        ],
      ),
    );
  }

  Future<void> _onScanTank() async {
    if (_isScanning) return;
    await changeFlowLog('_onScanTank pressed loading=$_isLoading truck=${dataGroup2.length}');

    var gps = pos;
    if (gps == null) {
      try {
        gps = await GeoLocateServices().getUserLocation();
        if (mounted) {
          setState(() => pos = gps);
        }
      } catch (onError) {
        appDebugLog('Change._onScanTank GPS: $onError');
        await changeFlowLog('_onScanTank GPS error: $onError', level: 'E');
      }
    }
    if (gps == null) {
      if (!mounted) return;
      await Services().alertOK(
        context,
        'GPS',
        'กำลังหาตำแหน่ง — ลองอีกครั้งในไม่กี่วินาที',
      );
      return;
    }

    setState(() => _isScanning = true);
    try {
      if (!mounted) return;
      await TankChangeService().scanDropsContinuous(
        context: context,
        dtGroup: 'hos_fac',
        transection: widget.parameters,
        truckBins: dataGroup2,
        alreadyDropped: dataGroup1,
        pos: gps,
        onSaved: (res) {
          if (!mounted) return;
          final qr = res.qr;
          if (!MobileAppPolicy.skipHospitalTankQrCheck() &&
              TankChangeService().hasQrCode(qr, dataGroup1)) {
            return;
          }
          setState(() {
            dataGroup1.add(res);
            dataGroup2.removeWhere((tmp) => tmp.qr == qr);
            qty = _countBins(dataGroup1).toString();
          });
        },
      );
    } finally {
      if (mounted) {
        setState(() => _isScanning = false);
      }
    }
  }

  /// โหลดเฉพาะถังที่ลงแล้ว + รายการถังผูก รพ. — ไม่ดึงถังบนรถตอนเปิดหน้า
  Future<void> _loadHospitalDropPage() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      unawaited(
        GeoLocateServices().getUserLocation().then((gps) {
          if (mounted) setState(() => pos = gps);
        }).catchError((_) {}),
      );

      final value = await TankChangeService().getTankChange(
        widget.parameters.dtgroup,
        widget.parameters.groupid(),
        context,
        widget.parameters.id,
        transactionCarId: widget.parameters.carid,
        skipTruckBins: true,
      );
      if (!mounted) return;
      setState(() {
        dataGroup1 = value.group1;
        _assignedTanks = value.hospitalAssignedTanks;
        qty = _countBins(value.group1).toString();
      });
    } catch (onError) {
      appDebugLog('Change._loadHospitalDropPage: $onError');
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> getData() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _isScanning = false;
      dataGroup1 = <TankChangeModel>[];
      dataGroup2 = <TankChangeModel>[];
    });
    try {
      final p = await GeoLocateServices().getUserLocation();
      if (!mounted) return;
      pos = p;
      final value = await TankChangeService().getTankChange(
        widget.parameters.dtgroup,
        widget.parameters.groupid(),
        context,
        widget.parameters.id,
        transactionCarId: widget.parameters.carid,
      );
      if (!mounted) return;
      setState(() {
        dataGroup1 = value.group1;
        dataGroup2 = value.group2;
        qty = widget.parameters.dtgroup == 'hos'
            ? _countBins(value.group1).toString()
            : value.qtyscan;
      });
    } catch (onError) {
      appDebugLog('Change.getData: $onError');
      if (!mounted) return;
      await Services().alertOK(context, 'GPS Error!!!', 'GPS ผิดพลาด!!!');
      if (!mounted) return;
      Navigator.of(context).pop();
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _onDeleteDroppedTank(TankChangeModel tank) async {
    final confirmed = await Services().showDialogConfirm(
      context,
      'ลบถัง',
      'ยืนยันลบถัง「${tank.displayCode}」ออกจากรายการนี้?',
    );
    if (confirmed != true || !mounted) {
      return;
    }
    setState(() => _isScanning = true);
    try {
      final ok = await TankChangeService().removeHospitalDrop(
        context: context,
        tank: tank,
      );
      if (!mounted || !ok) {
        return;
      }
      setState(() {
        dataGroup1 = dataGroup1.where((t) => t.id != tank.id).toList();
        qty = _countBins(dataGroup1).toString();
      });
    } finally {
      if (mounted) {
        setState(() => _isScanning = false);
      }
    }
  }

  int _countBins(List<TankChangeModel> list) {
    return list.where((d) => d.id != '0' && d.id.isNotEmpty).length;
  }

  void _finishAndPop() {
    if (!mounted) return;
    if (widget.parameters.dtgroup == 'hos') {
      final dropped = _countBins(dataGroup1);
      final payload = <String, int>{'tankhos': dropped};
      if (hospitalHasQtyTarget(widget.parameters)) {
        final parsedQty = int.tryParse(qty) ?? 0;
        payload['qty'] = parsedQty >= dropped ? parsedQty : dropped;
      }
      Navigator.of(context).pop(payload);
      return;
    }
    Navigator.of(context).pop();
  }
}
