import 'package:flutter/material.dart';
import 'package:flutterapp/damage/damage.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class DamageComponents {
  Widget tableQrCodeAndWeight(context, contrl, setState) {
    final List<DamageModel> datas = <DamageModel>[];
    datas.addAll(contrl.datas);

    const double fontSize = 12;
    const double fontSizeData = 11;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            0,
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
          ),
          child: Text(
            'รายการถังชำรุด / รออนุมัติจำหน่าย',
            style: AppTheme.prompt(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: AppTheme.gray600,
            ),
          ),
        ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: DataTable(
            headingRowHeight: 40,
            dataRowMinHeight: 30,
            dataRowMaxHeight: 36,
            columnSpacing: 9,
            headingTextStyle: AppTheme.prompt(
              fontSize: fontSize,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary600,
            ),
            columns: const [
              DataColumn(
                label: Text('ภาพถ่าย'),
                numeric: false,
              ),
              DataColumn(
                label: Text('คิวอาร์โค้ด'),
                numeric: false,
              ),
              DataColumn(
                label: Text('นน.ถัง'),
                numeric: false,
              ),
              DataColumn(
                label: Text('วันที่แจ้ง'),
                numeric: false,
              ),
              DataColumn(
                label: Text('ลบ'),
                numeric: false,
              ),
            ],
            rows: datas
                .map(
                  (data) => DataRow(
                    cells: [
                      DataCell(
                        Row(
                          children: <Widget>[
                            SizedBox(
                              width: 35,
                              child: iconCamera(contrl, context, data, setState),
                            ),
                            const SizedBox(width: 5),
                            Text(
                              '#${data.seq}',
                              style: AppTheme.prompt(
                                fontSize: fontSizeData,
                                color: AppTheme.gray700,
                              ),
                              textAlign: TextAlign.center,
                            ),
                          ],
                        ),
                        onTap: () {
                          appDebugLog('Selected ${data.seq}');
                        },
                      ),
                      DataCell(
                        Text(
                          data.qrcode,
                          style: AppTheme.prompt(
                            fontSize: fontSizeData,
                            color: AppTheme.gray700,
                          ),
                          textAlign: TextAlign.center,
                        ),
                        onTap: () {
                          appDebugLog('Selected ${data.qrcode}');
                        },
                      ),
                      DataCell(
                        Text(
                          data.tankweight,
                          style: AppTheme.prompt(
                            fontSize: fontSizeData,
                            color: AppTheme.gray700,
                          ),
                          textAlign: TextAlign.center,
                        ),
                        onTap: () {
                          appDebugLog('Selected ${data.tankweight}');
                        },
                      ),
                      DataCell(
                        SizedBox(
                          width: 110,
                          child: Text(
                            data.createdate,
                            style: AppTheme.prompt(
                              fontSize: fontSizeData,
                              color: AppTheme.gray700,
                            ),
                            textAlign: TextAlign.left,
                          ),
                        ),
                        onTap: () {
                          appDebugLog('Selected ${data.createdate}');
                        },
                      ),
                      DataCell(
                        SizedBox(
                          width: 30,
                          child: IconButton(
                            padding: EdgeInsets.zero,
                            icon: iconDelete(data),
                            onPressed: () {
                              contrl.deleteQrCodeScan(context, data, setState);
                            },
                          ),
                        ),
                      ),
                    ],
                  ),
                )
                .toList(),
          ),
        ),
      ],
    );
  }

  Widget iconDelete(DamageModel data) {
    if (data.status == '1') {
      return const Icon(Icons.delete_forever, color: AppTheme.error, size: 24);
    }
    return const Icon(Icons.query_builder, color: AppTheme.gray600, size: 25);
  }

  Widget iconCamera(contrl, context, data, setState) {
    return IconButton(
      padding: EdgeInsets.zero,
      icon: const Icon(Icons.photo_camera, color: Colors.orange, size: 22),
      onPressed: () {
        contrl.gotoCaptureBinPage(context, data, setState);
      },
    );
  }

  Widget btnScanQrBIN(context, contrl, setState) {
    return TesGradientActionButton(
      label: 'สแกนคิวอาร์โค้ด',
      height: 56,
      gradientColors: const [
        Color(0xFFCA0000),
        Color(0xFFFF0000),
        Color(0xFFFF5555),
      ],
      onPressed: () {
        contrl.scanQr(context, setState);
      },
    );
  }
}
