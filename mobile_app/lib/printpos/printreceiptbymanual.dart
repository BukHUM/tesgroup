import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// See [PrintReceipt] — Bluetooth ESC/POS stubbed until deps are compatible.
class PrintReceiptByManual extends StatelessWidget {
  final String hosID;
  const PrintReceiptByManual(this.hosID, {super.key});

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'พิมพ์ใบเสร็จ (Manual)',
      onRefresh: () async {},
      body: TesScrollableForRefresh(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
              Icon(Icons.print_disabled, size: 56, color: AppTheme.primary500),
              const SizedBox(height: 16),
              Text(
                'การพิมพ์ผ่าน Bluetooth POS ถูกปิดชั่วคราว',
                textAlign: TextAlign.center,
                style: AppTheme.prompt(fontSize: 14),
              ),
              const SizedBox(height: 8),
              Text('hosID: $hosID', style: AppTheme.prompt(color: AppTheme.gray600)),
            ],
          ),
        ),
      ),
      ),
    );
  }
}
