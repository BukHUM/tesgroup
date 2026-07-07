import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';

/// Weight lines table + per-row tank-to-car control.
class HosptransectionWeightTable extends StatelessWidget {
  const HosptransectionWeightTable({
    super.key,
    required this.parameters,
    required this.datas,
    required this.onDelete,
    required this.onChangeTankToCar,
  });

  final HospitalsModel parameters;
  final List<HospTransectionModel> datas;
  final void Function(HospTransectionModel data) onDelete;
  final void Function(HospTransectionModel data) onChangeTankToCar;

  @override
  Widget build(BuildContext context) {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    final isBag = TransactionCollectionMode.isBagOnly(parameters.tankcar);
    const fontSize = 13.0;
    const fontSizeData = 11.0;

    return DataTable(
      headingRowHeight: 40,
      dataRowMinHeight: 30,
      dataRowMaxHeight: 30,
      columnSpacing: 10,
      columns: [
        if (!isBag)
          DataColumn(
            label: Text(
              'ถังขึ้นรถ  #',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
          ),
        DataColumn(
          label: Text(
            isBag ? 'รายการ' : 'คิวอาร์โค้ด',
            style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
          ),
        ),
        if (!isBag)
          DataColumn(
            label: Text(
              'นน.ถัง',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
          ),
        DataColumn(
          label: Text(
            isBag ? 'น้ำหนักรวม' : 'นน.ขยะ',
            style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
          ),
        ),
        if (!isBag)
          DataColumn(
            label: Text(
              'นน.ถัง+ขยะ',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
          ),
        if (isBag)
          DataColumn(
            label: Text(
              '',
              style: AppTheme.prompt(fontSize: fontSize, color: AppTheme.primary600),
            ),
          ),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                if (!isBag)
                  DataCell(
                    Row(
                      children: <Widget>[
                        _tankToCarIcon(context, data),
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
                    onTap: () => appDebugLog('Selected ${data.seq}'),
                  ),
                DataCell(
                  Text(
                    data.qrcode,
                    style: AppTheme.prompt(fontSize: fontSizeData),
                    textAlign: TextAlign.center,
                  ),
                  onTap: () => appDebugLog('Selected ${data.qrcode}'),
                ),
                if (!isBag)
                  DataCell(
                    Text(
                      data.tankweight,
                      style: AppTheme.prompt(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ),
                    onTap: () => appDebugLog('Selected ${data.tankweight}'),
                  ),
                DataCell(
                  Text(
                    isBag ? data.tankwasteweight : data.wasteweight,
                    style: AppTheme.prompt(fontSize: fontSizeData),
                    textAlign: TextAlign.center,
                  ),
                  onTap: () => appDebugLog('Selected weight'),
                ),
                if (!isBag)
                  DataCell(
                    Row(
                      children: <Widget>[
                        Expanded(
                          child: SizedBox(
                            width: 40,
                            child: Text(
                              data.tankwasteweight,
                              style: AppTheme.prompt(fontSize: fontSizeData),
                              textAlign: TextAlign.left,
                            ),
                          ),
                        ),
                        Align(
                          alignment: Alignment.center,
                          child: SizedBox(
                          width: 42,
                          child: IconButton(
                            padding: EdgeInsets.zero,
                            icon: const Icon(
                              Icons.delete_forever,
                              color: AppTheme.error,
                              size: 25,
                            ),
                            onPressed: () => onDelete(data),
                          ),
                          ),
                        ),
                      ],
                    ),
                    onTap: () => appDebugLog('Selected ${data.tankwasteweight}'),
                  ),
                if (isBag)
                  DataCell(
                    IconButton(
                      padding: EdgeInsets.zero,
                      icon: const Icon(
                        Icons.delete_forever,
                        color: AppTheme.error,
                        size: 25,
                      ),
                      onPressed: () => onDelete(data),
                    ),
                  ),
              ],
            ),
          )
          .toList(),
    );
  }

  Widget _tankToCarIcon(BuildContext context, HospTransectionModel data) {
    if (parameters.tankcar == 'X') {
      if (data.moveto == 'car') {
        return _iconButton(
          Icons.local_shipping,
          AppTheme.primary600,
          () => onChangeTankToCar(data),
        );
      }
      return _iconButton(
        Icons.report,
        AppTheme.warning,
        () {
          appDebugLog('****');
          appDebugLog(data.moveto);
          onChangeTankToCar(data);
        },
      );
    }
    if (parameters.tankcar == 'Y') {
      return _iconButton(
        Icons.local_shipping,
        AppTheme.primary600,
        () {
          Services().alertOK(
            context,
            'ผิดพลาด!!!',
            'ระบบถูกต้้งค่า-ต้องขนย้ายถังขึ้นรถ!!!',
          );
          appDebugLog(data.moveto);
        },
      );
    }
    if (parameters.tankcar == 'N') {
      return _iconButton(
        Icons.report,
        AppTheme.warning,
        () {
          Services().alertOK(
            context,
            'ผิดพลาด!!!',
            'ระบบถูกต้้งค่า-ไม่อนุญาตขนย้ายถัง!!!',
          );
          appDebugLog(data.moveto);
        },
      );
    }
    return _iconButton(
      Icons.report,
      AppTheme.warning,
      () {
        Services().alertOK(
          context,
          'ผิดพลาด!!!',
          'ไม่พบการตั้งค่าโปรดติดต่อออฟฟิต!!!',
        );
        appDebugLog(data.moveto);
      },
    );
  }

  Widget _iconButton(IconData icon, Color color, VoidCallback onPressed) {
    return Container(
      width: 49,
      alignment: Alignment.center,
      child: IconButton(
        padding: EdgeInsets.zero,
        icon: Icon(icon, color: color, size: 25),
        onPressed: onPressed,
      ),
    );
  }
}
