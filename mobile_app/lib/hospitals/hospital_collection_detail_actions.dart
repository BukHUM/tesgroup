import 'dart:async';

import 'package:flutter/material.dart';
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
    this.activeDepartureTransactionId,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
  });

  final HospitalsModel d;
  final bool bypassProximity;
  final String? activeDepartureTransactionId;
  final Future<void> Function() onStartDeparture;
  final Future<void> Function() onCheckIn;
  final Future<void> Function() onCheckOut;
  final VoidCallback onOpenMap;
  final VoidCallback onUnload;
  final VoidCallback onCollect;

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
    _refreshProximity();
    _proximityTimer = Timer.periodic(
      const Duration(seconds: 15),
      (_) => _refreshProximity(),
    );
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
        oldWidget.d.checkedInAt != widget.d.checkedInAt) {
      _refreshProximity();
    }
  }

  Future<void> _refreshProximity() async {
    final phase = phaseFor(widget.d);
    if (phase != HospitalCardActionPhase.enRoute) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = false;
        });
      }
      return;
    }

    if (widget.bypassProximity) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = true;
        });
      }
      return;
    }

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
        departureAllowed: MobileAppPolicy.canStartDeparture(null),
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
            icon: HospitalCollectionActionIcons.depart,
            gradientColors: AppGradients.departure,
            enabled: ui.enableDepart,
            onPressed: _onDepartPressed,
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
          const SizedBox(height: AppTheme.gapSm),
        ],
        Row(
          children: [
            Expanded(
              child: HospitalCollectionActionButton(
                label: 'นำถังลง',
                subtitle: '${hospitalTankCountLabel(d)} ถัง',
                icon: HospitalCollectionActionIcons.unload,
                gradientColors: AppGradients.unload,
                enabled: ui.enableUnload,
                onPressed: widget.onUnload,
              ),
            ),
            const SizedBox(width: AppTheme.gapSm),
            Expanded(
              child: HospitalCollectionActionButton(
                label: 'เก็บขน',
                subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
                icon: HospitalCollectionActionIcons.collect,
                gradientColors: AppGradients.factory,
                enabled: ui.enableCollect,
                onPressed: widget.onCollect,
              ),
            ),
          ],
        ),
      ],
    );
  }
}
