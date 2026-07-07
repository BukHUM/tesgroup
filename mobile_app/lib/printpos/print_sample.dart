import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// See [PrintReceipt] — sample print screen stubbed.
class Print extends StatelessWidget {
  final List<Map<String, dynamic>> data;
  const Print(this.data, {super.key});

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'Print (sample)',
      onRefresh: () async {},
      body: TesScrollableForRefresh(
        child: Center(
          child: Text(
            'Stub — ${data.length} rows',
            style: AppTheme.prompt(fontSize: 15, color: AppTheme.gray600),
          ),
        ),
      ),
    );
  }
}
