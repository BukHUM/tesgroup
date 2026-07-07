import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/collection/equipment_scan_alert.dart';
import 'package:flutterapp/services/equipment_operational_status_api.dart';
import 'package:flutterapp/hospitals/hospitals.controller.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/widgets/equipment_operational_status_sheet.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// สแกน QR อุปกรณ์ขึ้นรถหลังลูกค้ายืนยัน PIN (ขั้น 7 ใน flow รพ.)
class EquipmentOnTruckScanPage extends StatefulWidget {
  const EquipmentOnTruckScanPage({
    super.key,
    required this.parameters,
    required this.transactionId,
  });

  final HospitalsModel parameters;
  final int transactionId;

  @override
  State<EquipmentOnTruckScanPage> createState() =>
      _EquipmentOnTruckScanPageState();
}

class _EquipmentOnTruckScanPageState extends State<EquipmentOnTruckScanPage> {
  final CollectionFlowApi _api = CollectionFlowApi();
  bool _submitting = false;

  Future<void> _scan() async {
    if (_submitting) return;
    final qr = await HospitalService().scanQrCODE(context);
    if (!mounted || qr.trim().isEmpty) return;

    final status = await EquipmentOperationalStatusApi().fetch(context, qr.trim());
    if (!mounted) return;
    if (status != null) {
      final proceed = await showEquipmentOperationalStatusSheet(
        context,
        status,
        title: 'สถานะอุปกรณ์',
      );
      if (!proceed || !mounted) return;
    }

    setState(() => _submitting = true);
    try {
      final envelope = await _api.markEquipmentOnTruck(
        widget.transactionId,
        qrcode: qr.trim(),
      );
      if (!mounted) return;
      if (!envelope.success) {
        await EquipmentScanAlert.showFromApiBody(context, envelope.raw);
        return;
      }
      Navigator.of(context).pop(true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'สแกนอุปกรณ์ขึ้นรถ',
      onRefresh: () async => setState(() {}),
      body: TesScrollableForRefresh(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              widget.parameters.hospitalname,
              textAlign: TextAlign.center,
              style: AppTheme.prompt(fontSize: 15, color: AppTheme.primary600),
            ),
            const SizedBox(height: 16),
            Text(
              'สแกน QR อุปกรณ์ที่นำขึ้นรถก่อนเช็คเอาท์จากโรงพยาบาล',
              textAlign: TextAlign.center,
              style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray700),
            ),
            const SizedBox(height: 24),
            if (_submitting) const LinearProgressIndicator(),
            const SizedBox(height: 12),
            TesGradientActionButton(
              label: 'สแกน QR อุปกรณ์',
              gradientColors: AppGradients.homeMenuCheckIn,
              enabled: !_submitting,
              onPressed: _scan,
            ),
          ],
        ),
      ),
    );
  }
}
