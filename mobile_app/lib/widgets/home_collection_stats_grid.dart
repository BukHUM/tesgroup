import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/theme/app_theme.dart';

class HomeCollectionStatCellStyle {
  const HomeCollectionStatCellStyle({
    required this.background,
    required this.border,
    required this.valueColor,
  });

  final Color background;
  final Color border;
  final Color valueColor;
}

/// Six-cell stats grid for collection hub / standalone home stats.
class HomeCollectionStatsGrid extends StatelessWidget {
  const HomeCollectionStatsGrid({
    super.key,
    required this.total,
    required this.completed,
    required this.inProgress,
    required this.remaining,
    required this.scheduledDue,
    required this.pendingBacklog,
    required this.showSpinner,
    required this.selectedFilter,
    required this.onFilterTap,
  });

  static const double gridGap = 6;
  static const double cellHeight = 78;
  static const double statusLineHeight = 20;

  final int total;
  final int completed;
  final int inProgress;
  final int remaining;
  final int scheduledDue;
  final int pendingBacklog;
  final bool showSpinner;
  final HospitalStatsFilter? selectedFilter;
  final void Function(HospitalStatsFilter filter) onFilterTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Material(
            color: Colors.white,
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            child: Container(
              padding: const EdgeInsets.fromLTRB(8, 10, 8, 10),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                border: Border.all(color: AppTheme.gray200),
                boxShadow: AppTheme.cardShadow,
              ),
              child: LayoutBuilder(
                builder: (context, constraints) {
                  final innerW = constraints.maxWidth;
                  final cellW = (innerW - gridGap * 2) / 3;
                  final aspectRatio = cellW / cellHeight;
                  return GridView.count(
                    crossAxisCount: 3,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    padding: EdgeInsets.zero,
                    mainAxisSpacing: gridGap,
                    crossAxisSpacing: gridGap,
                    childAspectRatio: aspectRatio,
                    children: [
                      _cell(
                        label: 'ทั้งหมด',
                        subtitle: 'วันนี้',
                        value: total,
                        filter: HospitalStatsFilter.allToday,
                        style: const HomeCollectionStatCellStyle(
                          background: AppTheme.primary200,
                          border: AppTheme.primary700,
                          valueColor: AppTheme.primary800,
                        ),
                      ),
                      _cell(
                        label: 'เสร็จสิ้น',
                        value: completed,
                        filter: HospitalStatsFilter.completed,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFFC5E1A5),
                          border: AppTheme.successDark,
                          valueColor: AppTheme.successDark,
                        ),
                      ),
                      _cell(
                        label: 'กำลังดำเนินการ',
                        value: inProgress,
                        filter: HospitalStatsFilter.inProgress,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFFFFCC80),
                          border: AppTheme.warningDark,
                          valueColor: AppTheme.warningDark,
                        ),
                      ),
                      _cell(
                        label: 'คงเหลือ',
                        value: remaining,
                        filter: HospitalStatsFilter.remaining,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFF90CAF9),
                          border: AppTheme.primary800,
                          valueColor: AppTheme.primary800,
                        ),
                      ),
                      _cell(
                        label: 'ต้องเข้าตามกำหนด',
                        value: scheduledDue,
                        filter: HospitalStatsFilter.scheduledDue,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFFEF9A9A),
                          border: Color(0xFFC62828),
                          valueColor: Color(0xFFB71C1C),
                        ),
                      ),
                      _cell(
                        label: 'เก็บขนค้าง',
                        subtitle: 'ย้อนหลัง',
                        value: pendingBacklog,
                        filter: HospitalStatsFilter.pendingBacklog,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFF9FA8DA),
                          border: Color(0xFF3949AB),
                          valueColor: Color(0xFF283593),
                        ),
                      ),
                    ],
                  );
                },
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _cell({
    required String label,
    String subtitle = '',
    required int value,
    required HospitalStatsFilter filter,
    required HomeCollectionStatCellStyle style,
  }) {
    final selected = selectedFilter == filter;
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () => onFilterTap(filter),
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        child: Ink(
          width: double.infinity,
          height: double.infinity,
          decoration: BoxDecoration(
            color: style.background,
            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
            border: Border.all(
              color: style.border,
              width: selected ? 3 : 1.5,
            ),
            boxShadow: [
              BoxShadow(
                color: style.border.withValues(alpha: 0.12),
                blurRadius: 2,
                offset: const Offset(0, 1),
              ),
            ],
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 6),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                SizedBox(
                  height: 24,
                  child: Center(
                    child: showSpinner
                        ? SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: style.valueColor,
                            ),
                          )
                        : Text(
                            '$value',
                            style: AppTheme.prompt(
                              fontSize: 20,
                              fontWeight: FontWeight.w800,
                              color: style.valueColor,
                              height: 1,
                            ),
                          ),
                  ),
                ),
                SizedBox(
                  height: 12,
                  child: Center(
                    child: Text(
                      subtitle.isEmpty ? '\u00A0' : subtitle,
                      textAlign: TextAlign.center,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 9,
                        fontWeight: FontWeight.w600,
                        color: style.valueColor.withValues(alpha: 0.85),
                        height: 1.1,
                      ),
                    ),
                  ),
                ),
                Expanded(
                  child: Center(
                    child: Text(
                      label,
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray800,
                        height: 1.15,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
