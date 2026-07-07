import 'package:flutter/material.dart';
import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/factory_visit/factory_visit_api.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_phase.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_ui.dart';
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
  Map<String, dynamic> _visit = <String, dynamic>{};
  bool _loading = true;
  bool _submitting = false;
  int? _selectedStep;

  FactoryVisitWizardPhase get _phase => FactoryVisitWizardPhase(_visit);

  int get _displayStep => _selectedStep ?? _phase.activeStep;

  bool get _viewingPastStep =>
      _selectedStep != null && _selectedStep! < _phase.activeStep;

  bool get _canApprove {
    if (widget.driverMode) return false;
    return _visit['can_approve'] == true;
  }

  int get _pendingCount =>
      int.tryParse('${_visit['transactions_pending'] ?? 0}') ?? 0;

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
        final step = _selectedStep;
        if (step != null && !_phase.canGoToStep(step)) {
          _selectedStep = null;
        }
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _runStep(Future<void> Function() action) async {
    if (_submitting) return;
    setState(() => _submitting = true);
    try {
      await action();
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  void _goToStep(int step) {
    if (!_phase.canGoToStep(step)) return;
    setState(() {
      _selectedStep = step;
      _weightCtrl.clear();
      if (step == 1) {
        final gross = _phase.grossKg;
        if (gross != null) {
          _weightCtrl.text = gross.toString();
        }
      }
    });
  }

  void _returnToCurrentStep() {
    setState(() {
      _selectedStep = null;
      _weightCtrl.clear();
    });
  }

  void _applyVisitFromEnvelope(MobileApiEnvelope envelope) {
    if (envelope.success && envelope.data is Map) {
      _visit = Map<String, dynamic>.from(envelope.data as Map);
    }
  }

  Future<void> _gross() async {
    final w = double.tryParse(_weightCtrl.text.trim());
    if (w == null || w <= 0) {
      await Services().alertOK(context, 'น้ำหนัก', 'กรุณากรอกน้ำหนักรถมีของ');
      return;
    }
    final sumCollected = _phase.sumCollectedKg;
    if (sumCollected != null && w <= sumCollected) {
      await Services().alertOK(
        context,
        'น้ำหนักไม่ถูกต้อง',
        'น้ำหนักรถมีของต้องมากกว่าน้ำหนักขยะบนรถ (${Services().fnnum(sumCollected, 2)} กก.)\n\n'
        'ให้อ่านจากตาชั่งรถทั้งคันพร้อมมูลฝอย — ไม่ใช่ใส่ผลรวมน้ำหนักเก็บขน',
      );
      return;
    }
    final envelope = await _api.weighGross(widget.visitId, w);
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      await _load();
      return;
    }
    setState(() {
      _applyVisitFromEnvelope(envelope);
      _weightCtrl.clear();
      _selectedStep = null;
    });
    await _load();
  }

  Future<void> _unload() async {
    final envelope = await _api.markUnloaded(widget.visitId);
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      await _load();
      return;
    }
    setState(() {
      _applyVisitFromEnvelope(envelope);
      _selectedStep = null;
    });
    await _load();
  }

  Future<void> _tare() async {
    final w = double.tryParse(_weightCtrl.text.trim());
    if (w == null || w <= 0) {
      await Services().alertOK(context, 'น้ำหนัก', 'กรุณากรอกน้ำหนักรถเปล่า');
      return;
    }
    final gross = _phase.grossKg;
    if (gross != null && w >= gross) {
      await Services().alertOK(
        context,
        'น้ำหนักไม่ถูกต้อง',
        'น้ำหนักรถเปล่า (${Services().fnnum(w, 2)} กก.) ต้องน้อยกว่าน้ำหนักรถมีของ (${Services().fnnum(gross, 2)} กก.)\n\n'
        'ถ้าขั้นชั่งรวมใส่ผิด (เช่นใส่แค่น้ำหนักขยะ ${Services().fnnum(_phase.sumCollectedKg ?? 0, 2)} กก.) ให้กดขั้นตอน「ชั่งรวม」เพื่อแก้ไขก่อน',
      );
      return;
    }
    final envelope = await _api.weighTare(widget.visitId, w);
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      await _load();
      return;
    }
    setState(() {
      _applyVisitFromEnvelope(envelope);
      _weightCtrl.clear();
    });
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
    return TesScreenScaffold(
      title: 'ชั่งทั้งคัน',
      actions: [
        IconButton(
          tooltip: 'โหลดใหม่',
          icon: const Icon(Icons.refresh),
          onPressed: _loading ? null : _load,
        ),
      ],
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              color: AppTheme.primary600,
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.only(
                  top: AppTheme.gapMd,
                  bottom: AppTheme.gapXl,
                ),
                children: [
                  FactoryVisitHeaderCard(visit: _visit, phase: _phase),
                  const SizedBox(height: AppTheme.gapSm),
                  FactoryVisitWeightMetricsCard(phase: _phase),
                  const SizedBox(height: AppTheme.gapSm),
                  FactoryVisitStepIndicator(
                    phase: _phase,
                    selectedStep: _selectedStep,
                    onStepTap: _phase.canNavigateSteps ? _goToStep : null,
                  ),
                  if (_phase.awaitingApproval) ...[
                    const SizedBox(height: AppTheme.gapSm),
                    Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: AppTheme.screenPaddingH,
                      ),
                      child: FactoryVisitPendingBanner(
                        visit: _visit,
                        driverMode: widget.driverMode,
                      ),
                    ),
                  ],
                  if (!_phase.weighingComplete) ...[
                    const SizedBox(height: AppTheme.gapSm),
                    _buildActionCard(),
                  ],
                  const SizedBox(height: AppTheme.gapSm),
                  FactoryVisitTransactionsCard(visit: _visit, phase: _phase),
                  if (_canApprove && _pendingCount > 0) ...[
                    const SizedBox(height: AppTheme.gapSm),
                    Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: AppTheme.screenPaddingH,
                      ),
                      child: TesGradientActionButton(
                        label: 'อนุมัติรับมอบทั้งหมด',
                        enabled: !_submitting,
                        onPressed: () => _runStep(_approve),
                        gradientColors: AppGradients.arrived,
                      ),
                    ),
                  ],
                ],
              ),
            ),
    );
  }

  Widget _buildActionCard() {
    final step = _displayStep;
    final stepTitle = switch (step) {
      1 => 'ขั้นตอนที่ 1 — ชั่งรวม',
      2 => 'ขั้นตอนที่ 2 — ลงถัง',
      _ => 'ขั้นตอนที่ 3 — ชั่งรถเปล่า',
    };

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Container(
        padding: const EdgeInsets.all(AppTheme.gapMd),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.gray200),
          boxShadow: AppTheme.cardShadow,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'ขั้นตอนบันทึกชั่ง',
              style: AppTheme.prompt(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray800,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              stepTitle,
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.primary700),
            ),
            if (_viewingPastStep) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppTheme.primary50,
                  borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                  border: Border.all(color: AppTheme.primary200),
                ),
                child: Text(
                  'กำลังแก้ไขขั้นตอนก่อนหน้า — บันทึกแล้วกลับไปขั้นตอนปัจจุบันได้',
                  style: AppTheme.prompt(fontSize: 11, color: AppTheme.primary800),
                ),
              ),
            ],
            const SizedBox(height: 12),
            if (step == 1) ..._buildGrossStep(),
            if (step == 2) ..._buildUnloadStep(),
            if (step == 3) ..._buildTareStep(),
            if (_selectedStep != null && _selectedStep != _phase.activeStep) ...[
              const SizedBox(height: 8),
              TextButton.icon(
                onPressed: _submitting ? null : _returnToCurrentStep,
                icon: const Icon(Icons.arrow_forward, size: 18),
                label: Text(_currentStepLabel()),
              ),
            ],
          ],
        ),
      ),
    );
  }

  String _currentStepLabel() {
    return switch (_phase.activeStep) {
      1 => 'กลับขั้นตอนชั่งรวม',
      2 => 'กลับขั้นตอนลงถัง',
      _ => 'กลับขั้นตอนชั่งรถเปล่า',
    };
  }

  List<Widget> _buildGrossStep() {
    return [
      if (_phase.grossLikelyWrong) ...[
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: const Color(0xFFFFF7ED),
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: const Color(0xFFFDBA74)),
          ),
          child: Text(
            'น้ำหนักรถมีของ (${factoryVisitFormatKg(_phase.grossKg)}) ใกล้เคียงน้ำหนักขยะบนรถ — '
            'น่าจะใส่ผิดขั้นตอน ให้แก้เป็นค่าจากตาชั่งรถทั้งคันพร้อมมูลฝอย',
            style: AppTheme.prompt(fontSize: 12, color: const Color(0xFF9A3412)),
          ),
        ),
        const SizedBox(height: 12),
      ],
      Text(
        'อ่านจากตาชั่งรถทั้งคันพร้อมมูลฝอยบนรถ (ต้องมากกว่าน้ำหนักขยะบนรถ)',
        style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
      ),
      const SizedBox(height: 12),
      _weightField(hint: 'น้ำหนักรถมีของ (กก.)'),
      const SizedBox(height: 12),
      TesGradientActionButton(
        label: _phase.needsGross ? 'บันทึกน้ำหนักทั้งหมด' : 'บันทึกแก้ชั่งรวม',
        enabled: !_submitting,
        onPressed: () => _runStep(_gross),
        gradientColors: AppGradients.homeMenuHospital,
      ),
    ];
  }

  List<Widget> _buildUnloadStep() {
    return [
      if (_phase.needsUnload) ...[
        Text(
          'นำของลงถังที่โรงกำจัดก่อนชั่งรถเปล่า (หรือข้ามไปชั่งรถเปล่าได้หากลงถังแล้ว)',
          style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
        ),
        const SizedBox(height: 12),
        TesGradientActionButton(
          label: 'บันทึกลงถังแล้ว',
          enabled: !_submitting,
          onPressed: () => _runStep(_unload),
          gradientColors: AppGradients.homeMenuFactory,
        ),
      ] else ...[
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: const Color(0xFFE8F5E9),
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: AppTheme.success),
          ),
          child: Row(
            children: [
              const Icon(Icons.check_circle, color: AppTheme.successDark, size: 20),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'บันทึกลงถังแล้ว — ไปขั้นตอนชั่งรถเปล่าเพื่อบันทึกน้ำหนักรถเปล่า',
                  style: AppTheme.prompt(fontSize: 12, color: AppTheme.successDark),
                ),
              ),
            ],
          ),
        ),
        if (_phase.canGoToStep(3)) ...[
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _submitting ? null : () => _goToStep(3),
            icon: const Icon(Icons.arrow_forward, size: 18),
            label: const Text('ไปขั้นตอนชั่งรถเปล่า'),
          ),
        ],
      ],
    ];
  }

  List<Widget> _buildTareStep() {
    return [
      Text(
        'อ่านจากตาชั่งรถเปล่าหลังลงมูลฝอยแล้ว — ต้องน้อยกว่าน้ำหนักรถมีของ (${factoryVisitFormatKg(_phase.grossKg)})',
        style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
      ),
      const SizedBox(height: 12),
      _weightField(hint: 'น้ำหนักรถเปล่า (กก.)'),
      const SizedBox(height: 12),
      TesGradientActionButton(
        label: 'บันทึกน้ำหนักรถเปล่า',
        enabled: !_submitting,
        onPressed: () => _runStep(_tare),
        gradientColors: AppGradients.homeMenuFirstWeight,
      ),
    ];
  }

  Widget _weightField({required String hint}) {
    return TextField(
      controller: _weightCtrl,
      keyboardType: const TextInputType.numberWithOptions(decimal: true),
      decoration: InputDecoration(
        labelText: hint,
        border: const OutlineInputBorder(),
        suffixText: 'กก.',
      ),
    );
  }
}
