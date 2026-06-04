import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_session.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// QR + weight fields and scale/save actions.
class HosptransectionEnterDataFormCard extends StatelessWidget {
  const HosptransectionEnterDataFormCard({
    super.key,
    required this.session,
    required this.onReadScale,
    required this.onSave,
  });

  final HosptransectionEnterDataSession session;
  final VoidCallback onReadScale;
  final VoidCallback onSave;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.fromLTRB(15, 10, 15, 0),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(15, 10, 15, 15),
        child: Column(
          children: <Widget>[
            Text(
              'เพิ่มรายการเก็บขน (คีย์มือ)',
              style: AppTheme.prompt(fontSize: 14),
            ),
            if (session.isSaving)
              const Padding(
                padding: EdgeInsets.only(top: 8),
                child: InlineLoadingBanner(message: 'กำลังบันทึก…'),
              ),
            _field(
              session.fieldQrcode,
              'กรอกคิวอาร์โค้ด',
            ),
            _field(
              session.fieldWeight,
              'กรอกน้ำหนัก',
              keyboardType: TextInputType.number,
            ),
            const SizedBox(height: 12),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Expanded(
                  child: TesGradientActionButton(
                    label: 'นน.บนเครื่องชั่ง',
                    height: 48,
                    gradientColors: const [
                      AppTheme.primary700,
                      AppTheme.primary500,
                    ],
                    onPressed: onReadScale,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TesGradientActionButton(
                    label: 'บันทึกข้อมูล',
                    height: 48,
                    gradientColors: AppGradients.hospital,
                    onPressed: onSave,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _field(
    TextEditingController controller,
    String label, {
    TextInputType? keyboardType,
  }) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(15, 0, 15, 0),
      child: TextField(
        controller: controller,
        keyboardType: keyboardType,
        decoration: InputDecoration(
          labelText: label,
          labelStyle: AppTheme.prompt(color: AppTheme.success),
        ),
      ),
    );
  }
}
