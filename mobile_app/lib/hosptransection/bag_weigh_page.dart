import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth_services.dart';
import 'package:flutterapp/hosptransection/bluetooth_permission.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// Bag-only weigh screen — bag count + total weight (no QR scan).
class BagWeighPage extends StatefulWidget {
  const BagWeighPage({
    super.key,
    required this.parameters,
    required this.btServices,
    this.defaultBagCount,
  });

  final HospitalsModel parameters;
  final BluetoothServices btServices;
  final int? defaultBagCount;

  @override
  State<BagWeighPage> createState() => _BagWeighPageState();
}

class _BagWeighPageState extends State<BagWeighPage> {
  final _bagCountCtrl = TextEditingController();
  final _weightCtrl = TextEditingController();
  final _flowApi = CollectionFlowApi();
  Timer? _pollTimer;
  bool _saving = false;
  bool _btConnected = false;
  bool _useLiveBt = false;

  @override
  void initState() {
    super.initState();
    final defaultCount = widget.defaultBagCount ??
        int.tryParse(widget.parameters.transactionQty.trim()) ??
        int.tryParse(widget.parameters.qty.trim()) ??
        1;
    _bagCountCtrl.text = defaultCount > 0 ? '$defaultCount' : '1';
    _bootstrapBluetooth();
  }

  Future<void> _bootstrapBluetooth() async {
    if (MobileAppPolicy.useManualWeightEntry() ||
        !Services().runOnMobliePhone) {
      setState(() => _useLiveBt = false);
      return;
    }
    if (!await BluetoothPermission.ensureGranted()) {
      return;
    }
    final connected = await widget.btServices.ensureConnected(context);
    if (!mounted) return;
    setState(() {
      _btConnected = connected;
      _useLiveBt = connected;
    });
    if (connected) {
      _pollTimer = Timer.periodic(
        const Duration(milliseconds: 300),
        (_) => _pollScale(),
      );
    }
  }

  void _pollScale() {
    if (!_useLiveBt || !widget.btServices.isConnectedBluetooth) return;
    final raw = widget.btServices.stringData.trim();
    if (raw.isEmpty) return;
    final parsed = double.tryParse(raw.replaceAll(',', ''));
    if (parsed == null || parsed <= 0) return;
    final formatted = Services().fnnum(parsed.toString(), 2);
    if (_weightCtrl.text != formatted) {
      setState(() => _weightCtrl.text = formatted);
    }
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _bagCountCtrl.dispose();
    _weightCtrl.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final bagCount = int.tryParse(_bagCountCtrl.text.trim()) ?? 0;
    final weight = double.tryParse(_weightCtrl.text.trim().replaceAll(',', '')) ?? 0;

    if (bagCount < 1) {
      await Services().alertOK(context, 'จำนวนถุง', 'กรุณาระบุจำนวนถุงอย่างน้อย 1');
      return;
    }
    if (weight <= 0) {
      await Services().alertOK(context, 'น้ำหนัก', 'กรุณาระบุน้ำหนักรวมมากกว่า 0 กก.');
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
            'กรอกจำนวนถุงและน้ำหนักรวม (ไม่ต้องสแกน QR ถัง)',
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
          ),
          const SizedBox(height: 20),
          _field(
            label: 'จำนวนถุง',
            controller: _bagCountCtrl,
            keyboard: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
          ),
          const SizedBox(height: 12),
          _field(
            label: 'น้ำหนักรวม (กก.)',
            controller: _weightCtrl,
            keyboard: const TextInputType.numberWithOptions(decimal: true),
            inputFormatters: [
              FilteringTextInputFormatter.allow(RegExp(r'^\d*\.?\d{0,2}')),
            ],
            trailing: _btConnected
                ? Icon(Icons.bluetooth_connected, color: AppTheme.success, size: 20)
                : null,
          ),
          if (kDebugMode && !Services().runOnMobliePhone) ...[
            const SizedBox(height: 8),
            TextButton(
              onPressed: () => _weightCtrl.text = '25.50',
              child: const Text('ใส่น้ำหนักทดสอบ 25.50'),
            ),
          ],
          const SizedBox(height: 24),
          TesGradientActionButton(
            height: 48,
            label: _saving ? 'กำลังบันทึก…' : 'บันทึกน้ำหนักถุง',
            subtitle: 'จำนวนถุง + น้ำหนักรวม',
            enabled: !_saving,
            gradientColors: AppGradients.hospital,
            onPressed: () => unawaited(_save()),
          ),
        ],
      ),
    );
  }

  Widget _field({
    required String label,
    required TextEditingController controller,
    required TextInputType keyboard,
    List<TextInputFormatter>? inputFormatters,
    Widget? trailing,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
        ),
        const SizedBox(height: 6),
        TextField(
          controller: controller,
          keyboardType: keyboard,
          inputFormatters: inputFormatters,
          decoration: InputDecoration(
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
            suffixIcon: trailing,
          ),
        ),
      ],
    );
  }
}
