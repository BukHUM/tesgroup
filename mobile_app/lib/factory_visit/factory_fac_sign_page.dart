import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:signature/signature.dart';

/// Result from [FactoryFacSignPage] — capture only; caller posts approve.
class FactoryFacSignResult {
  const FactoryFacSignResult({
    required this.signName,
    required this.pngBytes,
  });

  final String signName;
  final Uint8List pngBytes;

  String get base64 => base64Encode(pngBytes);
}

/// Pad for factory ops approve — pops [FactoryFacSignResult] or null on cancel.
class FactoryFacSignPage extends StatefulWidget {
  const FactoryFacSignPage({
    super.key,
    this.initialSignName = '',
  });

  final String initialSignName;

  @override
  State<FactoryFacSignPage> createState() => _FactoryFacSignPageState();
}

class _FactoryFacSignPageState extends State<FactoryFacSignPage> {
  late final TextEditingController _nameCtrl;
  final SignatureController _controller = SignatureController(
    penStrokeWidth: 5,
    penColor: AppTheme.primary700,
    exportBackgroundColor: Colors.transparent,
  );

  @override
  void initState() {
    super.initState();
    _nameCtrl = TextEditingController(text: widget.initialSignName);
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _controller.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_controller.isEmpty) {
      await Services().alertOK(context, 'แจ้งเตือน', 'โปรดลงลายเซ็นก่อน');
      return;
    }
    final name = _nameCtrl.text.trim();
    if (name.isEmpty) {
      await Services().alertOK(context, 'แจ้งเตือน', 'โปรดกรอกชื่อตัวบรรจงก่อน');
      return;
    }
    final bytes = await _controller.toPngBytes();
    if (!mounted) return;
    if (bytes == null || bytes.isEmpty) {
      await Services().alertOK(context, 'ผิดพลาด', 'ไม่สามารถอ่านลายเซ็นได้');
      return;
    }
    Navigator.of(context).pop(FactoryFacSignResult(signName: name, pngBytes: bytes));
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ลงลายเซ็นต์เจ้าหน้าที่โรงกำจัด',
      body: ListView(
        physics: tesRefreshScrollPhysics,
        padding: const EdgeInsets.only(bottom: 24),
        children: <Widget>[
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.business_outlined,
                  size: 28,
                  color: AppTheme.primary600,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'ลายเซ็นนี้จะใช้กับทุกรายการที่อนุมัติในรอบนี้ (ต.ช. ส่วนสถานที่กำจัด)',
                    style: AppTheme.prompt(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.gray700,
                      height: 1.35,
                    ),
                  ),
                ),
              ],
            ),
          ),
          Signature(
            controller: _controller,
            height: MediaQuery.of(context).size.height / 2.5,
            backgroundColor: AppTheme.gray200,
          ),
          Container(
            color: AppTheme.gray200,
            padding: const EdgeInsets.fromLTRB(15, 0, 15, 15),
            child: TextField(
              controller: _nameCtrl,
              decoration: InputDecoration(
                isDense: true,
                labelText: 'กรอกชื่อตัวบรรจง..ที่นี่...',
                labelStyle: AppTheme.prompt(
                  fontSize: 14,
                  color: AppTheme.gray600,
                ),
              ),
            ),
          ),
          const SizedBox(height: 15),
          Container(
            decoration: const BoxDecoration(color: AppTheme.gray800),
            padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 12),
            child: Row(
              children: <Widget>[
                Expanded(
                  child: TextButton.icon(
                    onPressed: _submit,
                    icon: const Icon(Icons.check_circle_outline, size: 22),
                    label: Text(
                      'ตกลง',
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    style: TextButton.styleFrom(
                      foregroundColor: AppTheme.primary400,
                      padding: const EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ),
                Expanded(
                  child: TextButton.icon(
                    onPressed: () => setState(() => _controller.clear()),
                    icon: const Icon(Icons.refresh_rounded, size: 22),
                    label: Text(
                      'เคลียร์',
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    style: TextButton.styleFrom(
                      foregroundColor: Colors.white70,
                      padding: const EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
