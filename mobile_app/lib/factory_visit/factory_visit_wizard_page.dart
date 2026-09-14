import 'package:flutter/material.dart';
import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/factory_visit/factory_fac_sign_page.dart';
import 'package:flutterapp/factory_visit/factory_visit_api.dart';
import 'package:flutterapp/factory_visit/factory_visit_cargo_edit_sheet.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_phase.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_ui.dart';
import 'package:flutterapp/login/login_session.dart';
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
  final Set<int> _selectedTxnIds = <int>{};

  FactoryVisitWizardPhase get _phase => FactoryVisitWizardPhase(_visit);

  int get _displayStep => _selectedStep ?? _phase.activeStep;

  bool get _viewingPastStep =>
      _selectedStep != null && _selectedStep! < _phase.activeStep;

  bool get _canApprove {
    if (widget.driverMode) return false;
    return _visit['can_approve'] == true;
  }

  bool get _opsApprovalView =>
      _canApprove && _phase.weighingComplete && !widget.driverMode;

  int get _pendingCount =>
      int.tryParse('${_visit['transactions_pending'] ?? 0}') ?? 0;

  List<int> get _pendingTxnIds {
    final raw = _visit['transactions'];
    if (raw is! List) return const <int>[];
    return raw
        .map((e) => Map<String, dynamic>.from(e as Map))
        .where((tx) => '${tx['approval_status'] ?? ''}' != 'approved')
        .map(
          (tx) =>
              int.tryParse('${tx['transaction_id'] ?? tx['id'] ?? 0}') ?? 0,
        )
        .where((id) => id > 0)
        .toList();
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
        final step = _selectedStep;
        if (step != null && !_phase.canGoToStep(step)) {
          _selectedStep = null;
        }
        _syncApprovalSelection();
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _syncApprovalSelection() {
    final pending = _pendingTxnIds.toSet();
    _selectedTxnIds.removeWhere((id) => !pending.contains(id));
    if (_canApprove && _selectedTxnIds.isEmpty && pending.isNotEmpty) {
      _selectedTxnIds.addAll(pending);
    }
  }

  void _toggleTxn(int id) {
    setState(() {
      if (_selectedTxnIds.contains(id)) {
        _selectedTxnIds.remove(id);
      } else {
        _selectedTxnIds.add(id);
      }
    });
  }

  void _toggleAllPending() {
    final pending = _pendingTxnIds;
    setState(() {
      final allSelected =
          pending.isNotEmpty && pending.every(_selectedTxnIds.contains);
      if (allSelected) {
        _selectedTxnIds.clear();
      } else {
        _selectedTxnIds
          ..clear()
          ..addAll(pending);
      }
    });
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

  void _applyVisitFromEnvelope(MobileApiEnvelope envelope) {
    if (envelope.success && envelope.data is Map) {
      final next = Map<String, dynamic>.from(envelope.data as Map);
      // Mutation endpoints may omit can_approve — keep prior ops permission.
      if (!next.containsKey('can_approve') && _visit.containsKey('can_approve')) {
        next['can_approve'] = _visit['can_approve'];
      }
      _visit = next;
      _syncApprovalSelection();
    }
  }

  Future<void> _editCargoWeights(Map<String, dynamic> tx) async {
    final txId = int.tryParse('${tx['transaction_id'] ?? 0}') ?? 0;
    if (txId <= 0) return;
    final details = await showFactoryVisitCargoEditSheet(
      context: context,
      transaction: tx,
    );
    if (details == null || !mounted) return;

    final envelope = await _api.updateCargoWeights(
      visitId: widget.visitId,
      transactionId: txId,
      details: details,
    );
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    _applyVisitFromEnvelope(envelope);
    setState(() {});
    await _load();
    if (!mounted) return;
    await Services().alertOK(context, 'สำเร็จ', 'บันทึกน้ำหนักแล้ว');
  }

  Future<void> _requestWeightEdit(Map<String, dynamic> tx) async {
    final txId = int.tryParse('${tx['transaction_id'] ?? 0}') ?? 0;
    if (txId <= 0) return;
    final reason = await showFactoryVisitWeightEditReasonDialog(context);
    if (reason == null || reason.isEmpty || !mounted) return;

    final envelope = await _api.requestWeightEdit(
      visitId: widget.visitId,
      transactionId: txId,
      reason: reason,
    );
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    _applyVisitFromEnvelope(envelope);
    setState(() {});
    await _load();
    if (!mounted) return;
    await Services().alertOK(
      context,
      'สำเร็จ',
      envelope.userMessage.trim().isNotEmpty
          ? envelope.userMessage
          : 'ส่งคำขอแล้ว — รอ Super Admin',
    );
  }

  Future<void> _reopenForEdit(Map<String, dynamic> tx) async {
    final txId = int.tryParse('${tx['transaction_id'] ?? 0}') ?? 0;
    if (txId <= 0) return;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(
          'อนุมัติเปิดแก้ไข',
          style: AppTheme.prompt(fontSize: 16, fontWeight: FontWeight.w700),
        ),
        content: Text(
          'รายการจะกลับเป็นรออนุมัติ เพื่อแก้ไขน้ำหนักแล้วอนุมัติรับมอบใหม่',
          style: AppTheme.prompt(fontSize: 14),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('ยกเลิก'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('ยืนยัน'),
          ),
        ],
      ),
    );
    if (ok != true || !mounted) return;

    final envelope = await _api.reopenForEdit(
      visitId: widget.visitId,
      transactionId: txId,
    );
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    _applyVisitFromEnvelope(envelope);
    setState(() {});
    await _load();
    if (!mounted) return;
    await Services().alertOK(
      context,
      'สำเร็จ',
      envelope.userMessage.trim().isNotEmpty
          ? envelope.userMessage
          : 'เปิดแก้ไขแล้ว',
    );
  }

  Future<void> _approve({required bool selectedOnly}) async {
    final ids = selectedOnly ? _selectedTxnIds.toList() : null;
    if (selectedOnly && (ids == null || ids.isEmpty)) {
      await Services().alertOK(context, 'แจ้งเตือน', 'เลือกรายการที่ต้องการอนุมัติ');
      return;
    }

    final userinfo = await loginLoadCachedUserinfo();
    final prefill = (userinfo?['full_name'] ?? userinfo?['uname'] ?? '')
        .toString()
        .trim();
    if (!mounted) return;

    final sign = await Navigator.of(context).push<FactoryFacSignResult>(
      MaterialPageRoute(
        builder: (_) => FactoryFacSignPage(initialSignName: prefill),
      ),
    );
    if (!mounted || sign == null) return;

    final envelope = await _api.approve(
      widget.visitId,
      transactionIds: ids,
      signName: sign.signName,
      signBase64: sign.base64,
    );
    if (!mounted) return;
    if (!envelope.success) {
      await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
      return;
    }
    final remaining = envelope.data is Map
        ? int.tryParse(
              '${(envelope.data as Map)['transactions_pending'] ?? 0}',
            ) ??
            0
        : 0;
    if (remaining > 0) {
      await Services().alertOK(
        context,
        'สำเร็จ',
        'อนุมัติรายการที่เลือกแล้ว — เหลือรออนุมัติ $remaining รายการ',
      );
      await _load();
      return;
    }
    await Services().alertOK(context, 'สำเร็จ', 'อนุมัติรับมอบแล้ว');
    if (mounted) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final title = _opsApprovalView
        ? 'อนุมัติรับมอบ'
        : widget.driverMode
            ? 'ชั่งทั้งคัน'
            : (_phase.awaitingApproval ? 'อนุมัติรับมอบ' : 'ชั่งทั้งคัน');

    return TesScreenScaffold(
      title: title,
      onRefresh: _load,
      body: _loading
          ? const TesScrollableForRefresh(
              child: SizedBox(
                height: 240,
                child: Center(child: CircularProgressIndicator()),
              ),
            )
          : ListView(
              physics: tesRefreshScrollPhysics,
              padding: const EdgeInsets.only(
                top: AppTheme.gapMd,
                bottom: AppTheme.gapXl,
              ),
              children: [
                  FactoryVisitHeaderCard(visit: _visit, phase: _phase),
                  const SizedBox(height: AppTheme.gapSm),
                  FactoryVisitWeightMetricsCard(phase: _phase),
                  if (!_opsApprovalView) ...[
                    const SizedBox(height: AppTheme.gapSm),
                    FactoryVisitStepIndicator(
                      phase: _phase,
                      selectedStep: _selectedStep,
                      onStepTap: _phase.canNavigateSteps ? _goToStep : null,
                    ),
                  ],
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
                  FactoryVisitTransactionsCard(
                    visit: _visit,
                    phase: _phase,
                    selectionEnabled: _opsApprovalView && _pendingCount > 0,
                    selectedIds: _selectedTxnIds,
                    onToggle: _toggleTxn,
                    onToggleAllPending: _toggleAllPending,
                    onEditWeights: widget.driverMode
                        ? null
                        : (tx) => _runStep(() => _editCargoWeights(tx)),
                    onRequestWeightEdit: widget.driverMode
                        ? null
                        : (tx) => _runStep(() => _requestWeightEdit(tx)),
                    onReopenForEdit: widget.driverMode
                        ? null
                        : (tx) => _runStep(() => _reopenForEdit(tx)),
                  ),
                  if (_canApprove && _pendingCount > 0) ...[
                    const SizedBox(height: AppTheme.gapSm),
                    Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: AppTheme.screenPaddingH,
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          TesGradientActionButton(
                            label: _selectedTxnIds.length == _pendingCount
                                ? 'อนุมัติรับมอบทั้งหมด'
                                : 'อนุมัติที่เลือก (${_selectedTxnIds.length})',
                            enabled:
                                !_submitting && _selectedTxnIds.isNotEmpty,
                            onPressed: () => _runStep(
                              () => _approve(selectedOnly: true),
                            ),
                            gradientColors: AppGradients.arrived,
                          ),
                          if (_selectedTxnIds.length != _pendingCount) ...[
                            const SizedBox(height: 8),
                            OutlinedButton(
                              onPressed: _submitting
                                  ? null
                                  : () => _runStep(
                                        () => _approve(selectedOnly: false),
                                      ),
                              child: const Text('อนุมัติทั้งหมด'),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                ],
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
          label: 'นำถังและถุงขยะลงจากรถ',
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
