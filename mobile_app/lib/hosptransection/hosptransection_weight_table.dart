import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bag_collection_lines_table.dart';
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

  static const Color _rowDivider = AppTheme.gray700;
  static const double _fontSize = 13.0;
  static const double _fontSizeData = 11.0;
  static const double _rowIconSize = 18.0;
  static const double _rowIconTap = 28.0;

  @override
  Widget build(BuildContext context) {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    final isBag = TransactionCollectionMode.isBagOnly(parameters.tankcar);
    if (isBag) {
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8),
        child: BagCollectionLinesTable(
          lines: datas,
          onDelete: onDelete,
        ),
      );
    }

    final divider = const BorderSide(color: _rowDivider, width: 1);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8),
      child: SizedBox(
        width: double.infinity,
        child: Table(
          columnWidths: const {
            0: FlexColumnWidth(1.2),
            1: FlexColumnWidth(2.2),
            2: FlexColumnWidth(1.0),
            3: FlexColumnWidth(1.0),
            4: FlexColumnWidth(2.0),
          },
          border: TableBorder(
            horizontalInside: divider,
            bottom: divider,
          ),
          defaultVerticalAlignment: TableCellVerticalAlignment.middle,
          children: [
            TableRow(
              children: [
                _headerCell('ถังขยะ', align: TextAlign.left),
                _headerCell('คิวอาร์โค้ด', align: TextAlign.left),
                _headerCell('นน.ถัง', align: TextAlign.right),
                _headerCell('นน.ขยะ', align: TextAlign.right),
                _headerCell('นน.ถัง+ขยะ', align: TextAlign.left),
              ],
            ),
            for (final data in datas)
              TableRow(
                children: [
                  Row(
                    children: <Widget>[
                      _tankToCarIcon(context, data),
                      SizedBox(
                        width: 14,
                        child: Text(
                          data.seq,
                          style: AppTheme.prompt(fontSize: _fontSizeData),
                          textAlign: TextAlign.right,
                        ),
                      ),
                    ],
                  ),
                  _dataCell(
                    data.qrcode,
                    align: TextAlign.left,
                    onTap: () => appDebugLog('Selected ${data.qrcode}'),
                  ),
                  _dataCell(
                    data.tankweight,
                    align: TextAlign.right,
                    onTap: () => appDebugLog('Selected ${data.tankweight}'),
                  ),
                  _dataCell(
                    data.wasteweight,
                    align: TextAlign.right,
                    onTap: () => appDebugLog('Selected weight'),
                  ),
                  Row(
                    children: <Widget>[
                      Expanded(
                        child: Text(
                          data.tankwasteweight,
                          style: AppTheme.prompt(fontSize: _fontSizeData),
                          textAlign: TextAlign.left,
                          maxLines: 1,
                          softWrap: false,
                          overflow: TextOverflow.visible,
                        ),
                      ),
                      IconButton(
                        padding: EdgeInsets.zero,
                        visualDensity: VisualDensity.compact,
                        constraints: const BoxConstraints(
                          minWidth: _rowIconTap,
                          minHeight: _rowIconTap,
                        ),
                        icon: const Icon(
                          Icons.delete_forever,
                          color: AppTheme.error,
                          size: _rowIconSize,
                        ),
                        onPressed: () => onDelete(data),
                      ),
                    ],
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }

  Widget _headerCell(String text, {required TextAlign align}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 4),
      child: Text(
        text,
        textAlign: align,
        style: AppTheme.prompt(fontSize: _fontSize, color: AppTheme.primary600),
      ),
    );
  }

  Widget _dataCell(
    String text, {
    required TextAlign align,
    VoidCallback? onTap,
  }) {
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
        child: Text(
          text,
          textAlign: align,
          style: AppTheme.prompt(fontSize: _fontSizeData),
        ),
      ),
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
    return SizedBox(
      width: _rowIconTap,
      height: _rowIconTap,
      child: IconButton(
        padding: EdgeInsets.zero,
        visualDensity: VisualDensity.compact,
        constraints: const BoxConstraints(
          minWidth: _rowIconTap,
          minHeight: _rowIconTap,
        ),
        icon: Icon(icon, color: color, size: _rowIconSize),
        onPressed: onPressed,
      ),
    );
  }
}
