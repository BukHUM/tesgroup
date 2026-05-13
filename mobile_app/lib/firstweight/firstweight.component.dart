import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import 'firstweight.model.dart';
import 'hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/theme/app_theme.dart';

class FirstWeightComponent {
  static const List<Color> _gradHospital = [
    Color(0xFF059669),
    Color(0xFF34D399),
  ];
  static const List<Color> _gradOnSite = [
    AppTheme.primary700,
    AppTheme.primary500,
  ];
  static const List<Color> _gradScan = [
    Color(0xFF5B21B6),
    Color(0xFF7C3AED),
  ];

  /// Primary actions — same visual language as home menu tiles.
  Widget _gradientActionButton({
    required BuildContext context,
    required VoidCallback onPressed,
    required String label,
    required List<Color> gradientColors,
    IconData? icon,
    Widget? leading,
    EdgeInsetsGeometry? margin,
  }) {
    assert(icon != null || leading != null);
    return Padding(
      padding: margin ?? EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
        child: Material(
          elevation: 1,
          shadowColor: Colors.black.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          child: InkWell(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            onTap: onPressed,
            splashColor: Colors.white.withValues(alpha: 0.2),
            highlightColor: Colors.white.withValues(alpha: 0.12),
            child: Ink(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                gradient: LinearGradient(
                  begin: Alignment.centerLeft,
                  end: Alignment.centerRight,
                  colors: gradientColors,
                ),
              ),
              child: SizedBox(
                width: double.infinity,
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 14,
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      if (leading != null) ...[
                        leading,
                        const SizedBox(width: 10),
                      ] else if (icon != null) ...[
                        Icon(icon, color: Colors.white, size: 22),
                        const SizedBox(width: 10),
                      ],
                      Flexible(
                        child: Text(
                          label,
                          textAlign: TextAlign.center,
                          style: GoogleFonts.prompt(
                            fontSize: 16,
                            fontWeight: FontWeight.w600,
                            color: Colors.white,
                            height: 1.25,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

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

    if (showdata == false) {
      return const SizedBox.shrink();
    } else {
      FirstWeightHospitalModel host;
      host = contrl.host;

      if (host.hospitalname != '') {
        return tableQrCodeAndWeight(context, contrl, setState);
      } else {
        if (contrl.paramsdatatype == 'setposition') {
          return const SizedBox.shrink();
        } else {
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
      }
    }
  }

  Widget tableQrCodeAndWeight(context, contrl, setState) {
    bool showdata = true;
    if (contrl.host.hospitalname == '' ||
        contrl.host.onsitename == '' ||
        contrl.host.onsitename.toString() == 'null') {
      showdata = false;
    }
    if (contrl.paramsdatatype == 'setposition') {
      showdata = true;
    }

    if (showdata == false) {
      return const SizedBox.shrink();
    } else {
      List<FirstWeightModel> datas = <FirstWeightModel>[];
      datas.addAll(contrl.datas);

      const double fontSize = 12;
      const double fontSizeData = 11;
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: AppTheme.gapSm),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.only(bottom: AppTheme.gapSm),
              child: Text(
                'รายการน้ำหนักถังตามคิวอาร์โค้ด',
                style: AppTheme.prompt(
                  color: AppTheme.gray600,
                  fontWeight: FontWeight.w600,
                ),
                textAlign: TextAlign.center,
              ),
            ),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: DataTable(
                headingRowHeight: 40,
                dataRowMinHeight: 36,
                dataRowMaxHeight: 44,
                columnSpacing: 12,
                columns: [
                  DataColumn(
                    label: Text(
                      '#',
                      style: AppTheme.prompt(
                        fontSize: fontSize,
                        color: AppTheme.success,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'คิวอาร์โค้ด',
                      style: AppTheme.prompt(
                        fontSize: fontSize,
                        color: AppTheme.success,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'นน.ถัง',
                      style: AppTheme.prompt(
                        fontSize: fontSize,
                        color: AppTheme.success,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'วันที่บันทึก',
                      style: AppTheme.prompt(
                        fontSize: fontSize,
                        color: AppTheme.success,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'ลบ',
                      style: AppTheme.prompt(
                        fontSize: fontSize,
                        color: AppTheme.success,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
                rows: datas.map(
                  (data) => DataRow(
                    cells: [
                      DataCell(
                        Text(
                          data.seq,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        Text(
                          data.qrcode,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        Text(
                          data.tankweight,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        Text(
                          data.createdate,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        IconButton(
                          padding: EdgeInsets.zero,
                          constraints: const BoxConstraints(
                            minWidth: 40,
                            minHeight: 40,
                          ),
                          icon: const Icon(
                            Icons.delete_outline_rounded,
                            color: AppTheme.error,
                            size: 22,
                          ),
                          tooltip: 'ลบ',
                          onPressed: () {
                            contrl.deleteQrCodeScan(context, data, setState);
                          },
                        ),
                      ),
                    ],
                  ),
                ).toList(),
              ),
            ),
          ],
        ),
      );
    }
  }

  Widget btnSearchHospital(context, contrl, setState) {
    if (contrl.host.hospitalname != '') {
      return const SizedBox.shrink();
    } else {
      return _gradientActionButton(
        context: context,
        onPressed: () {
          contrl.gotoSelectHospitalPage(context, setState, 'hos');
        },
        label: contrl.txtOnSite,
        gradientColors: _gradHospital,
        icon: Icons.business_rounded,
      );
    }
  }

  Widget btnSearchOnSite(context, contrl, setState) {
    if (contrl.paramsdatatype == 'setposition') {
      return const SizedBox.shrink();
    }
    if (contrl.host.onsitename != '') {
      return const SizedBox.shrink();
    } else {
      return _gradientActionButton(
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
  }

  Widget txtBinNumber(context, contrl, setState) {
    if (contrl.host.hospitalname == '' || contrl.host.onsitename == '') {
      return const SizedBox.shrink();
    } else {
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

    if (showdata == false) {
      return const SizedBox.shrink();
    } else {
      return _gradientActionButton(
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
}
