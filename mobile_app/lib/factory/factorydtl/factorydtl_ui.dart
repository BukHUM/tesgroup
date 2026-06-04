import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

class FactoryDtlLoadingBanner extends StatelessWidget {
  const FactoryDtlLoadingBanner({super.key});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const SizedBox(
            width: 16,
            height: 16,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(
            'กำลังโหลดรายการ…',
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }
}

class FactoryDtlWeightTable extends StatelessWidget {
  const FactoryDtlWeightTable({
    super.key,
    required this.datas,
  });

  final List<HospTransectionModel> datas;

  @override
  Widget build(BuildContext context) {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    const fontSize = 13.0;
    const fontSizeData = 11.0;

    return DataTable(
      headingRowHeight: 40,
      dataRowMinHeight: 30,
      dataRowMaxHeight: 30,
      columnSpacing: 10.0,
      columns: [
        DataColumn(
          label: Text(
            'ถังขึ้นรถ  #',
            style: GoogleFonts.prompt(
              fontSize: fontSize,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary600,
            ),
          ),
        ),
        DataColumn(
          label: Text(
            'คิวอาร์โค้ด',
            style: GoogleFonts.prompt(
              fontSize: fontSize,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary600,
            ),
          ),
        ),
        DataColumn(
          label: Text(
            'นน.ถัง',
            style: GoogleFonts.prompt(
              fontSize: fontSize,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary600,
            ),
          ),
        ),
        DataColumn(
          label: Text(
            'นน.ขยะ',
            style: GoogleFonts.prompt(
              fontSize: fontSize,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary600,
            ),
          ),
        ),
        DataColumn(
          label: Text(
            'นน.ถัง+ขยะ',
            style: GoogleFonts.prompt(
              fontSize: fontSize,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary600,
            ),
          ),
        ),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                  Row(
                    children: <Widget>[
                      _iconChangeTankToCar(),
                      SizedBox(
                        width: 14,
                        child: Text(
                          data.seq,
                          style: AppTheme.prompt(fontSize: fontSizeData),
                          textAlign: TextAlign.right,
                        ),
                      ),
                    ],
                  ),
                ),
                DataCell(
                  Text(
                    data.qrcode,
                    style: AppTheme.prompt(fontSize: fontSizeData),
                    textAlign: TextAlign.center,
                  ),
                ),
                DataCell(
                  Text(
                    data.tankweight,
                    style: AppTheme.prompt(fontSize: fontSizeData),
                    textAlign: TextAlign.center,
                  ),
                ),
                DataCell(
                  Text(
                    data.wasteweight,
                    style: AppTheme.prompt(fontSize: fontSizeData),
                    textAlign: TextAlign.center,
                  ),
                ),
                DataCell(_tankWasteWeightCell(data, fontSizeData)),
              ],
            ),
          )
          .toList(),
    );
  }

  static Widget _tankWasteWeightCell(
    HospTransectionModel data,
    double fontSizeData,
  ) {
    if (int.parse(data.tankcar) > 0) {
      return Text(
        '${data.tankwasteweight} *',
        style: AppTheme.prompt(fontSize: fontSizeData),
        textAlign: TextAlign.left,
      );
    }
    return Text(
      data.tankwasteweight,
      style: AppTheme.prompt(fontSize: fontSizeData),
      textAlign: TextAlign.left,
    );
  }

  static Widget _iconChangeTankToCar() {
    return SizedBox(
      width: 49,
      child: IconButton(
        padding: EdgeInsets.zero,
        icon: const Icon(
          Icons.local_shipping,
          color: AppTheme.primary600,
          size: 25,
        ),
        onPressed: () {},
      ),
    );
  }
}

class FactoryDtlSignBar extends StatelessWidget {
  const FactoryDtlSignBar({
    super.key,
    required this.parameters,
    required this.resultTransectionEMP,
    required this.tankcarError,
    required this.onAfterSign,
  });

  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  final int tankcarError;
  final VoidCallback onAfterSign;

  @override
  Widget build(BuildContext context) {
    return TesBottomBar(
      child: Row(
        children: <Widget>[
          const SizedBox(width: 2),
          Expanded(
            child: TesGradientActionButton(
              height: 52,
              label: 'ลายเซ็นต์',
              subtitle: 'จนท.โรงงานกำจัดมูลฝอย',
              gradientColors: const [
                Color(0xFFF59E0B),
                Color(0xFFFBBF24),
              ],
              onPressed: () {
                if (tankcarError > 0) {
                  Services().alertOK(
                    context,
                    'ถังศูนย์กำจัด!!!',
                    'จำนวนถังลงศูนย์ไม่ครบ ($tankcarError ถัง)!!!',
                  );
                  return;
                }
                Navigator.of(context)
                    .push(
                      MaterialPageRoute<void>(
                        builder: (_) => SignaturePage(
                          parameters: parameters,
                          signatueType: 'fac',
                          resultTransectionEMP: resultTransectionEMP,
                        ),
                      ),
                    )
                    .then((Object? value) {
                      if (value != 'OK') {
                        onAfterSign();
                      }
                    });
              },
            ),
          ),
          const SizedBox(width: 2),
        ],
      ),
    );
  }
}
