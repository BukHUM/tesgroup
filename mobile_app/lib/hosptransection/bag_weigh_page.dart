import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth_services.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_actions.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_live_screen.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// Bag-only weigh — จำนวนถุง + ชั่งน้ำหนักบนเครื่องชั่ง Bluetooth (ไม่สแกน QR)
class BagWeighPage extends StatefulWidget {
  const BagWeighPage({
    super.key,
    required this.parameters,
    required this.btServices,
    required this.scaleSession,
    this.defaultBagCount,
  });

  final HospitalsModel parameters;
  final BluetoothServices btServices;
  final ScaleWeighSession scaleSession;
  final int? defaultBagCount;

  @override
  State<BagWeighPage> createState() => _BagWeighPageState();
}

class _BagWeighPageState extends State<BagWeighPage> {
  final _bagCountCtrl = TextEditingController();
  final _flowApi = CollectionFlowApi();
  bool _saving = false;
  String? _confirmedWeightKg;

  @override
  void initState() {
    super.initState();
    final defaultCount = widget.defaultBagCount ??
        int.tryParse(widget.parameters.transactionQty.trim()) ??
        int.tryParse(widget.parameters.qty.trim()) ??
        1;
    _bagCountCtrl.text = defaultCount > 0 ? '$defaultCount' : '1';
  }

  @override
  void dispose() {
    _bagCountCtrl.dispose();
    super.dispose();
  }

  int get _bagCount => int.tryParse(_bagCountCtrl.text.trim()) ?? 0;

  Future<void> _openScaleWeigh() async {
    final bagCount = _bagCount;
    if (bagCount < 1) {
      await Services().alertOK(context, 'จำนวนถุง', 'กรุณาระบุจำนวนถุงอย่างน้อย 1');
      return;
    }

    final session = widget.scaleSession;
    final weight = await showWeighLiveScreen(
      context,
      qrCode: '× $bagCount ถุง',
      btServices: widget.btServices,
      useLiveBluetooth: session.useLiveBluetooth,
      mockWeightKg: session.mockWeightKg,
      manualEntry: session.manualEntry,
      title: 'ชั่งถุงติดเชื้อ',
      subjectLabel: 'ถุงติดเชื้อ (ไม่สแกน QR)',
      subjectIcon: Icons.shopping_bag_outlined,
      liveHint:
          'วางถุงบนเครื่องชั่ง รอให้ตัวเลขนิ่งแล้วกด\n「ยืนยันน้ำหนัก」— ไม่ต้องสแกน QR',
    );
    if (!mounted || weight == null || weight.trim().isEmpty) return;

    setState(() => _confirmedWeightKg = weight.trim());
  }

  Future<void> _save() async {
    final bagCount = _bagCount;
    final weightRaw = _confirmedWeightKg?.trim() ?? '';
    final weight = double.tryParse(weightRaw.replaceAll(',', '')) ?? 0;

    if (bagCount < 1) {
      await Services().alertOK(context, 'จำนวนถุง', 'กรุณาระบุจำนวนถุงอย่างน้อย 1');
      return;
    }
    if (weight <= 0) {
      await Services().alertOK(
        context,
        'น้ำหนัก',
        'กรุณาชั่งบนเครื่องชั่ง Bluetooth ก่อนบันทึก',
      );
      return;
    }

    final txnId = int.tryParse(widget.parameters.id) ?? 0;
    if (txnId <= 0) {
      await Services().alertOK(context, 'ผิดพลาด', 'ไม่พบรหัสรายการ');
      return;
    }

    setState(() => _saving = true);
    try {
      double? lat;
      double? lng;
      try {
        final gps = await GeoLocateServices().resolveUserLocation();
        lat = gps.latitude;
        lng = gps.longitude;
      } catch (_) {
        // บันทึกได้แม้ไม่มี GPS
      }
      final envelope = await _flowApi.bagWeigh(
        txnId,
        bagCount: bagCount,
        totalWeightKg: weight,
        latitude: lat,
        longitude: lng,
      );
      if (!mounted) return;
      if (!envelope.success) {
        await Services().alertOK(
          context,
          'บันทึกไม่สำเร็จ',
          envelope.message.isNotEmpty ? envelope.message : 'ลองใหม่อีกครั้ง',
        );
        return;
      }

      final lines = <HospTransectionModel>[];
      final rawLines = envelope.data is Map ? envelope.data['lines'] : null;
      if (rawLines is List) {
        for (final item in rawLines) {
          lines.add(HospTransectionModel.fromJsonToList(item));
        }
      }

      if (!mounted) return;
      Navigator.of(context).pop(lines);
    } catch (e) {
      if (!mounted) return;
      await Services().alertOK(context, 'ผิดพลาด', 'ไม่สามารถบันทึกได้ — ลองใหม่อีกครั้ง');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final hasWeight = (_confirmedWeightKg ?? '').isNotEmpty;
    final weightLabel = hasWeight
        ? '${Services().fnnum(_confirmedWeightKg!, 2)} กก.'
        : 'ยังไม่ได้ชั่ง';

    return TesScreenScaffold(
      title: 'ชั่งถุงติดเชื้อ',
      onRefresh: () async => setState(() {}),
      body: ListView(
        physics: tesRefreshScrollPhysics,
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            widget.parameters.hospitalname,
            style: AppTheme.prompt(
              fontSize: 15,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary700,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'ระบุจำนวนถุง แล้วชั่งน้ำหนักรวมบนเครื่องชั่ง Bluetooth — ไม่ต้องสแกน QR',
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600, height: 1.4),
          ),
          const SizedBox(height: 20),
          Text(
            'จำนวนถุง',
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: _bagCountCtrl,
            keyboardType: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            decoration: InputDecoration(
              filled: true,
              fillColor: Colors.white,
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
            ),
            onChanged: (_) => setState(() => _confirmedWeightKg = null),
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(
                color: hasWeight ? AppTheme.success : AppTheme.gray200,
              ),
            ),
            child: Row(
              children: [
                Icon(
                  hasWeight ? Icons.bluetooth_connected : Icons.scale_rounded,
                  color: hasWeight ? AppTheme.success : AppTheme.primary600,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'น้ำหนักจากเครื่องชั่ง',
                        style: AppTheme.prompt(
                          fontSize: 12,
                          color: AppTheme.gray500,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        weightLabel,
                        style: AppTheme.prompt(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: hasWeight ? AppTheme.gray900 : AppTheme.gray500,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          TesGradientActionButton(
            height: 48,
            label: hasWeight ? 'ชั่งใหม่บนเครื่องชั่ง' : 'ชั่งบนเครื่องชั่ง Bluetooth',
            subtitle: widget.scaleSession.manualEntry
                ? 'โหมดฝึกอบรม — กรอกน้ำหนักได้'
                : 'วางถุงบนเครื่องชั่ง · ไม่สแกน QR',
            enabled: !_saving,
            gradientColors: AppGradients.homeMenuFirstWeight,
            onPressed: () => unawaited(_openScaleWeigh()),
          ),
          const SizedBox(height: 12),
          TesGradientActionButton(
            height: 48,
            label: _saving ? 'กำลังบันทึก…' : 'บันทึกน้ำหนักถุง',
            subtitle: hasWeight
                ? '× ${_bagCountCtrl.text} ถุง · $weightLabel'
                : 'ต้องชั่งบนเครื่องชั่งก่อน',
            enabled: !_saving && hasWeight,
            gradientColors: AppGradients.hospital,
            onPressed: () => unawaited(_save()),
          ),
        ],
      ),
    );
  }
}
