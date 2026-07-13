import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

/// Returns detail rows `{qrcode, gross_weight}` or null if cancelled.
Future<List<Map<String, dynamic>>?> showFactoryVisitCargoEditSheet({
  required BuildContext context,
  required Map<String, dynamic> transaction,
}) {
  return showModalBottomSheet<List<Map<String, dynamic>>>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) => _CargoEditSheet(transaction: transaction),
  );
}

class _CargoEditSheet extends StatefulWidget {
  const _CargoEditSheet({required this.transaction});

  final Map<String, dynamic> transaction;

  @override
  State<_CargoEditSheet> createState() => _CargoEditSheetState();
}

class _CargoEditSheetState extends State<_CargoEditSheet> {
  late final List<_RowEditors> _rows;

  @override
  void initState() {
    super.initState();
    final raw = widget.transaction['details'];
    final details = raw is List
        ? raw.map((e) => Map<String, dynamic>.from(e as Map)).toList()
        : <Map<String, dynamic>>[];
    if (details.isEmpty) {
      _rows = [
        _RowEditors(
          qrcode: TextEditingController(),
          gross: TextEditingController(),
        ),
      ];
    } else {
      _rows = details
          .map(
            (d) => _RowEditors(
              qrcode: TextEditingController(text: '${d['qrcode'] ?? ''}'),
              gross: TextEditingController(
                text: _numText(d['gross_weight']),
              ),
            ),
          )
          .toList();
    }
  }

  String _numText(dynamic v) {
    final n = double.tryParse('$v');
    if (n == null) return '';
    return n == n.roundToDouble() ? n.toStringAsFixed(0) : n.toStringAsFixed(2);
  }

  @override
  void dispose() {
    for (final r in _rows) {
      r.qrcode.dispose();
      r.gross.dispose();
    }
    super.dispose();
  }

  void _addRow() {
    setState(() {
      _rows.add(
        _RowEditors(
          qrcode: TextEditingController(),
          gross: TextEditingController(),
        ),
      );
    });
  }

  void _removeRow(int index) {
    if (_rows.length <= 1) return;
    setState(() {
      final removed = _rows.removeAt(index);
      removed.qrcode.dispose();
      removed.gross.dispose();
    });
  }

  void _submit() {
    final details = <Map<String, dynamic>>[];
    for (final r in _rows) {
      final gross = double.tryParse(r.gross.text.trim().replaceAll(',', ''));
      if (gross == null || gross < 0.01) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              'กรุณาระบุน้ำหนักรวม (ขยะ+ถัง) ให้ครบทุกแถว',
              style: AppTheme.prompt(fontSize: 13, color: Colors.white),
            ),
          ),
        );
        return;
      }
      details.add({
        'qrcode': r.qrcode.text.trim(),
        'gross_weight': gross,
      });
    }
    Navigator.of(context).pop(details);
  }

  @override
  Widget build(BuildContext context) {
    final name = '${widget.transaction['hospital_name'] ?? ''}'.trim();
    final refNo = '${widget.transaction['ref_no'] ?? ''}'.trim();
    final bottom = MediaQuery.viewInsetsOf(context).bottom;

    return Padding(
      padding: EdgeInsets.only(bottom: bottom),
      child: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            mainAxisSize: MainAxisSize.min,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppTheme.gray300,
                    borderRadius: BorderRadius.circular(999),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Icon(
                    FontAwesomeIcons.penToSquare,
                    size: 16,
                    color: AppTheme.primary700,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'แก้ไขน้ำหนัก',
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.gray900,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                [
                  if (name.isNotEmpty) name,
                  if (refNo.isNotEmpty) refNo,
                ].join(' · '),
                style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
              ),
              const SizedBox(height: 8),
              Text(
                'น้ำหนักรวมต่อถัง (ขยะ + ถัง) — ส่วนต่างชั่งจะคำนวณใหม่หลังบันทึก',
                style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
              ),
              const SizedBox(height: 12),
              for (var i = 0; i < _rows.length; i++) ...[
                Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppTheme.gray50,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: AppTheme.gray200),
                  ),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          Text(
                            'ถัง ${i + 1}',
                            style: AppTheme.prompt(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.gray700,
                            ),
                          ),
                          const Spacer(),
                          if (_rows.length > 1)
                            IconButton(
                              visualDensity: VisualDensity.compact,
                              onPressed: () => _removeRow(i),
                              icon: const Icon(Icons.close, size: 18),
                              color: AppTheme.error,
                            ),
                        ],
                      ),
                      TextField(
                        controller: _rows[i].qrcode,
                        decoration: const InputDecoration(
                          labelText: 'รหัสถัง / QR (ถ้ามี)',
                          border: OutlineInputBorder(),
                          isDense: true,
                        ),
                      ),
                      const SizedBox(height: 8),
                      TextField(
                        controller: _rows[i].gross,
                        keyboardType: const TextInputType.numberWithOptions(
                          decimal: true,
                        ),
                        decoration: const InputDecoration(
                          labelText: 'น้ำหนักรวม (ขยะ+ถัง) กก.',
                          border: OutlineInputBorder(),
                          isDense: true,
                          suffixText: 'กก.',
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              Align(
                alignment: Alignment.centerLeft,
                child: TextButton.icon(
                  onPressed: _addRow,
                  icon: const Icon(Icons.add_circle_outline, size: 18),
                  label: const Text('เพิ่มถัง'),
                ),
              ),
              const SizedBox(height: 8),
              FilledButton(
                onPressed: _submit,
                style: FilledButton.styleFrom(
                  backgroundColor: AppTheme.primary700,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                ),
                child: Text(
                  'บันทึกน้ำหนัก',
                  style: AppTheme.prompt(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: Colors.white,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RowEditors {
  _RowEditors({required this.qrcode, required this.gross});

  final TextEditingController qrcode;
  final TextEditingController gross;
}

Future<String?> showFactoryVisitWeightEditReasonDialog(
  BuildContext context,
) async {
  final ctrl = TextEditingController();
  final reason = await showDialog<String>(
    context: context,
    builder: (ctx) {
      return AlertDialog(
        title: Text(
          'ขอแก้ไขน้ำหนัก',
          style: AppTheme.prompt(fontSize: 16, fontWeight: FontWeight.w700),
        ),
        content: TextField(
          controller: ctrl,
          maxLines: 3,
          maxLength: 500,
          decoration: const InputDecoration(
            hintText: 'เหตุผลที่ต้องแก้ไข (บังคับ)',
            border: OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('ยกเลิก'),
          ),
          FilledButton(
            onPressed: () {
              final t = ctrl.text.trim();
              if (t.isEmpty) return;
              Navigator.pop(ctx, t);
            },
            child: const Text('ส่งคำขอ'),
          ),
        ],
      );
    },
  );
  ctrl.dispose();
  return reason;
}
