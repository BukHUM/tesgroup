import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/backlog_resolution_api.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

/// Bottom sheet wizard — เลือก action + เหตุผล แล้วส่ง batch resolve.
Future<BacklogResolutionResult?> showBacklogResolutionWizard({
  required BuildContext context,
  required List<HospitalsModel> selectedItems,
  required String serverToday,
}) async {
  if (selectedItems.isEmpty) {
    return null;
  }

  final options = await BacklogResolutionApi.fetchOptions();
  if (!context.mounted) {
    return null;
  }
  if (options == null || options.actions.isEmpty || options.reasons.isEmpty) {
    await _alert(context, 'ไม่สามารถโหลดตัวเลือกได้', 'ลองโหลดใหม่หรือตรวจสอบการเชื่อมต่อ');
    return null;
  }

  final today = effectiveServerToday(serverToday);
  final draft = await showModalBottomSheet<_BacklogWizardDraft>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
    ),
    builder: (ctx) => _BacklogResolutionWizardSheet(
      items: selectedItems,
      options: options,
      serverToday: today,
    ),
  );

  if (draft == null || !context.mounted) {
    return null;
  }

  final ids = selectedItems
      .map((e) => int.tryParse(e.id) ?? 0)
      .where((id) => id > 0)
      .toList();
  if (ids.isEmpty) {
    return BacklogResolutionResult.failure('ไม่พบรหัสรายการที่เลือก');
  }

  final pr = ProgressDialog(
    context,
    type: ProgressDialogType.plain,
    isDismissible: false,
    showLogs: false,
  );
  await pr.show();
  final result = await BacklogResolutionApi.resolve(
    ids: ids,
    action: draft.action,
    reasonCode: draft.reasonCode,
    reasonNote: draft.reasonNote,
    targetDocDate: draft.targetDocDate,
    maxBatch: options.maxBatch,
  );
  pr.hide();

  return result;
}

Future<void> _alert(BuildContext context, String title, String message) {
  return showDialog<void>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(title),
      content: Text(
        message,
        style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(ctx).pop(),
          child: const Text('ตกลง'),
        ),
      ],
    ),
  );
}

class _BacklogWizardDraft {
  _BacklogWizardDraft({
    required this.action,
    required this.reasonCode,
    this.reasonNote,
    this.targetDocDate,
  });

  final String action;
  final String reasonCode;
  final String? reasonNote;
  final String? targetDocDate;
}

class _BacklogResolutionWizardSheet extends StatefulWidget {
  const _BacklogResolutionWizardSheet({
    required this.items,
    required this.options,
    required this.serverToday,
  });

  final List<HospitalsModel> items;
  final BacklogResolutionOptions options;
  final String serverToday;

  @override
  State<_BacklogResolutionWizardSheet> createState() =>
      _BacklogResolutionWizardSheetState();
}

class _BacklogResolutionWizardSheetState extends State<_BacklogResolutionWizardSheet> {
  late String _action;
  late String _reasonCode;
  final _noteController = TextEditingController();
  DateTime? _targetDate;
  String? _error;

  @override
  void initState() {
    super.initState();
    _action = widget.options.actions.first.code;
    _reasonCode = widget.options.reasons.first.code;
    if (_action == 'merge_to_date') {
      _targetDate = _parseYmd(widget.serverToday) ?? DateTime.now();
    }
  }

  @override
  void dispose() {
    _noteController.dispose();
    super.dispose();
  }

  DateTime? _parseYmd(String ymd) {
    if (ymd.length < 10) {
      return null;
    }
    return DateTime.tryParse(ymd.substring(0, 10));
  }

  String _formatYmd(DateTime d) {
    final y = d.year.toString().padLeft(4, '0');
    final m = d.month.toString().padLeft(2, '0');
    final day = d.day.toString().padLeft(2, '0');
    return '$y-$m-$day';
  }

  Future<void> _pickDate() async {
    final initial = _targetDate ?? _parseYmd(widget.serverToday) ?? DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: initial,
      lastDate: initial.add(const Duration(days: 365)),
      helpText: 'เลือกวันรวมเก็บ',
    );
    if (picked != null && mounted) {
      setState(() => _targetDate = picked);
    }
  }

  void _submit() {
    if (_action == 'merge_to_date' && _targetDate == null) {
      setState(() => _error = 'กรุณาเลือกวันรวมเก็บ');
      return;
    }
    Navigator.of(context).pop(
      _BacklogWizardDraft(
        action: _action,
        reasonCode: _reasonCode,
        reasonNote: _noteController.text.trim().isEmpty
            ? null
            : _noteController.text.trim(),
        targetDocDate:
            _action == 'merge_to_date' ? _formatYmd(_targetDate!) : null,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.viewInsetsOf(context).bottom;
    final hospitals = widget.items.map((e) => e.hospitalname).toSet().length;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          AppTheme.gapMd,
          AppTheme.screenPaddingH,
          AppTheme.gapXl,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                margin: const EdgeInsets.only(bottom: AppTheme.gapMd),
                decoration: BoxDecoration(
                  color: AppTheme.gray300,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            Text(
              'จัดการงานค้าง',
              style: GoogleFonts.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppTheme.gray800,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              'เลือก ${widget.items.length} รายการ · $hospitals โรงพยาบาล',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
            ),
            const SizedBox(height: AppTheme.gapLg),
            Text(
              'การดำเนินการ',
              style: AppTheme.prompt(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray700,
              ),
            ),
            const SizedBox(height: 6),
            ...widget.options.actions.map((a) {
              final selected = _action == a.code;
              return ListTile(
                contentPadding: EdgeInsets.zero,
                dense: true,
                leading: Icon(
                  selected
                      ? Icons.radio_button_checked
                      : Icons.radio_button_off,
                  color: selected ? AppTheme.primary600 : AppTheme.gray400,
                  size: 22,
                ),
                title: Text(a.label, style: AppTheme.prompt(fontSize: 14)),
                onTap: () {
                  setState(() {
                    _action = a.code;
                    _error = null;
                    if (a.code == 'merge_to_date' && _targetDate == null) {
                      _targetDate =
                          _parseYmd(widget.serverToday) ?? DateTime.now();
                    }
                  });
                },
              );
            }),
            if (_action == 'merge_to_date') ...[
              const SizedBox(height: AppTheme.gapSm),
              OutlinedButton.icon(
                onPressed: _pickDate,
                icon: const Icon(Icons.calendar_today_outlined, size: 18),
                label: Text(
                  _targetDate == null
                      ? 'เลือกวันรวมเก็บ'
                      : 'วันรวมเก็บ: ${_formatYmd(_targetDate!)}',
                  style: AppTheme.prompt(fontSize: 13),
                ),
              ),
            ],
            const SizedBox(height: AppTheme.gapLg),
            Text(
              'เหตุผล',
              style: AppTheme.prompt(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray700,
              ),
            ),
            const SizedBox(height: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                border: Border.all(color: AppTheme.gray300),
                borderRadius: BorderRadius.circular(AppTheme.radiusSm),
              ),
              child: DropdownButtonHideUnderline(
                child: DropdownButton<String>(
                  isExpanded: true,
                  value: _reasonCode,
                  items: widget.options.reasons
                      .map(
                        (r) => DropdownMenuItem(
                          value: r.code,
                          child: Text(
                            r.label,
                            style: AppTheme.prompt(fontSize: 14),
                          ),
                        ),
                      )
                      .toList(),
                  onChanged: (v) {
                    if (v != null) {
                      setState(() => _reasonCode = v);
                    }
                  },
                ),
              ),
            ),
            const SizedBox(height: AppTheme.gapMd),
            TextField(
              controller: _noteController,
              maxLines: 2,
              maxLength: 1000,
              decoration: InputDecoration(
                labelText: 'หมายเหตุ (ถ้ามี)',
                labelStyle: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                ),
              ),
            ),
            if (_error != null) ...[
              const SizedBox(height: AppTheme.gapSm),
              Text(
                _error!,
                style: AppTheme.prompt(fontSize: 12, color: AppTheme.error),
              ),
            ],
            const SizedBox(height: AppTheme.gapMd),
            TesGradientActionButton(
              label: 'ยืนยันจัดการงานค้าง',
              gradientColors: const [AppTheme.primary600, AppTheme.primary700],
              onPressed: _submit,
            ),
            const SizedBox(height: AppTheme.gapSm),
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: Text(
                'ยกเลิก',
                style: AppTheme.prompt(color: AppTheme.gray600),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
