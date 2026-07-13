import 'package:flutter/material.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_phase.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

String factoryVisitFormatKg(double? kg, {int decimals = 2}) {
  if (kg == null) return '—';
  return '${Services().fnnum(kg, decimals)} กก.';
}

Color factoryVisitDeltaColor(double? delta) {
  if (delta == null) return AppTheme.gray500;
  if (delta > 0.009) return AppTheme.error;
  if (delta < -0.009) return AppTheme.successDark;
  return AppTheme.gray600;
}

class _WizardSectionCard extends StatelessWidget {
  const _WizardSectionCard({
    required this.child,
    this.padding = const EdgeInsets.all(AppTheme.gapMd),
  });

  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Container(
        padding: padding,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.gray200),
          boxShadow: AppTheme.cardShadow,
        ),
        child: child,
      ),
    );
  }
}

class FactoryVisitHeaderCard extends StatelessWidget {
  const FactoryVisitHeaderCard({
    super.key,
    required this.visit,
    required this.phase,
  });

  final Map<String, dynamic> visit;
  final FactoryVisitWizardPhase phase;

  @override
  Widget build(BuildContext context) {
    final carNo = '${visit['car_no'] ?? ''}'.trim();
    final factoryName = '${visit['factory_name'] ?? ''}'.trim();
    final routeCode = '${visit['route_code_label'] ?? ''}'.trim();
    final driverName = '${visit['driver_name'] ?? ''}'.trim();
    final visitId = '${visit['id'] ?? ''}';

    return _WizardSectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: AppTheme.primary50,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  FontAwesomeIcons.weightScale,
                  size: 20,
                  color: AppTheme.primary600,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'ชั่งน้ำหนักทั้งคัน #$visitId',
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.gray900,
                      ),
                    ),
                    if (carNo.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(
                          carNo,
                          style: AppTheme.prompt(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.primary700,
                          ),
                        ),
                      ),
                    if (factoryName.isNotEmpty)
                      Text(
                        factoryName,
                        style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
                      ),
                  ],
                ),
              ),
              _StatusChip(label: phase.statusLabel),
            ],
          ),
          if ((routeCode.isNotEmpty && routeCode != '—') || driverName.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              [
                if (routeCode.isNotEmpty && routeCode != '—') 'สายงาน $routeCode',
                if (driverName.isNotEmpty) 'คนขับ $driverName',
              ].join(' · '),
              style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
            ),
          ],
        ],
      ),
    );
  }
}

class _StatusChip extends StatelessWidget {
  const _StatusChip({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: AppTheme.primary50,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: AppTheme.primary200),
      ),
      child: Text(
        label,
        style: AppTheme.prompt(
          fontSize: 11,
          fontWeight: FontWeight.w600,
          color: AppTheme.primary800,
        ),
      ),
    );
  }
}

class FactoryVisitWeightMetricsCard extends StatelessWidget {
  const FactoryVisitWeightMetricsCard({super.key, required this.phase});

  final FactoryVisitWizardPhase phase;

  @override
  Widget build(BuildContext context) {
    final delta = phase.deltaKg;
    final deltaPrefix = delta != null && delta > 0 ? '+' : '';

    return _WizardSectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            'รายละเอียดน้ำหนัก',
            style: AppTheme.prompt(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: AppTheme.gray800,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _MetricTile(
                  label: 'น้ำหนักทั้งหมด',
                  value: factoryVisitFormatKg(phase.grossKg),
                  tone: AppTheme.primary700,
                  bg: AppTheme.primary50,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _MetricTile(
                  label: 'น้ำหนักรถเปล่า',
                  value: factoryVisitFormatKg(phase.tareKg),
                  tone: AppTheme.gray700,
                  bg: AppTheme.gray50,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: _MetricTile(
                  label: 'น้ำหนักขยะ (ชั่ง)',
                  value: factoryVisitFormatKg(phase.netKg),
                  tone: const Color(0xFFB45309),
                  bg: const Color(0xFFFFF8E1),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _MetricTile(
                  label: 'ส่วนต่าง',
                  value: delta == null
                      ? '—'
                      : '$deltaPrefix${factoryVisitFormatKg(delta)}',
                  tone: factoryVisitDeltaColor(delta),
                  bg: AppTheme.gray50,
                  subtitle: 'ชั่ง − เก็บขยะ',
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1),
          const SizedBox(height: 10),
          Text(
            'น้ำหนักเก็บขน',
            style: AppTheme.prompt(fontSize: 12, fontWeight: FontWeight.w600, color: AppTheme.gray700),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: _SmallStat(label: 'ขยะ', value: factoryVisitFormatKg(phase.sumWasteKg)),
              ),
              Expanded(
                child: _SmallStat(label: 'ถัง', value: factoryVisitFormatKg(phase.sumTankKg)),
              ),
              Expanded(
                child: _SmallStat(
                  label: 'รวม',
                  value: factoryVisitFormatKg(phase.sumCollectedKg),
                  bold: true,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'แสดงส่วนต่างเพื่อทราบ — ไม่บล็อกการอนุมัติ',
            style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray500),
          ),
        ],
      ),
    );
  }
}

class _MetricTile extends StatelessWidget {
  const _MetricTile({
    required this.label,
    required this.value,
    required this.tone,
    required this.bg,
    this.subtitle,
  });

  final String label;
  final String value;
  final Color tone;
  final Color bg;
  final String? subtitle;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 10),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray600),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: AppTheme.prompt(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: tone,
            ),
          ),
          if (subtitle != null)
            Text(
              subtitle!,
              style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray500),
            ),
        ],
      ),
    );
  }
}

class _SmallStat extends StatelessWidget {
  const _SmallStat({
    required this.label,
    required this.value,
    this.bold = false,
  });

  final String label;
  final String value;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(label, style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray500)),
        const SizedBox(height: 2),
        Text(
          value,
          style: AppTheme.prompt(
            fontSize: 12,
            fontWeight: bold ? FontWeight.w700 : FontWeight.w500,
            color: AppTheme.gray800,
          ),
        ),
      ],
    );
  }
}

class FactoryVisitStepIndicator extends StatelessWidget {
  const FactoryVisitStepIndicator({
    super.key,
    required this.phase,
    this.selectedStep,
    this.onStepTap,
  });

  final FactoryVisitWizardPhase phase;
  final int? selectedStep;
  final ValueChanged<int>? onStepTap;

  int get _highlightStep => selectedStep ?? phase.activeStep;

  @override
  Widget build(BuildContext context) {
    return _WizardSectionCard(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (phase.canNavigateSteps) ...[
            Text(
              'แตะขั้นตอนที่เสร็จแล้วเพื่อกลับไปแก้ไข',
              style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
            ),
            const SizedBox(height: 8),
          ],
          Row(
            children: [
              _StepDot(
                step: 1,
                label: 'ชั่งรวม',
                done: phase.isStepDone(1),
                active: _highlightStep == 1,
                tappable: phase.canGoToStep(1),
                onTap: onStepTap,
              ),
              _connector(phase.isStepDone(1)),
              _StepDot(
                step: 2,
                label: 'ลงถัง',
                done: phase.isStepDone(2),
                active: _highlightStep == 2,
                tappable: phase.canGoToStep(2),
                onTap: onStepTap,
              ),
              _connector(phase.isStepDone(2)),
              _StepDot(
                step: 3,
                label: 'ชั่งรถเปล่า',
                done: phase.isStepDone(3),
                active: _highlightStep == 3,
                tappable: phase.canGoToStep(3),
                onTap: onStepTap,
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _connector(bool done) {
    return Expanded(
      child: Container(
        height: 2,
        margin: const EdgeInsets.only(bottom: 18),
        color: done ? AppTheme.success : AppTheme.gray300,
      ),
    );
  }
}

class _StepDot extends StatelessWidget {
  const _StepDot({
    required this.step,
    required this.label,
    required this.done,
    required this.active,
    this.tappable = false,
    this.onTap,
  });

  final int step;
  final String label;
  final bool done;
  final bool active;
  final bool tappable;
  final ValueChanged<int>? onTap;

  @override
  Widget build(BuildContext context) {
    final Color fill;
    final Color border;
    if (done && !active) {
      fill = AppTheme.success;
      border = AppTheme.successDark;
    } else if (active) {
      fill = AppTheme.primary600;
      border = AppTheme.primary700;
    } else {
      fill = AppTheme.gray200;
      border = AppTheme.gray400;
    }

    final dot = Container(
      width: 28,
      height: 28,
      decoration: BoxDecoration(
        color: fill,
        shape: BoxShape.circle,
        border: Border.all(color: border, width: 2),
      ),
      child: Center(
        child: done && !active
            ? const Icon(Icons.check, size: 14, color: Colors.white)
            : Text(
                '$step',
                style: AppTheme.prompt(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: active ? Colors.white : AppTheme.gray600,
                ),
              ),
      ),
    );

    return Column(
      children: [
        if (tappable && onTap != null)
          Material(
            color: Colors.transparent,
            child: InkWell(
              onTap: () => onTap!(step),
              customBorder: const CircleBorder(),
              child: dot,
            ),
          )
        else
          dot,
        const SizedBox(height: 6),
        SizedBox(
          width: 72,
          child: Text(
            label,
            textAlign: TextAlign.center,
            maxLines: 2,
            style: AppTheme.prompt(
              fontSize: 9,
              fontWeight: active ? FontWeight.w600 : FontWeight.w400,
              color: active ? AppTheme.primary800 : AppTheme.gray600,
            ),
          ),
        ),
      ],
    );
  }
}

class FactoryVisitTransactionsCard extends StatelessWidget {
  const FactoryVisitTransactionsCard({
    super.key,
    required this.visit,
    required this.phase,
    this.selectionEnabled = false,
    this.selectedIds = const <int>{},
    this.onToggle,
    this.onToggleAllPending,
  });

  final Map<String, dynamic> visit;
  final FactoryVisitWizardPhase phase;
  final bool selectionEnabled;
  final Set<int> selectedIds;
  final ValueChanged<int>? onToggle;
  final VoidCallback? onToggleAllPending;

  @override
  Widget build(BuildContext context) {
    final raw = visit['transactions'];
    final txs = raw is List
        ? raw.map((e) => Map<String, dynamic>.from(e as Map)).toList()
        : <Map<String, dynamic>>[];
    final approved = int.tryParse('${visit['transactions_approved'] ?? 0}') ?? 0;
    final total = int.tryParse('${visit['transactions_total'] ?? txs.length}') ?? txs.length;
    final pendingIds = txs
        .where((tx) => '${tx['approval_status'] ?? ''}' != 'approved')
        .map(_txnId)
        .where((id) => id > 0)
        .toList();
    final allPendingSelected =
        pendingIds.isNotEmpty && pendingIds.every(selectedIds.contains);

    return _WizardSectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  selectionEnabled ? 'เลือกรายการอนุมัติ' : 'รายการเก็บขน',
                  style: AppTheme.prompt(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.gray800,
                  ),
                ),
              ),
              Text(
                selectionEnabled
                    ? 'เลือก ${selectedIds.length}/${pendingIds.length}'
                    : 'อนุมัติ $approved/$total',
                style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray600),
              ),
            ],
          ),
          if (selectionEnabled && pendingIds.isNotEmpty) ...[
            const SizedBox(height: 8),
            Align(
              alignment: Alignment.centerLeft,
              child: TextButton.icon(
                onPressed: onToggleAllPending,
                icon: Icon(
                  allPendingSelected
                      ? Icons.check_box_outlined
                      : Icons.check_box_outline_blank,
                  size: 18,
                ),
                label: Text(
                  allPendingSelected ? 'ยกเลิกเลือกทั้งหมด' : 'เลือกทั้งหมด',
                ),
                style: TextButton.styleFrom(
                  visualDensity: VisualDensity.compact,
                  foregroundColor: AppTheme.primary700,
                ),
              ),
            ),
          ],
          if (txs.isEmpty) ...[
            const SizedBox(height: 12),
            Text(
              'ไม่มีรายการเก็บขน',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray500),
            ),
          ] else ...[
            const SizedBox(height: 10),
            ...txs.map(_transactionRow),
          ],
        ],
      ),
    );
  }

  int _txnId(Map<String, dynamic> tx) =>
      int.tryParse('${tx['transaction_id'] ?? tx['id'] ?? 0}') ?? 0;

  Widget _transactionRow(Map<String, dynamic> tx) {
    final approved = '${tx['approval_status'] ?? ''}' == 'approved';
    final binsDropped = phase.binsDroppedAtFactory;
    final waste = _num(tx['sum_waste_weight_kg']);
    final id = _txnId(tx);
    final selected = selectedIds.contains(id);

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: selectionEnabled && !approved && id > 0
              ? () => onToggle?.call(id)
              : null,
          borderRadius: BorderRadius.circular(8),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (selectionEnabled) ...[
                  Padding(
                    padding: const EdgeInsets.only(top: 2, right: 8),
                    child: Icon(
                      approved
                          ? Icons.check_circle
                          : selected
                              ? Icons.check_box
                              : Icons.check_box_outline_blank,
                      size: 22,
                      color: approved
                          ? AppTheme.successDark
                          : selected
                              ? AppTheme.primary700
                              : AppTheme.gray400,
                    ),
                  ),
                ],
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${tx['hospital_name'] ?? '—'}',
                        style: AppTheme.prompt(
                          fontSize: 13,
                          color: AppTheme.gray800,
                        ),
                      ),
                      Text(
                        '${tx['ref_no'] ?? ''}',
                        style: AppTheme.prompt(
                          fontSize: 11,
                          color: AppTheme.gray500,
                        ),
                      ),
                    ],
                  ),
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(
                      factoryVisitFormatKg(waste),
                      style: AppTheme.prompt(
                        fontSize: 12,
                        color: AppTheme.gray700,
                      ),
                    ),
                    const SizedBox(height: 4),
                    if (binsDropped) ...[
                      _txnStatusChip(
                        label: 'ลงถังที่โรงกำจัดแล้ว',
                        bg: const Color(0xFFE3F2FD),
                        fg: AppTheme.primary800,
                      ),
                      const SizedBox(height: 2),
                    ],
                    _txnStatusChip(
                      label: approved ? 'อนุมัติแล้ว' : 'รออนุมัติ',
                      bg: approved
                          ? const Color(0xFFE8F5E9)
                          : const Color(0xFFFFF3E0),
                      fg: approved
                          ? AppTheme.successDark
                          : AppTheme.warningDark,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _txnStatusChip({
    required String label,
    required Color bg,
    required Color fg,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(4),
      ),
      child: Text(
        label,
        style: AppTheme.prompt(
          fontSize: 9,
          fontWeight: FontWeight.w600,
          color: fg,
        ),
      ),
    );
  }

  double? _num(dynamic v) {
    if (v == null) return null;
    return double.tryParse('$v');
  }
}

class FactoryVisitPendingBanner extends StatelessWidget {
  const FactoryVisitPendingBanner({
    super.key,
    required this.visit,
    required this.driverMode,
  });

  final Map<String, dynamic> visit;
  final bool driverMode;

  @override
  Widget build(BuildContext context) {
    final pending = int.tryParse('${visit['transactions_pending'] ?? 0}') ?? 0;
    final net = factoryVisitFormatKg(
      double.tryParse('${visit['net_weight_kg'] ?? ''}'),
    );

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF8E1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.warning),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.hourglass_top, color: AppTheme.warningDark, size: 22),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  driverMode
                      ? 'บันทึกชั่งครบแล้ว — รอโรงกำจัดอนุมัติ'
                      : 'รออนุมัติ $pending รายการ',
                  style: AppTheme.prompt(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.warningDark,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'น้ำหนักขยะ (ชั่ง) $net',
                  style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray700),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
