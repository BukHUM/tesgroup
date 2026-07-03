import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services_models.dart';
import 'package:flutterapp/utils/thai_date_format.dart';

mixin CheckInPrepareComponentTables {
  Widget dataTableCheckINByType(
    List<MapDataLocalCheckIN> datas,
    String dataType,
    String nameColumnLabel,
    BuildContext context,
  ) {
    final rows = datas.where((d) => d.dataType == dataType).toList();
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }
    return _checkInDataTable(rows, nameColumnLabel, context);
  }

  Widget dataTableCheckINEmployees(
    List<MapDataLocalCheckIN> datas,
    BuildContext context,
  ) {
    final rows = datas.where((d) => d.dataType == 'emp').toList();
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }
    return _checkInEmployeeDataTable(rows, context);
  }

  Widget dataTableCheckINVehicle(
    List<MapDataLocalCheckIN> datas,
    BuildContext context,
  ) {
    return dataTableCheckINByType(
      datas,
      'car',
      'ทะเบียนรถ',
      context,
    );
  }

  Widget dataTableCheckINEquipment(
    List<MapDataLocalCheckIN> datas,
    BuildContext context,
  ) {
    return dataTableCheckINByType(
      datas,
      'other',
      'อุปกรณ์',
      context,
    );
  }

  Widget _emptyTablePlaceholder() {
    return Text(
      '— ยังไม่มีรายการ —',
      style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
    );
  }

  Widget _checkInEmployeeDataTable(
    List<MapDataLocalCheckIN> datas,
    BuildContext context,
  ) {
    return LayoutBuilder(
      builder: (context, constraints) {
        return ClipRRect(
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: ConstrainedBox(
              constraints: BoxConstraints(minWidth: constraints.maxWidth),
              child: DataTable(
                headingRowHeight: 28,
                dataRowMinHeight: 26,
                dataRowMaxHeight: 32,
                columnSpacing: 10,
                horizontalMargin: 8,
                columns: [
                  _tableHeader('ชื่อพนักงาน'),
                  _tableHeader('ตำแหน่ง'),
                  _tableHeader('วัน-เวลาที่สแกน'),
                ],
                rows: datas
                    .map(
                      (MapDataLocalCheckIN data) => DataRow(
                        cells: [
                          DataCell(
                            Text(
                              data.fullname,
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                          DataCell(
                            Text(
                              data.position.trim().isNotEmpty
                                  ? data.position.trim()
                                  : '—',
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.gray700,
                              ),
                            ),
                          ),
                          DataCell(
                            Text(
                              ThaiDateFormat.formatScanDateTime(data.checkin),
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                        ],
                      ),
                    )
                    .toList(),
              ),
            ),
          ),
        );
      },
    );
  }

  DataColumn _tableHeader(String label) {
    return DataColumn(
      label: Text(
        label,
        style: AppTheme.prompt(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: AppTheme.gray700,
        ),
      ),
    );
  }

  Widget _checkInDataTable(
    List<MapDataLocalCheckIN> datas,
    String nameColumnLabel,
    BuildContext context,
  ) {
    return LayoutBuilder(
      builder: (context, constraints) {
        return ClipRRect(
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: ConstrainedBox(
              constraints: BoxConstraints(minWidth: constraints.maxWidth),
              child: DataTable(
                headingRowHeight: 28,
                dataRowMinHeight: 26,
                dataRowMaxHeight: 26,
                columnSpacing: 12,
                horizontalMargin: 8,
                columns: [
                  _tableHeader(nameColumnLabel),
                  _tableHeader('วัน-เวลาที่สแกน'),
                ],
                rows: datas
                    .map(
                      (MapDataLocalCheckIN data) => DataRow(
                        cells: [
                          DataCell(
                            Text(
                              data.fullname,
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                          DataCell(
                            Text(
                              ThaiDateFormat.formatScanDateTime(data.checkin),
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                        ],
                      ),
                    )
                    .toList(),
              ),
            ),
          ),
        );
      },
    );
  }

  Widget dataTableBIN(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        Text(
          'ในโรงกำจัด',
          style: AppTheme.prompt(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: AppTheme.success,
          ),
        ),
        const SizedBox(height: AppTheme.gapSm),
        _tankDataTable(
          context: context,
          rows: _numberedTankRows(
            contrl.dataBin.group1,
            skipPlaceholderId: true,
          ),
          accentColor: AppTheme.successDark,
        ),
        const SizedBox(height: AppTheme.gapMd),
        Text(
          'ในรถเก็บขน',
          style: AppTheme.prompt(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: AppTheme.primary600,
          ),
        ),
        const SizedBox(height: AppTheme.gapSm),
        _tankDataTable(
          context: context,
          rows: _numberedTankRows(contrl.dataBin.group2),
          accentColor: AppTheme.primary600,
          highlightNewScans: true,
        ),
      ],
    );
  }

  List<TankChangeServiceModel> _numberedTankRows(
    List<TankChangeServiceModel> source, {
    bool skipPlaceholderId = false,
  }) {
    final out = <TankChangeServiceModel>[];
    var i = 0;
    for (final item in source) {
      if (skipPlaceholderId && item.id == '0') {
        continue;
      }
      i++;
      item.no = i.toString();
      out.add(item);
    }
    return out;
  }

  Widget _tankDataTable({
    required BuildContext context,
    required List<TankChangeServiceModel> rows,
    required Color accentColor,
    bool highlightNewScans = false,
  }) {
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        return ClipRRect(
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: ConstrainedBox(
              constraints: BoxConstraints(minWidth: constraints.maxWidth),
              child: DataTable(
                headingRowHeight: 28,
                dataRowMinHeight: 26,
                dataRowMaxHeight: 26,
                columnSpacing: 12,
                horizontalMargin: 8,
                columns: [
                  DataColumn(
                    label: Text(
                      'ลำดับ',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'รหัสถัง',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'น้ำหนัก (กก.)',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
                ],
                rows: rows
                    .map(
                      (TankChangeServiceModel data) {
                        final isNew =
                            highlightNewScans && data.newscan != '0';
                        final qrLabel =
                            isNew ? '* ${data.qr}' : data.qr;
                        return DataRow(
                          cells: [
                            DataCell(
                              Text(
                                data.no,
                                style: AppTheme.prompt(
                                  fontSize: 11,
                                  color: accentColor,
                                ),
                              ),
                            ),
                            DataCell(
                              Text(
                                qrLabel,
                                style: AppTheme.prompt(
                                  fontSize: 11,
                                  fontWeight: isNew
                                      ? FontWeight.w700
                                      : FontWeight.w400,
                                  color: accentColor,
                                ),
                              ),
                            ),
                            DataCell(
                              Text(
                                data.tankweight.isNotEmpty
                                    ? data.tankweight
                                    : '—',
                                style: AppTheme.prompt(
                                  fontSize: 11,
                                  color: AppTheme.gray600,
                                ),
                              ),
                            ),
                          ],
                        );
                      },
                    )
                    .toList(),
              ),
            ),
          ),
        );
      },
    );
  }
}
