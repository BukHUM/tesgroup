import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:share_plus/share_plus.dart';

/// Thermal Bluetooth ESC/POS is still not wired (dependency conflict history).
/// When [data] includes `preview_png_base64` (from Laravel `GET .../documents/a5?doc=receipt`),
/// this screen shows a scrollable PNG preview, **Share** to open another print app,
/// and a notice about Bluetooth POS.
class PrintReceipt extends StatelessWidget {
  final List<Map<String, dynamic>> data;
  const PrintReceipt(this.data, {super.key});

  Uint8List? _previewBytes() {
    if (data.isEmpty) {
      return null;
    }
    final b64 = data.first['preview_png_base64']?.toString();
    if (b64 == null || b64.isEmpty) {
      return null;
    }
    try {
      return base64Decode(b64);
    } catch (_) {
      return null;
    }
  }

  @override
  Widget build(BuildContext context) {
    final preview = _previewBytes();
    final docno = data.isNotEmpty
        ? (data.first['docno']?.toString() ?? '')
        : '';

    final notice = Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Icon(Icons.print_disabled, size: 56, color: AppTheme.primary500),
        const SizedBox(height: 16),
        Text(
          'พิมพ์ตรงไปยังเครื่อง POS ผ่าน Bluetooth (ESC/POS) ยังไม่เปิดใน build นี้',
          textAlign: TextAlign.center,
          style: AppTheme.prompt(fontSize: 14),
        ),
        const SizedBox(height: 12),
        Text(
          'ใช้ปุ่ม «แชร์รูปใบเสร็จ» ด้านล่างเพื่อส่งไฟล์ PNG ไปแอปพิมพ์หรือไดรเวอร์ของเครื่องพิมพ์',
          textAlign: TextAlign.center,
          style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
        ),
        const SizedBox(height: 12),
        Text(
          'รายการข้อมูล: ${data.length} แถว',
          style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
        ),
      ],
    );

    final Widget body;
    if (preview != null) {
      body = SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (docno.isNotEmpty)
              Text(
                'ธุรกรรม: $docno',
                style: AppTheme.prompt(fontWeight: FontWeight.w600),
              ),
            const SizedBox(height: 8),
            DecoratedBox(
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border.all(color: AppTheme.gray200),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Image.memory(preview, fit: BoxFit.contain),
            ),
            const SizedBox(height: 24),
            notice,
          ],
        ),
      );
    } else {
      body = Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: notice,
        ),
      );
    }

    return TesScreenScaffold(
      title: 'พิมพ์ใบเสร็จ',
      body: body,
      bottomNavigationBar: preview != null && preview.isNotEmpty
          ? TesBottomBar(
              child: TesGradientActionButton(
                label: 'แชร์รูปใบเสร็จ (PNG)',
                height: 48,
                gradientColors: const [
                  AppTheme.successDark,
                  AppTheme.successLight,
                ],
                onPressed: () async {
                  final name = docno.isEmpty
                      ? 'TES_receipt.png'
                      : 'TES_receipt_$docno.png';
                  final xf = XFile.fromData(
                    preview,
                    name: name,
                    mimeType: 'image/png',
                  );
                  await Share.shareXFiles([xf], text: 'TES.GROUP receipt');
                },
              ),
            )
          : null,
    );
  }
}
