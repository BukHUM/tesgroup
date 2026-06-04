import 'package:flutter/material.dart';

import 'firstweight_gradient_button.dart';
import 'firstweight_qr_table.dart';
import 'hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/theme/app_theme.dart';

class FirstWeightComponent {
  static const List<Color> _gradHospital = AppGradients.hospital;
  static const List<Color> _gradOnSite = AppGradients.factory;
  static const List<Color> _gradScan = AppGradients.firstWeight;

  Widget compLblHospitalName(FirstWeightHospitalModel hos) {
    String hosName = '';
    if (hos.hospitalname != '') {
      hosName = hos.hospitalname;
    }

    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: Text(
        hosName,
        style: AppTheme.prompt(
          fontSize: 18,
          color: AppTheme.primary600,
          fontWeight: FontWeight.w600,
        ),
        textAlign: TextAlign.center,
      ),
    );
  }

  Widget compTableQrCodeAndWeight(context, contrl, setState) {
    bool showdata = true;
    if (contrl.host.hospitalname == '' || contrl.host.onsitename == '') {
      showdata = false;
    }
    if (contrl.paramsdatatype == 'setposition') {
      showdata = true;
    }

    if (!showdata) {
      return const SizedBox.shrink();
    }

    final host = contrl.host;

    if (host.hospitalname != '') {
      return firstWeightQrTable(context, contrl, setState);
    }
    if (contrl.paramsdatatype == 'setposition') {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: AppTheme.screenPaddingH,
      ),
      child: Center(
        heightFactor: 4.0,
        child: Text(
          'โปรดเลือกหน่วยงาน-เจ้าของถังมูลฝอย\nเลือกสายงาน-ที่ใช้ถังกลุ่มนี้',
          style: AppTheme.prompt(
            color: AppTheme.error,
            fontSize: 16,
            height: 1.35,
          ),
          textAlign: TextAlign.center,
        ),
      ),
    );
  }

  Widget btnSearchHospital(context, contrl, setState) {
    if (contrl.host.hospitalname != '') {
      return const SizedBox.shrink();
    }
    return firstWeightGradientActionButton(
      context: context,
      onPressed: () {
        contrl.gotoSelectHospitalPage(context, setState, 'hos');
      },
      label: contrl.txtOnSite,
      gradientColors: _gradHospital,
      icon: Icons.business_rounded,
    );
  }

  Widget btnSearchOnSite(context, contrl, setState) {
    if (contrl.paramsdatatype == 'setposition') {
      return const SizedBox.shrink();
    }
    if (contrl.host.onsitename != '') {
      return const SizedBox.shrink();
    }
    return firstWeightGradientActionButton(
      context: context,
      margin: const EdgeInsets.only(top: AppTheme.gapMd),
      onPressed: () {
        contrl.gotoSelectHospitalPage(context, setState, 'onsite');
      },
      label: 'สายงาน (ที่ใช้ถังกลุ่มนี้)',
      gradientColors: _gradOnSite,
      icon: Icons.work_outline_rounded,
    );
  }

  Widget txtBinNumber(context, contrl, setState) {
    if (contrl.host.hospitalname == '' || contrl.host.onsitename == '') {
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
    bool showdata = true;
    if (contrl.host.hospitalname == '' || contrl.host.onsitename == '') {
      showdata = false;
    }
    if (contrl.paramsdatatype == 'setposition' &&
        contrl.host.hospitalname != '') {
      showdata = true;
    }

    if (!showdata) {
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
