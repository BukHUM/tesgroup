import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/hospital_proximity.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// ปุ่มในการ์ดรายการเก็บขน (เดินทาง / เช็คอิน / แผนที่ / ถัง / เก็บขน)
class HospitalCollectionDetailActions extends StatefulWidget {
  const HospitalCollectionDetailActions({
    super.key,
    required this.d,
    this.bypassProximity = false,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
  });

  final HospitalsModel d;
  final bool bypassProximity;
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

  Future<void> _refreshProximity() async {
    if (widget.bypassProximity) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = true;
        });
      }
      return;
    }
    if (widget.d.hasCheckedIn) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = false;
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

  void _onDepartPressed() {
    final tracking =
        DriverLocationTrackService.instance.isTrackingTransaction(widget.d.id);
    if (tracking || widget.d.hasDeparted) {
      unawaited(
        Services().alertOK(
          context,
          tracking
              ? 'ติดตามอยู่'
              : 'แจ้งการเดินไปยัง ${widget.d.hospitalname}',
          tracking
              ? 'กำลังส่งตำแหน่งสำหรับรายการนี้อยู่แล้ว'
              : 'แจ้งการเดินทางไปยังสถานที่นี้แล้ว',
        ),
      );
      return;
    }
    unawaited(widget.onStartDeparture());
  }

  void _onCheckInPressed() {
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
      return;
    }
    unawaited(widget.onCheckIn());
  }

  @override
  Widget build(BuildContext context) {
    final d = widget.d;
    final tracking =
        DriverLocationTrackService.instance.isTrackingTransaction(d.id);
    final canDepart = !d.hasCheckedIn;
    final canCheckIn = !d.hasCheckedIn;
    final canCheckOut = d.hasCheckedIn && !d.isCompleted;
    final departDone = d.hasDeparted || tracking;
    const rowHeight = 52.0;
    const rowFont = 12.0;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (canDepart || canCheckIn) ...[
          Row(
            children: [
              if (canDepart)
                Expanded(
                  child: TesGradientActionButton(
                    label: tracking
                        ? 'ส่งตำแหน่ง…'
                        : 'กำลังเดินทาง',
                    gradientColors: AppGradients.departure,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    enabled: !departDone,
                    onPressed: _onDepartPressed,
                  ),
                ),
              if (canDepart && canCheckIn) const SizedBox(width: AppTheme.gapSm),
              if (canCheckIn)
                Expanded(
                  child: TesGradientActionButton(
                    label: 'ถึงแล้ว',
                    gradientColors: AppGradients.arrived,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    enabled: _withinCheckInRadius && !_checkingProximity,
                    onPressed: _onCheckInPressed,
                  ),
                ),
              if (canCheckIn) const SizedBox(width: AppTheme.gapSm),
              if (canCheckIn)
                Expanded(
                  child: TesGradientActionButton(
                    label: 'แผนที่',
                    gradientColors: AppGradients.mapNav,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    onPressed: widget.onOpenMap,
                  ),
                ),
            ],
          ),
          const SizedBox(height: AppTheme.gapSm),
        ],
        if (canCheckOut) ...[
          TesGradientActionButton(
            label: 'เสร็จสิ้น — เช็คเอาท์',
            subtitle: 'แจ้ง LINE ประเมิน',
            gradientColors: AppGradients.checkout,
            onPressed: () => unawaited(widget.onCheckOut()),
          ),
          const SizedBox(height: AppTheme.gapSm),
        ],
        Row(
          children: [
            if (!canCheckIn)
              Expanded(
                child: TesGradientActionButton(
                  label: 'แผนที่',
                  gradientColors: AppGradients.mapNav,
                  height: rowHeight,
                  labelFontSize: rowFont,
                  onPressed: widget.onOpenMap,
                ),
              ),
            if (!canCheckIn) const SizedBox(width: AppTheme.gapSm),
            Expanded(
              child: TesGradientActionButton(
                label: 'นำถังลง',
                subtitle: '${d.tankhos}/${d.qty} ถัง',
                gradientColors: AppGradients.unload,
                height: rowHeight,
                labelFontSize: rowFont,
                onPressed: widget.onUnload,
              ),
            ),
            const SizedBox(width: AppTheme.gapSm),
            Expanded(
              child: TesGradientActionButton(
                label: 'เก็บขน',
                subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
                gradientColors: AppGradients.factory,
                height: rowHeight,
                labelFontSize: rowFont,
                onPressed: widget.onCollect,
              ),
            ),
          ],
        ),
      ],
    );
  }
}
