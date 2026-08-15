import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_cancel_request.dart';
import 'package:flutterapp/theme/app_theme.dart';

Future<({String code, String note})?> showCollectionCancelReasonSheet(
  BuildContext context,
) {
  return showModalBottomSheet<({String code, String note})>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) => const _CollectionCancelReasonSheet(),
  );
}

class _CollectionCancelReasonSheet extends StatefulWidget {
  const _CollectionCancelReasonSheet();

  @override
  State<_CollectionCancelReasonSheet> createState() =>
      _CollectionCancelReasonSheetState();
}

class _CollectionCancelReasonSheetState
    extends State<_CollectionCancelReasonSheet> {
  String? _code;
  final _note = TextEditingController();

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  bool get _canSubmit {
    final code = _code;
    if (code == null || code.isEmpty) return false;
    final opt = CollectionCancelReasonOption.byCode(code);
    if (opt != null && opt.noteRequired && _note.text.trim().isEmpty) {
      return false;
    }
    return true;
  }

  @override
  Widget build(BuildContext context) {
    // viewInsets = คีย์บอร์ด · viewPadding = แถบนำทาง Android (edge-to-edge)
    final keyboard = MediaQuery.viewInsetsOf(context).bottom;
    final safeBottom = MediaQuery.viewPaddingOf(context).bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(20, 16, 20, 20 + keyboard + safeBottom),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Center(
            child: Container(
              width: 36,
              height: 4,
              decoration: BoxDecoration(
                color: AppTheme.gray300,
                borderRadius: BorderRadius.circular(99),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            'ขอยกเลิกงานเก็บขน',
            style: AppTheme.prompt(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: AppTheme.gray900,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'งานยังไม่ถูกยกเลิกจนกว่าฝ่ายปฏิบัติการโรงจะอนุมัติ',
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
          ),
          const SizedBox(height: 16),
          for (final opt in CollectionCancelReasonOption.defaults)
            RadioListTile<String>(
              value: opt.code,
              groupValue: _code,
              onChanged: (v) => setState(() => _code = v),
              title: Text(
                opt.label,
                style: AppTheme.prompt(
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                ),
              ),
              contentPadding: EdgeInsets.zero,
              dense: true,
            ),
          TextField(
            controller: _note,
            maxLength: 500,
            maxLines: 3,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(
              labelText: _code == 'other'
                  ? 'ระบุเหตุผล (บังคับ)'
                  : 'หมายเหตุ (ถ้ามี)',
              labelStyle: AppTheme.prompt(fontSize: 13),
              border: const OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 12),
          FilledButton(
            onPressed: _canSubmit
                ? () => Navigator.pop(context, (
                      code: _code!,
                      note: _note.text.trim(),
                    ))
                : null,
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFFC62828),
              disabledBackgroundColor: AppTheme.gray200,
              padding: const EdgeInsets.symmetric(vertical: 14),
            ),
            child: Text(
              'ส่งคำขอยกเลิก',
              style: AppTheme.prompt(
                fontSize: 15,
                fontWeight: FontWeight.w700,
                color: Colors.white,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
