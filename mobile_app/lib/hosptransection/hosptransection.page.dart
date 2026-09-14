import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.controller.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/collection/collection_photo_capture.dart';
import 'package:flutterapp/collection/sign_confirm_flow.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hospital_collect_page_result.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hospital_personnel_strip.dart';
import 'package:flutterapp/hosptransection/hospital_work_stepper.dart';
import 'package:flutterapp/hosptransection/hosptransection_actions.dart';
import 'package:flutterapp/hosptransection/hosptransection_session.dart';
import 'package:flutterapp/hosptransection/hosptransection_speed_dial.dart';
import 'package:flutterapp/hosptransection/hosptransection_summary_header.dart';
import 'package:flutterapp/hosptransection/hosptransection_weight_table.dart';
import 'package:flutterapp/hosptransection/hosptransection_work_bottom_state.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/hosptransection/weigh_flow_log.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/theme/app_theme.dart';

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
  final CollectionFlowApi _flowApi = CollectionFlowApi();
  final SignConfirmFlow _signFlow = SignConfirmFlow();
  bool _photoUploading = false;

  late final HosptransectionActions _actions;
  late final HospitalsModel _parameters;

  @override
  void initState() {
    super.initState();
    _parameters = widget.parameters;
    _session.resultTransectionEMP = widget.resultTransectionEMP;
    _actions = HosptransectionActions(
      context: context,
      parameters: _parameters,
      session: _session,
      scanQrBin: _scanQrBin,
      onChanged: () => setState(() {}),
      isMounted: () => mounted,
    );
    if (MobileAppPolicy.useSimulatedGpsLocation()) {
      _session.posGPS = GeoLocateServices.demoBangkokPosition();
    } else {
      GeoLocateServices().resolveUserLocation().then((gps) {
        if (!mounted) return;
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
    }
    Future.delayed(const Duration(milliseconds: 10), _bootstrap);
  }

  Future<void> _bootstrap() async {
    _scanQrBin.initStateBluetooth(context);
    await _reloadList();
    await _syncTankUnloadCounts();
    await _refreshConfirmationStatus();
  }

  /// อัปเดต นำถังลง x/y จาก API (ไม่ใช้แค่ค่าตอนเปิดหน้าจากการ์ด)
  Future<void> _syncTankUnloadCounts() async {
    try {
      final value = await TankChangeService().getTankChange(
        _parameters.dtgroup,
        _parameters.groupid(),
        context,
        _parameters.id,
        transactionCarId: _parameters.carid,
      );
      if (!mounted) return;
      final dropped = _countUnloadBins(value.group1);
      setState(() {
        _parameters.tankhos = dropped.toString();
      });
    } catch (_) {}
  }

  int _countUnloadBins(List<TankChangeModel> list) {
    return list.where((d) => d.id != '0' && d.id.isNotEmpty).length;
  }

  Future<void> _refreshConfirmationStatus() async {
    final txnId = int.tryParse(_parameters.id) ?? 0;
    if (txnId <= 0) return;
    try {
      final envelope = await _flowApi.fetchStatus(txnId);
      final data = envelope.data;
      if (data is Map) {
        setState(() {
          _session.resultTransectionEMP.photosComplete =
              _readBoolFlag(data['photos_complete']);
          _session.resultTransectionEMP.photoCount =
              int.tryParse('${data['photo_count']}') ??
                  _session.resultTransectionEMP.photoCount;
          final maxParsed = int.tryParse('${data['photos_max']}');
          if (maxParsed != null && maxParsed > 0) {
            _session.resultTransectionEMP.photosMax = maxParsed;
          }
          _session.resultTransectionEMP.customerConfirmed =
              _readBoolFlag(data['confirmed']);
          _session.resultTransectionEMP.portalDeferred =
              _readBoolFlag(data['portal_deferred']);
          _session.resultTransectionEMP.canDeferPortal =
              _readBoolFlag(data['can_defer_portal']);
          _session.resultTransectionEMP.equipmentOnTruck =
              _readBoolFlag(data['equipment_on_truck']);
        });
      }
    } catch (_) {}
  }

  static bool _readBoolFlag(dynamic value) {
    if (value == true || value == 1) return true;
    final s = value?.toString().trim().toLowerCase() ?? '';
    return s == '1' || s == 'true' || s == 'yes';
  }

  Future<void> _reloadEmpEnvelope() async {
    final emp = EmpSacnController();
    final res = await emp.getData(_parameters.id, context);
    if (!mounted) return;
    setState(() {
      _session.resultTransectionEMP = res;
    });
  }

  Future<void> _reloadList() async {
    if (!mounted) return;
    setState(() => _session.isLoading = true);
    final shouldPop = await _actions.loadList();
    if (!mounted) return;
    if (shouldPop) {
      Navigator.of(context).pop(_buildCollectResult());
      return;
    }
    setState(() => _session.isLoading = false);
    await _reloadEmpEnvelope();
  }

  bool _validateTankCarForSign(BuildContext context) {
    if (_session.datas.isEmpty) {
      Services().flushBarAlert(
        context,
        'ผิดพลาด!!!',
        'ไม่พบน้ำหนักมูลฝอยในรายการ — ชั่งน้ำหนักก่อน',
        10,
        true,
      );
      return false;
    }
    return true;
  }

  Future<void> _openPhotos() async {
    if (_photoUploading) return;
    if (!_workBottomState.canPhotos) {
      await _showWorkflowBlocked(_workBottomState.photosSubtitle);
      return;
    }
    final isBag =
        TransactionCollectionMode.isBagOnly(_parameters.tankcar);
    if (!isBag && !_validateTankCarForSign(context)) return;
    final txnId = int.tryParse(_parameters.id) ?? 0;
    if (txnId <= 0) return;

    final saved = await CollectionPhotoCapture.captureAndUpload(
      context,
      transactionId: txnId,
      api: _flowApi,
      cachedGps: _session.posGPS,
      onUploadPhaseStarted: () {
        if (!mounted) return;
        setState(() => _photoUploading = true);
      },
      onUploadPhaseEnded: () {
        if (!mounted) return;
        setState(() => _photoUploading = false);
      },
    );
    if (!mounted) return;
    if (saved) {
      Services().flushBarAlert(
        context,
        'บันทึกรูป',
        'อัปโหลดรูปหลักฐานแล้ว',
        4,
        false,
      );
    }
    await _refreshConfirmationStatus();
  }

  Future<void> _openCustomerConfirm() async {
    if (!_workBottomState.canPin) {
      await _showWorkflowBlocked(_workBottomState.pinSubtitle);
      return;
    }
    if (!_validateTankCarForSign(context)) return;
    final txnId = int.tryParse(_parameters.id) ?? 0;
    if (txnId <= 0) return;
    if (!_session.resultTransectionEMP.photosComplete) {
      await Services().alertOK(
        context,
        'ถ่ายรูปก่อน',
        'ต้องถ่ายรูปหลักฐานก่อนยืนยันลูกค้า',
      );
      return;
    }
    final ok = await _signFlow.openCustomerConfirm(
      context,
      parameters: _parameters,
      transactionId: txnId,
      emp: _session.resultTransectionEMP,
    );
    if (!mounted) return;
    final photosWereComplete = _session.resultTransectionEMP.photosComplete;
    // emp reload อาจทับ flags — ให้ customer-confirm/status เป็นตัวชี้ขาดทีหลังสุด
    await _reloadEmpEnvelope();
    await _refreshConfirmationStatus();
    if (!mounted) return;
    if (ok &&
        photosWereComplete &&
        !_session.resultTransectionEMP.photosComplete) {
      setState(() {
        _session.resultTransectionEMP.photosComplete = true;
      });
    }
  }

  Future<void> _openTesSign() async {
    if (!_workBottomState.canTesSign) {
      await _showWorkflowBlocked(_workBottomState.tesSubtitle);
      return;
    }
    if (!_validateTankCarForSign(context)) return;
    final ok = await _signFlow.openTesConfirm(
      context,
      parameters: _parameters,
      emp: _session.resultTransectionEMP,
    );
    if (!mounted || !ok) return;
    await _reloadEmpEnvelope();
    final emp = _session.resultTransectionEMP;
    setState(() {
      _session.sign = MobileSignModePolicy.tesStepComplete(emp) ? 2 : _session.sign;
    });
    await _reloadList();
  }

  Future<void> _openWeigh() async {
    final bottom = _workBottomState;
    weighFlowLog(
      'tap_weigh_button',
      'canWeigh=${bottom.canWeigh} sign=${_session.sign} gps=${_session.posGPS != null}',
    );

    if (!bottom.canWeigh) {
      await _showWorkflowBlocked('ลงลายเซ็นต์แล้ว — ไม่สามารถชั่งเพิ่มได้');
      return;
    }

    await _actions.openScanQr();
  }

  HosptransectionWorkBottomState get _workBottomState =>
      HosptransectionWorkBottomState(
        weighedTankCount: _session.datas.length,
        emp: _session.resultTransectionEMP,
        signCount: _session.sign,
        isBagOnly: TransactionCollectionMode.isBagOnly(_parameters.tankcar),
      );

  /// ส่งกลับหน้ารายการ — รวม checkout_ready ให้ปุ่มเช็คเอาท์ขึ้นทันที
  HospitalCollectPageResult _buildCollectResult() {
    final bottom = _workBottomState;
    var sumWg = 0.0;
    for (final row in _session.datas) {
      sumWg += double.tryParse(row.wasteweight) ?? 0;
    }
    final ready = bottom.readyForCheckout;
    return HospitalCollectPageResult(
      rows: List<HospTransectionModel>.from(_session.datas),
      checkoutReady: ready,
      sumWg: sumWg.toStringAsFixed(2),
    );
  }

  Future<void> _showWorkflowBlocked(String hint) async {
    if (!mounted) return;
    final message = hint == 'ถัดไป'
        ? 'ทำขั้นก่อนหน้าให้เสร็จก่อน'
        : 'ต้อง$hint';
    await Services().alertOK(context, 'ยังทำขั้นนี้ไม่ได้', message);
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
    final bottom = _workBottomState;
    final isBag = TransactionCollectionMode.isBagOnly(_parameters.tankcar);
    final countStats = isBag
        ? '${Services().fnnum(_session.datas.length, 0)} รายการ'
        : '${Services().fnnum(_session.datas.length, 0)} ถัง';
    final weightStats =
        'นน. ${Services().fnnum(_session.totalWasteWeight, 2)} กก.';

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(_buildCollectResult());
      },
      child: TesScreenScaffold(
        title: 'งานที่ รพ. — ชั่งน้ำหนัก',
        onRefresh: () async {
          await _reloadList();
          await _syncTankUnloadCounts();
          await _refreshConfirmationStatus();
        },
        body: ListView(
          controller: scrollController,
          physics: tesRefreshScrollPhysics,
          padding: const EdgeInsets.fromLTRB(0, 8, 0, 120),
          children: <Widget>[
            if (_session.isLoading)
              const InlineLoadingBanner(message: 'กำลังโหลดรายการ…'),
            if (_session.isSavingNoData)
              const InlineLoadingBanner(message: 'กำลังบันทึก…'),
            if (_photoUploading)
              const InlineLoadingBanner(message: 'กำลังอัปโหลดรูป…'),
            HospitalPersonnelStrip(emp: _session.resultTransectionEMP),
            const SizedBox(height: 8),
            HospitalWorkStepper(
              parameters: _parameters,
              emp: _session.resultTransectionEMP,
              weighedTankCount: _session.datas.length,
            ),
            const SizedBox(height: 12),
            Column(
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                HosptransectionSummaryHeader(
                  hospitalName: _parameters.hospitalname,
                  totalWasteWeight: _session.totalWasteWeight,
                  totalTankWeight: _session.totalTankWeight,
                ),
                HosptransectionWeightTable(
                  parameters: _parameters,
                  datas: _session.datas,
                  onDelete: _actions.deleteTransection,
                  onChangeTankToCar: _actions.changeTankToCar,
                ),
              ],
            ),
            const SizedBox(height: 12),
          ],
        ),
        floatingActionButton: _session.sign >= 2
            ? HosptransectionSpeedDial(
                signCount: _session.sign,
                onPrintDocuments: _actions.openPrintDocuments,
              )
            : null,
        bottomNavigationBar: TesBottomBar(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  Expanded(
                    child: TesGradientActionButton(
                      height: 44,
                      label: _photoUploading ? 'กำลังอัปโหลด…' : 'ถ่ายรูป',
                      subtitle: _photoUploading
                          ? 'กรุณารอสักครู่'
                          : bottom.photosSubtitle,
                      enabled: bottom.canPhotos && !_photoUploading,
                      gradientColors: bottom.hasWeighed
                          ? AppGradients.hospital
                          : AppGradients.homeMenuHospital,
                      onPressed: () => unawaited(_openPhotos()),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: TesGradientActionButton(
                      height: 44,
                      label: bottom.pinLabel,
                      subtitle: bottom.pinSubtitle,
                      enabled: bottom.canPin,
                      gradientColors: AppGradients.arrived,
                      onPressed: () => unawaited(_openCustomerConfirm()),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: TesGradientActionButton(
                      height: 44,
                      label: bottom.tesLabel,
                      subtitle: bottom.tesSubtitle,
                      enabled: bottom.canTesSign,
                      gradientColors: const [
                        Color(0xFF2962FF),
                        Color(0xFF64B5F6),
                      ],
                      onPressed: () => unawaited(_openTesSign()),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              TesGradientActionButton(
                height: 52,
                label: bottom.weighLabel,
                subtitle: bottom.weighSubtitle(countStats, weightStats),
                enabled: true,
                gradientColors: bottom.canWeigh
                    ? AppGradients.hospital
                    : const [AppTheme.gray400, AppTheme.gray500],
                onPressed: () => unawaited(_openWeigh()),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
