import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.controller.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/debug/debug_log_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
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
  bool _isLoading = true;
  bool _isScanning = false;

  String titleAppbar = 'ลงถัง(???)';
  String titleBody = '???';
  Position? pos;
  String qty = '0';

  @override
  void initState() {
    super.initState();
    Future.delayed(const Duration(milliseconds: 10), getData);
    
    if(widget.parameters.dtgroup=='hos'){titleAppbar='โรงพยาบาล';titleBody=widget.parameters.hospitalname;}
    if(widget.parameters.dtgroup=='fac'){titleAppbar='โรงกำจัด';titleBody=widget.parameters.factoryname;}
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
      title: widget.parameters.dtgroup == 'hos'
          ? 'สแกนถังลงโรงพยาบาล'
          : 'ลงถังไว้$titleAppbar',
      body: ListView(
        children: <Widget>[
          if (_isLoading || _isScanning) _statusBanner(),
          GestureDetector(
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
          ),
          const SizedBox(height: 8.0),
          if (widget.parameters.dtgroup == 'hos')
            dataTableGroup(
              dataGroup1,
              AppTheme.primary600,
              AppTheme.primary500,
              fullWidth: true,
            )
          else ...<Widget>[
            Row(
              children: <Widget>[
                Expanded(
                  child: Center(
                    child: Text('รายการถังใน$titleAppbar', style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray700)),
                  ),
                ),
                Expanded(
                  child: Center(
                    child: Text('รายการถังในรถ TES.', style: AppTheme.prompt(fontSize: 11, color: AppTheme.primary600)),
                  ),
                ),
              ],
            ),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Expanded(
                  child: dataTableGroup(
                    dataGroup1,
                    AppTheme.gray700,
                    AppTheme.gray600,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: dataTableGroup(
                    dataGroup2,
                    AppTheme.primary600,
                    AppTheme.primary500,
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
      bottomNavigationBar: TesBottomBar(
        child: Row(children: <Widget>[
        Expanded(child: 
          btnScanQrToHospital(),
        ),
      ],),),
    ),
    );
  }


  Widget dataTableGroup(
    List<TankChangeModel> dataGroup1,
    Color headColor,
    Color dataColor, {
    bool fullWidth = false,
  }) {
    int i = 1;
    List<TankChangeModel> dataGroup = <TankChangeModel>[];
    for (var item in dataGroup1) {
      item.no = i.toString();
      if(item.id!="0"){dataGroup.add(item);i++;}
    }
    
      // if(dataGroup.length<=0){
      //   TankChangeModel empty = new TankChangeModel();
      //   empty.qr = '';
      //   empty.tankid = '';
      //   empty.tankweight = '';
      //   dataGroup.add(empty);
      //   dataGroup.add(empty);
      //   dataGroup.add(empty);
      // }

    return Container(
      padding: const EdgeInsets.fromLTRB(8, 5, 8, 0),
      width: fullWidth
          ? MediaQuery.of(context).size.width - 16
          : (MediaQuery.of(context).size.width - 40) / 2,
      child: DataTable(
        //columnSpacing: 0.0,
        horizontalMargin: 0.0,
        headingRowHeight: 28.0,
        dataRowMinHeight: 28,
        dataRowMaxHeight: 28,
        columnSpacing: 0,
        columns: [
          DataColumn(
            label: Text('คิวอาร์โค้ด', style: AppTheme.prompt(color: headColor, fontSize: 11)),
            numeric: false,
          ),
          DataColumn(
            label: Text('นน.ถัง(กก.)', style: AppTheme.prompt(color: headColor, fontSize: 11)),
            numeric: true,
          ),
        ],
        rows: dataGroup
            .map(
              (data) => DataRow(
                cells: [
                  DataCell(
                      Container(
                        // color: Colors.red,
                        alignment: Alignment.centerLeft,
                        // width: 125.0,
                        child: Text(
                          (data.id=="0"?'(?)   ':'${data.no}.  ') + data.qr,style: AppTheme.prompt(color: dataColor,fontSize: 11.0),
                        ),
                      ), onTap: () {
                    appDebugLog('Selected ${data.qr}');
                  }),
                  DataCell(
                      Container(
                        // color: Colors.red,
                        alignment: Alignment.centerRight,
                        // width: 60.0,
                        child: Text(
                          data.tankweight,style: AppTheme.prompt(color: dataColor,fontSize: 11.0),
                        ),
                      ), onTap: () {
                    appDebugLog('Selected ${data.tankweight}');
                  }),
                ],
              ),
            )
            .toList(),
      ),
    );
  }

  Widget btnScanQrToHospital() {
    final droppedCount = _countBins(dataGroup1);
    return TesGradientActionButton(
      label: widget.parameters.dtgroup == 'hos'
          ? 'สแกนถังลงไว้โรงพยาบาล ($droppedCount ถัง)'
          : 'ลงถังไว้ $titleAppbar',
      height: 50,
      gradientColors: const [Color(0xFFF57F17), Color(0xFFFDD835)],
      enabled: !_isScanning,
      onPressed: () => unawaited(_onScanTank()),
    );
  }
  
  Widget _statusBanner() {
    final text = _isScanning ? 'กำลังบันทึกถัง…' : 'กำลังโหลดรายการถัง…';
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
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
      final res = await TankChangeService().scanQr(
        context,
        'hos_fac',
        widget.parameters,
        dataGroup2,
        gps,
      );
      if (!mounted || res == null) return;

      final qr = res.qr;
      final tmpDataGroup = dataGroup2.where((tmp) => tmp.qr != qr).toList();
      setState(() {
        dataGroup1.add(res);
        dataGroup2 = tmpDataGroup;
        qty = _countBins(dataGroup1).toString();
      });
    } finally {
      if (mounted) {
        setState(() => _isScanning = false);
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
