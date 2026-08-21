import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_cancel_reason_sheet.dart';
import 'package:flutterapp/collection/collection_cancel_request.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_state.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/hospital_proximity.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_button.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';

/// ปุ่มในการ์ดรายการเก็บขน — สเปก [docs/MOBILE_HOSPITAL_CARD_ACTIONS.md]
class HospitalCollectionDetailActions extends StatefulWidget {
  const HospitalCollectionDetailActions({
    super.key,
    required this.d,
    this.bypassProximity = false,
    this.readOnlyMonitor = false,
    this.allowFinishedReview = false,
    this.activeDepartureTransactionId,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
    required this.onReprint,
    this.onCancelStateChanged,
  });

  final HospitalsModel d;
  final bool bypassProximity;
  final bool readOnlyMonitor;
  final bool allowFinishedReview;
  final String? activeDepartureTransactionId;
  final Future<void> Function() onStartDeparture;
  final Future<void> Function() onCheckIn;
  final Future<void> Function() onCheckOut;
  final VoidCallback onOpenMap;
  final VoidCallback onUnload;
  final VoidCallback onCollect;
  final Future<void> Function() onReprint;
  final VoidCallback? onCancelStateChanged;

  @override
  State<HospitalCollectionDetailActions> createState() =>
      _HospitalCollectionDetailActionsState();
}

class _HospitalCollectionDetailActionsState
    extends State<HospitalCollectionDetailActions> {
  Timer? _proximityTimer;
  bool _checkingProximity = true;
  bool _withinCheckInRadius = false;
  double? _distanceKm;

  @override
  void initState() {
    super.initState();
    _syncProximityTimer();
    unawaited(_refreshProximity());
  }

  @override
  void dispose() {
    _proximityTimer?.cancel();
    super.dispose();
  }

  @override
  void didUpdateWidget(HospitalCollectionDetailActions oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.d.id != widget.d.id ||
        oldWidget.d.status != widget.d.status ||
        oldWidget.d.checkedInAt != widget.d.checkedInAt ||
        oldWidget.bypassProximity != widget.bypassProximity) {
      _syncProximityTimer();
      unawaited(_refreshProximity());
    }
  }

  bool get _needsProximityPolling {
    if (widget.bypassProximity) return false;
    return phaseFor(widget.d) == HospitalCardActionPhase.enRoute;
  }

  void _syncProximityTimer() {
    if (_needsProximityPolling) {
      _proximityTimer ??= Timer.periodic(
        const Duration(seconds: 15),
        (_) => unawaited(_refreshProximity()),
      );
      return;
    }
    _proximityTimer?.cancel();
    _proximityTimer = null;
  }

  Future<void> _refreshProximity() async {
    final phase = phaseFor(widget.d);
    if (phase != HospitalCardActionPhase.enRoute) {
      _proximityTimer?.cancel();
      _proximityTimer = null;
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = false;
          _distanceKm = null;
        });
      }
      return;
    }

    if (widget.bypassProximity) {
      _proximityTimer?.cancel();
      _proximityTimer = null;
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = true;
        });
      }
      return;
    }

    _syncProximityTimer();

    final result = await HospitalProximity.checkWithinKm(
      hosLat: widget.d.hosptlat,
      hosLng: widget.d.hostlong,
    );
    if (!mounted) return;
    setState(() {
      _checkingProximity = false;
      _withinCheckInRadius = result.within;
      _distanceKm = result.distanceKm;
    });
  }

  HospitalCollectionActionUi get _ui => buildHospitalCollectionActionUi(
        d: widget.d,
        activeDepartureTransactionId: widget.activeDepartureTransactionId,
        withinCheckInRadius: _withinCheckInRadius,
        checkingProximity: _checkingProximity,
        bypassProximity: widget.bypassProximity,
        readOnlyMonitor: widget.readOnlyMonitor,
        allowFinishedReview: widget.allowFinishedReview,
        departureAllowed: MobileAppPolicy.canStartDeparture(null),
        departureMissingSubtitle: MobileAppPolicy.departureMissingButtonSubtitle(),
      );

  void _onDepartPressed() {
    final ui = _ui;
    if (!ui.enableDepart) {
      final departBlock = MobileAppPolicy.departureBlockMessage(null);
      if (departBlock != null) {
        unawaited(
          Services().alertOK(
            context,
            'ไม่สามารถเริ่มเดินทาง',
            departBlock,
          ),
        );
        return;
      }
      if (widget.activeDepartureTransactionId != null &&
          widget.activeDepartureTransactionId != widget.d.id) {
        unawaited(
          Services().alertOK(
            context,
            'ไม่สามารถเริ่มเดินทาง',
            'มีรายการอื่นกำลังดำเนินการอยู่ — เช็คเอาท์ที่โรงพยาบาลนั้นก่อน',
          ),
        );
        return;
      }
      if (widget.d.hasDeparted ||
          DriverLocationTrackService.instance
              .isTrackingTransaction(widget.d.id)) {
        unawaited(
          Services().alertOK(
            context,
            'ติดตามอยู่',
            'กำลังส่งตำแหน่งสำหรับรายการนี้อยู่แล้ว',
          ),
        );
      }
      return;
    }
    unawaited(widget.onStartDeparture());
  }

  void _onWorkBlocked(String title) {
    final hint = _ui.workBlockedHint;
    if (hint == null || hint.isEmpty) {
      return;
    }
    unawaited(Services().alertOK(context, title, hint));
  }

  void _onUnloadPressed() {
    if (!_ui.enableUnload) {
      _onWorkBlocked('ยังนำถังลงไม่ได้');
      return;
    }
    widget.onUnload();
  }

  void _onCollectPressed() {
    if (!_ui.enableCollect) {
      _onWorkBlocked('ยังเก็บขนไม่ได้');
      return;
    }
    widget.onCollect();
  }

  void _onCheckInPressed() {
    if (!_ui.enableCheckIn) {
      if (!widget.bypassProximity && !_withinCheckInRadius) {
        final msg = HospitalProximityResult(
          within: false,
          distanceKm: _distanceKm,
          errorMessage: _checkingProximity
              ? 'กำลังตรวจสอบตำแหน่ง…'
              : null,
        ).userMessage;
        unawaited(Services().alertOK(context, 'ไม่สามารถเช็คอินได้', msg));
        if (!_checkingProximity) {
          unawaited(_refreshProximity());
        }
      }
      return;
    }
    unawaited(widget.onCheckIn());
  }

  void _onCheckOutPressed() {
    if (!_ui.enableCheckOut) {
      unawaited(
        Services().alertOK(
          context,
          'ยังเช็คเอาท์ไม่ได้',
          _ui.checkOutSubtitle ?? 'ทำเก็บขนให้ครบก่อน',
        ),
      );
      return;
    }
    unawaited(widget.onCheckOut());
  }

  Future<void> _onCancelPressed() async {
    final picked = await showCollectionCancelReasonSheet(context);
    if (picked == null || !mounted) return;
    final txId = int.tryParse(widget.d.id) ?? 0;
    if (txId < 1) return;
    final result = await CollectionCancelApi().submit(
      transactionId: txId,
      reasonCode: picked.code,
      reasonNote: picked.note,
    );
    if (!mounted) return;
    await Services().alertOK(
      context,
      result.ok ? 'ส่งคำขอแล้ว' : 'ส่งคำขอไม่สำเร็จ',
      result.message,
    );
    if (result.ok) {
      widget.d.cancelRequest = result.request ??
          CollectionCancelRequestInfo(
            id: result.request?.id ?? 0,
            status: 'pending',
            reasonCode: picked.code,
          );
      widget.onCancelStateChanged?.call();
      if (mounted) setState(() {});
    }
  }

  @override
  Widget build(BuildContext context) {
    final ui = _ui;
    if (!ui.hasAnyAction) {
      return const SizedBox.shrink();
    }

    final d = widget.d;

    final topRow = <Widget>[];
    if (ui.showDepart) {
      topRow.add(
        Expanded(
          child: HospitalCollectionActionButton(
            label: ui.departLabel ?? 'กำลังเดินทาง',
            subtitle: ui.departSubtitle,
            icon: HospitalCollectionActionIcons.depart,
            gradientColors: AppGradients.departure,
            enabled: ui.enableDepart,
            onPressed: _onDepartPressed,
            onDisabledTap: _onDepartPressed,
          ),
        ),
      );
    }
    if (ui.showCheckIn) {
      if (topRow.isNotEmpty) {
        topRow.add(const SizedBox(width: AppTheme.gapSm));
      }
      topRow.add(
        Expanded(
          child: HospitalCollectionActionButton(
            label: 'เช็คอิน',
            icon: HospitalCollectionActionIcons.checkIn,
            gradientColors: AppGradients.arrived,
            enabled: ui.enableCheckIn,
            onPressed: _onCheckInPressed,
          ),
        ),
      );
    }
    if (ui.showMap) {
      if (topRow.isNotEmpty) {
        topRow.add(const SizedBox(width: AppTheme.gapSm));
      }
      topRow.add(
        Expanded(
          child: HospitalCollectionActionButton(
            label: 'แผนที่',
            icon: HospitalCollectionActionIcons.map,
            gradientColors: AppGradients.mapNav,
            enabled: ui.enableMap,
            onPressed: widget.onOpenMap,
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (topRow.isNotEmpty) ...[
          Row(children: topRow),
          const SizedBox(height: AppTheme.gapSm),
        ],
        if (ui.showCheckOut) ...[
          HospitalCollectionActionButton(
            label: 'เสร็จสิ้น — เช็คเอาท์',
            subtitle: ui.checkOutSubtitle,
            icon: HospitalCollectionActionIcons.checkOut,
            gradientColors: AppGradients.checkout,
            enabled: ui.enableCheckOut,
            dense: true,
            onPressed: _onCheckOutPressed,
          ),
          if (ui.showUnload || ui.showCollect || ui.showReprint)
            const SizedBox(height: AppTheme.gapSm),
        ],
        if (ui.showUnload || ui.showCollect)
          Row(
            children: [
              if (ui.showUnload)
                Expanded(
                  child: HospitalCollectionActionButton(
                    label: 'นำถังลง',
                    subtitle: ui.enableUnload
                        ? '${hospitalTankCountLabel(d)} ถัง'
                        : ui.workBlockedHint,
                    icon: HospitalCollectionActionIcons.unload,
                    gradientColors: AppGradients.unload,
                    enabled: ui.enableUnload,
                    onPressed: _onUnloadPressed,
                    onDisabledTap: _onUnloadPressed,
                  ),
                ),
              if (ui.showUnload && ui.showCollect)
                const SizedBox(width: AppTheme.gapSm),
              if (ui.showCollect)
                Expanded(
                  child: HospitalCollectionActionButton(
                    label: ui.collectLabel ?? 'เก็บขน',
                    subtitle: ui.enableCollect
                        ? (ui.collectSubtitle ??
                            (ui.showCheckOut
                                ? 'ทำต่อ / ลงชื่อ'
                                : '${Services().fnnum(d.sumwg, 2)} กก'))
                        : ui.workBlockedHint,
                    icon: HospitalCollectionActionIcons.collect,
                    gradientColors: AppGradients.factory,
                    enabled: ui.enableCollect,
                    onPressed: _onCollectPressed,
                    onDisabledTap: _onCollectPressed,
                  ),
                ),
            ],
          ),
        if (ui.showReprint) ...[
          if (ui.showUnload || ui.showCollect)
            const SizedBox(height: AppTheme.gapSm),
          HospitalCollectionActionButton(
            label: 'พิมพ์สลิปซ้ำ',
            subtitle: 'ใบเสร็จ Bluetooth / แชร์ PDF',
            icon: HospitalCollectionActionIcons.reprint,
            gradientColors: AppGradients.scanQr,
            enabled: ui.enableReprint,
            dense: true,
            onPressed: () => unawaited(widget.onReprint()),
          ),
        ],
        if (ui.cancelPending) ...[
          const SizedBox(height: AppTheme.gapSm),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: const Color(0xFFFFEBEE),
              borderRadius: BorderRadius.circular(AppTheme.radiusSm),
              border: Border.all(color: const Color(0xFFEF9A9A)),
            ),
            child: Text(
              'รอฝ่ายปฏิบัติการโรงอนุมัติยกเลิก'
              '${widget.d.cancelRequest?.reasonLabel.isNotEmpty == true ? ' — ${widget.d.cancelRequest!.reasonLabel}' : ''}',
              style: AppTheme.prompt(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: const Color(0xFFB71C1C),
              ),
            ),
          ),
        ],
        if (widget.d.cancelRequest?.isRejected == true &&
            !ui.cancelPending) ...[
          const SizedBox(height: AppTheme.gapSm),
          Text(
            'คำขอยกเลิกถูกปฏิเสธ'
            '${widget.d.cancelRequest!.rejectReason.isNotEmpty ? ': ${widget.d.cancelRequest!.rejectReason}' : ''}',
            style: AppTheme.prompt(
              fontSize: 12,
              color: const Color(0xFFC62828),
            ),
          ),
        ],
        if (ui.showCancelRequest) ...[
          const SizedBox(height: AppTheme.gapSm),
          OutlinedButton.icon(
            onPressed: ui.enableCancelRequest
                ? () => unawaited(_onCancelPressed())
                : null,
            icon: const Icon(Icons.cancel_outlined, size: 18),
            label: Text(
              'ขอยกเลิก',
              style: AppTheme.prompt(
                fontSize: 14,
                fontWeight: FontWeight.w700,
              ),
            ),
            style: OutlinedButton.styleFrom(
              foregroundColor: const Color(0xFFC62828),
              side: const BorderSide(color: Color(0xFFEF9A9A)),
              padding: const EdgeInsets.symmetric(vertical: 10),
            ),
          ),
        ],
      ],
    );
  }
}
