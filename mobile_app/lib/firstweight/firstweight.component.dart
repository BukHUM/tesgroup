import 'package:flutter/material.dart';

import 'firstweight.controller.dart';
import 'firstweight_gradient_button.dart';
import 'firstweight_qr_table.dart';
import 'firstweight_setup_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';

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

  Widget txtBinNumber(context, contrl, setState) {
    if (!contrl.isSetupComplete || contrl.isSetPosition) {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        0,
      ),
      child: TextField(
        controller: contrl.fieldBinNumber,
        textAlign: TextAlign.center,
        style: AppTheme.prompt(fontSize: 16),
        decoration: InputDecoration(
          labelText: 'กรอกเบอร์ถัง',
          labelStyle: AppTheme.prompt(
            color: AppTheme.gray600,
            fontWeight: FontWeight.w500,
          ),
          floatingLabelStyle: AppTheme.prompt(
            color: AppTheme.primary600,
            fontWeight: FontWeight.w600,
          ),
          filled: true,
          fillColor: Colors.white,
          contentPadding: const EdgeInsets.symmetric(
            horizontal: 16,
            vertical: 14,
          ),
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            borderSide: const BorderSide(color: AppTheme.gray200),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            borderSide: const BorderSide(color: AppTheme.gray200),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            borderSide: const BorderSide(color: AppTheme.primary500, width: 1.5),
          ),
        ),
      ),
    );
  }

  Widget btnScanQrBIN(context, contrl, setState) {
    if (!contrl.isSetupComplete) {
      return const SizedBox.shrink();
    }
    return firstWeightGradientActionButton(
      context: context,
      margin: const EdgeInsets.symmetric(vertical: AppTheme.gapMd),
      onPressed: () {
        contrl.scanQr(context, setState);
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
