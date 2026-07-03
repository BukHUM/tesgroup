import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:flutterapp/utils/services_models.dart';
import 'package:url_launcher/url_launcher.dart';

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
    return dataTableCheckINByType(
      datas,
      'emp',
      'ชื่อพนักงาน',
      context,
    );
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
                  DataColumn(
                    label: Text(
                      nameColumnLabel,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'วัน-เวลาที่สแกน',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'ตำแหน่ง',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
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
                              data.checkin,
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                          DataCell(
                            _checkInLocationCell(context, data),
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

  Widget _checkInLocationCell(BuildContext context, MapDataLocalCheckIN data) {
    if (!data.hasCoordinates) {
      return Text(
        '—',
        style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
      );
    }

    final label = data.locationSummary;
    final outside = data.outsideFactory;
    final textStyle = AppTheme.prompt(
      fontSize: 11,
      color: outside ? AppTheme.warning : AppTheme.primary600,
      fontWeight: outside ? FontWeight.w600 : FontWeight.w400,
    );

    return InkWell(
      onTap: () => _openCheckInMap(context, data),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            Icons.map_outlined,
            size: 14,
            color: outside ? AppTheme.warning : AppTheme.primary600,
          ),
          const SizedBox(width: 4),
          Flexible(
            child: Text(
              label,
              style: textStyle,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openCheckInMap(
    BuildContext context,
    MapDataLocalCheckIN data,
  ) async {
    final mapsUrl = data.mapsUrl.trim();
    if (mapsUrl.isNotEmpty) {
      final uri = Uri.tryParse(mapsUrl);
      if (uri != null && await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
        return;
      }
    }

    if (!context.mounted) {
      return;
    }
    await tesOpenMapsPickerOrWeb(
      context,
      title: data.fullname,
      description: 'จุดเช็คอิน ${data.checkin}',
      latitude: data.latitude,
      longitude: data.longitude,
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
