import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// Non-blocking loading hint for list/read screens (replaces full-screen ProgressDialog).
class InlineLoadingBanner extends StatelessWidget {
  const InlineLoadingBanner({
    super.key,
    required this.message,
    this.padding,
  });

  final String message;
  final EdgeInsetsGeometry? padding;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: padding ??
          const EdgeInsets.only(bottom: AppTheme.gapMd),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const SizedBox(
            width: 18,
            height: 18,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 10),
          Text(
            message,
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }
}
