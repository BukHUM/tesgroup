import 'package:flutter/material.dart';
import 'package:flutterapp/factory_visit/factory_visit_api.dart';
import 'package:flutterapp/hosptransection/bluetooth_services.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class FactoryVisitWizardPage extends StatefulWidget {
  const FactoryVisitWizardPage({
    super.key,
    required this.visitId,
    this.driverMode = false,
  });

  final int visitId;
  final bool driverMode;

  @override
  State<FactoryVisitWizardPage> createState() => _FactoryVisitWizardPageState();
}

class _FactoryVisitWizardPageState extends State<FactoryVisitWizardPage> {
  final FactoryVisitApi _api = FactoryVisitApi();
  final _weightCtrl = TextEditingController();
  final BluetoothServices _bt = BluetoothServices();
  Map<String, dynamic> _visit = <String, dynamic>{};
  bool _loading = true;

  bool get _canApprove {
    if (widget.driverMode) return false;
    return _visit['can_approve'] == true;
  }

  bool get _awaitingPlantApproval {
    final status = '${_visit['status'] ?? ''}'.toLowerCase();
    return status.contains('tare') ||
        status.contains('pending') ||
        _visit['tare_weight_kg'] != null;
  }

  @override
  void dispose() {
    _weightCtrl.dispose();
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final envelope = await _api.showVisit(widget.visitId);
      if (envelope.success && envelope.data is Map) {
        _visit = Map<String, dynamic>.from(envelope.data as Map);
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _readScale() async {
    if (!mounted) return;
    _bt.initState(context);
    await Future<void>.delayed(const Duration(seconds: 2));
    final w = _bt.stringData.trim();
    if (w.isNotEmpty) {
      _weightCtrl.text = w.replaceAll(RegExp(r'[^0-9.]'), '');
    }
  }

  Future<void> _gross() async {
    final w = double.tryParse(_weightCtrl.text.trim());
    if (w == null || w <= 0) {
      await Services().alertOK(context, 'น้ำหนัก', 'กรุณาชั่งหรือกรอกน้ำหนัก');
      return;
    }
    final envelope = await _api.weighGross(widget.visitId, w);
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    _weightCtrl.clear();
    await _load();
  }

  Future<void> _unload() async {
    final envelope = await _api.markUnloaded(widget.visitId);
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    await _load();
  }

  Future<void> _tare() async {
    final w = double.tryParse(_weightCtrl.text.trim());
    if (w == null || w <= 0) {
      await Services().alertOK(context, 'น้ำหนัก', 'กรุณาชั่งรถเปล่า');
      return;
    }
    final envelope = await _api.weighTare(widget.visitId, w);
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    _weightCtrl.clear();
    await _load();
    if (!mounted) return;
    if (widget.driverMode) {
      await Services().alertOK(
        context,
        'บันทึกแล้ว',
        'ชั่งรถเปล่าเรียบร้อย — รอโรงกำจัดอนุมัติรับมอบ',
      );
    }
  }

  Future<void> _approve() async {
    final envelope = await _api.approve(widget.visitId);
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    await Services().alertOK(context, 'สำเร็จ', 'อนุมัติรับมอบแล้ว');
    if (mounted) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final status = '${_visit['status'] ?? ''}';
    final showWeighSteps = !_awaitingPlantApproval || _visit['tare_weight_kg'] == null;
    return TesScreenScaffold(
        title: 'ชั่งทั้งคัน',
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Text('สถานะ: $status', style: AppTheme.prompt(fontSize: 14)),
                  if (_visit['gross_weight_kg'] != null)
                    Text('น้ำหนักรวม: ${_visit['gross_weight_kg']} kg'),
                  if (_visit['tare_weight_kg'] != null)
                    Text('น้ำหนักรถเปล่า: ${_visit['tare_weight_kg']} kg'),
                  if (_visit['net_weight_kg'] != null)
                    Text('น้ำหนักสุทธิ: ${_visit['net_weight_kg']} kg', style: AppTheme.prompt(fontSize: 16, color: AppTheme.primary700)),
                  if (widget.driverMode && _visit['tare_weight_kg'] != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      'รอโรงกำจัดอนุมัติรับมอบ',
                      style: AppTheme.prompt(fontSize: 15, color: AppTheme.warningDark),
                    ),
                  ],
                  if (showWeighSteps) ...[
                    const SizedBox(height: 16),
                    TextField(
                      controller: _weightCtrl,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: const InputDecoration(labelText: 'น้ำหนักจากเครื่องชั่ง (kg)', border: OutlineInputBorder()),
                    ),
                    const SizedBox(height: 8),
                    TesGradientActionButton(label: 'อ่านจากเครื่องชั่ง BT', onPressed: _readScale, gradientColors: AppGradients.homeMenuFirstWeight),
                    const SizedBox(height: 16),
                    TesGradientActionButton(label: '1. ชั่งรวม (รถ+ของ)', onPressed: _gross, gradientColors: AppGradients.homeMenuHospital),
                    const SizedBox(height: 8),
                    TesGradientActionButton(label: '2. นำของลงแล้ว', onPressed: _unload, gradientColors: AppGradients.homeMenuFactory),
                    const SizedBox(height: 8),
                    TesGradientActionButton(label: '3. ชั่งรถเปล่า', onPressed: _tare, gradientColors: AppGradients.homeMenuFirstWeight),
                  ],
                  if (_canApprove) ...[
                    const SizedBox(height: 8),
                    TesGradientActionButton(label: '4. อนุมัติรับมอบ', onPressed: _approve, gradientColors: AppGradients.arrived),
                  ],
                ],
              ),
    );
  }
}
