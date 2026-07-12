import 'package:flutter/material.dart';

import 'firstweight.controller.dart';
import 'firstweight_gradient_button.dart';
import 'firstweight_qr_table.dart';
import 'firstweight_setup_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/app_user_alert.dart';

class FirstWeightComponent {
  static const List<Color> _gradScan = AppGradients.firstWeight;

  Widget setupPanel(
    FirstWeightController contrl,
    void Function(VoidCallback fn) setState,
  ) {
    return FirstWeightSetupPanel(contrl: contrl, setState: setState);
  }

  Widget compTableQrCodeAndWeight(context, contrl, setState) {
    if (!contrl.isSetupComplete) {
      return const SizedBox.shrink();
    }

    return firstWeightQrTable(context, contrl, setState);
  }

  Widget btnScanQrBIN(context, contrl, setState) {
    if (!contrl.isSetupComplete) {
      return const SizedBox.shrink();
    }
    return firstWeightGradientActionButton(
      context: context,
      margin: const EdgeInsets.symmetric(vertical: AppTheme.gapMd),
      onPressed: () async {
        try {
          await contrl.scanQr(context, setState);
        } catch (e, st) {
          await AppFileLogger.instance.log(
            'first-weight: scan button error: $e\n$st',
            level: 'E',
          );
          if (context.mounted) {
            AppUserAlert.toast(
              context,
              'สแกนไม่สำเร็จ: $e',
              tone: AppUserAlertTone.error,
            );
          }
        }
      },
      label: 'สแกนคิวอาร์โค้ดถัง',
      gradientColors: _gradScan,
      leading: Image.asset(
        'images/qrcode-white.png',
        height: 26,
        fit: BoxFit.contain,
      ),
    );
  }
}
