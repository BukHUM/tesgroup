import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:google_fonts/google_fonts.dart';

/// Widget ส่วน list / gate / banner ของหน้ารวมรายการเก็บขน (แยกจาก [Hospitals] page)
class HospitalsHubListUi {
  HospitalsHubListUi._();

  /// ช่องว่างใต้ AppBar ก่อนบล็อกแรก (สถิติ / แบนเนอร์)
  static const double belowHeaderGap = AppTheme.screenPaddingV;

  /// ระยะระหว่างบล็อกเนื้อหา (แบนเนอร์, gate, หัวข้อรายการ)
  static const double blockGap = AppTheme.gapSm;

  static EdgeInsets hubHorizontalInset({
    double top = 0,
    double bottom = 0,
  }) {
    return EdgeInsets.fromLTRB(
      AppTheme.screenPaddingH,
      top,
      AppTheme.screenPaddingH,
      bottom,
    );
  }

  static String transactionSubtitle(HospitalsModel d) {
    final scheduleLine = d.scheduleTimeLabel.trim().isNotEmpty
        ? 'เวลานัด: ${d.scheduleTimeLabel}\n'
        : '';
    final dateTh = ThaiDateFormat.formatDocDate(d.docdate);
    if (d.isScheduledGroup) {
      return '$scheduleLineวันที่ในเอกสาร: $dateTh   ${d.orderno}';
    }
    return '$scheduleLineวันที่เอกสาร: $dateTh   ${d.orderno}';
  }

  static Widget? updateBanner({
    required bool isRefreshing,
    required bool dataEmpty,
    required bool isCollectionHub,
    required bool hubTodayStatsPresent,
    required bool networkFailed,
    required DateTime? listUpdatedAt,
  }) {
    if (isRefreshing && dataEmpty) {
      if (isCollectionHub && hubTodayStatsPresent) {
        return null;
      }
      return Padding(
        padding: hubHorizontalInset(bottom: blockGap),
        child: Row(
          children: [
            const SizedBox(
              width: 14,
              height: 14,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            const SizedBox(width: 8),
            Text(
              'กำลังอัปเดต…',
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
            ),
          ],
        ),
      );
    }
    if (networkFailed) {
      return Padding(
        padding: hubHorizontalInset(bottom: blockGap),
        child: Text(
          'อัปเดตไม่สำเร็จ — แสดงข้อมูลล่าสุดในเครื่อง',
          style: AppTheme.prompt(fontSize: 12, color: AppTheme.warning),
        ),
      );
    }
    if (listUpdatedAt != null) {
      final t = ThaiDateFormat.formatLastUpdated(listUpdatedAt);
      return Padding(
        padding: hubHorizontalInset(bottom: blockGap),
        child: Text(
          'อัปเดตล่าสุด: $t',
          style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
        ),
      );
    }
    return null;
  }

  static Widget collectionGatePanel({
    required int scheduledDueCount,
    required int pendingBacklogCount,
    required bool scheduledDueGateActive,
    required bool backlogGateActive,
    required void Function(HospitalStatsFilter filter) onOpenFilter,
  }) {
    return Padding(
      padding: hubHorizontalInset(bottom: AppTheme.gapMd),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: gateStatCard(
                  label: 'ต้องเข้าตามกำหนด',
                  value: scheduledDueCount,
                  accent: AppTheme.error,
                  icon: Icons.calendar_today_outlined,
                  onTap: () => onOpenFilter(HospitalStatsFilter.scheduledDue),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: gateStatCard(
                  label: 'รายการเก็บขนค้าง',
                  value: pendingBacklogCount,
                  accent: AppTheme.primary700,
                  icon: Icons.schedule,
                  onTap: () => onOpenFilter(HospitalStatsFilter.pendingBacklog),
                ),
              ),
            ],
          ),
          const SizedBox(height: AppTheme.gapSm),
          collectionGateHintBanner(
            scheduledDueBlocked: scheduledDueGateActive,
            backlogBlocked: backlogGateActive,
          ),
        ],
      ),
    );
  }

  static Widget gateStatCard({
    required String label,
    required int value,
    required Color accent,
    required IconData icon,
    required VoidCallback onTap,
  }) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: AppTheme.gray200),
            boxShadow: AppTheme.cardShadow,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(icon, size: 16, color: accent),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      label,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray600,
                        height: 1.2,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                '$value',
                style: AppTheme.prompt(
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  color: accent,
                  height: 1,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  static Widget collectionGateHintBanner({
    required bool scheduledDueBlocked,
    required bool backlogBlocked,
  }) {
    final parts = <String>[];
    if (scheduledDueBlocked) {
      parts.add('「ต้องเข้าตามกำหนด」');
    }
    if (backlogBlocked) {
      parts.add('「รายการเก็บขนค้าง」');
    }
    if (parts.isEmpty) {
      return const SizedBox.shrink();
    }

    final message = 'ต้องดำเนินการ${parts.join(' และ ')}ให้เสร็จทั้งหมดก่อน '
        'ถึงจะเห็นรายการเก็บขนวันปัจจุบัน';

    return Padding(
      padding: hubHorizontalInset(bottom: blockGap),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: AppTheme.warningContainer,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.warning.withValues(alpha: 0.45)),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(
              Icons.info_outline_rounded,
              size: 20,
              color: AppTheme.warningDark,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                message,
                style: AppTheme.prompt(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: AppTheme.warningDark,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  /// แบนเนอร์เตือนเมื่อมีงานต้องเข้าตามกำหนด (ฟิลเตอร์รายการวันนี้)
  static Widget scheduledDueReminderBanner({required int scheduledCount}) {
    return Padding(
      padding: hubHorizontalInset(bottom: blockGap),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: AppTheme.warningContainer,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(
            color: AppTheme.warning.withValues(alpha: 0.45),
          ),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(
              Icons.calendar_today_outlined,
              size: 20,
              color: AppTheme.warningDark,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'มีงานต้องเข้าตามกำหนด $scheduledCount รายการ — '
                'ต้องปิดให้ครบก่อนทำรายการวันนี้ '
                '(กดการ์ด「ต้องเข้าตามกำหนด」เพื่อดูรายการ)',
                style: AppTheme.prompt(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.warningDark,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  /// แบนเนอร์เตือนเมื่อมีงานค้าง (แสดงบนหน้า hub ฟิลเตอร์รายการวันนี้)
  static Widget backlogReminderBanner({required int pendingCount}) {
    return Padding(
      padding: hubHorizontalInset(bottom: blockGap),
      child: Material(
        color: AppTheme.errorContainer,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: InkWell(
          onTap: null,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(
                color: AppTheme.error.withValues(alpha: 0.35),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.warning_amber_rounded,
                  size: 20,
                  color: AppTheme.error,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'มีงานเก็บขนค้าง $pendingCount รายการ — '
                    'ต้องปิดงานค้างให้ครบก่อนทำรายการวันนี้ '
                    '(กดการ์ด「เก็บขนค้าง」เพื่อดูรายการ)',
                    style: AppTheme.prompt(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.error,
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

  @Deprecated('Use collectionGateHintBanner')
  static Widget overdueGateHintBanner() => collectionGateHintBanner(
        scheduledDueBlocked: true,
        backlogBlocked: false,
      );

  static List<Widget> hubListLoadingShell(HospitalStatsFilter filter) {
    return <Widget>[
      sectionHeader(
        filter.listTitle,
        icon: filter.hubSectionIcon,
      ),
      Padding(
        padding: const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          AppTheme.gapMd,
          AppTheme.screenPaddingH,
          AppTheme.gapXl,
        ),
        child: Row(
          children: [
            const SizedBox(
              width: 18,
              height: 18,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            const SizedBox(width: 10),
            Text(
              'กำลังโหลดรายการ…',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
            ),
          ],
        ),
      ),
    ];
  }

  static List<Widget> hubFilteredListChildren({
    required HospitalStatsFilter filter,
    required List<HospitalsModel> items,
    required Widget Function(HospitalsModel item) cardBuilder,
  }) {
    return <Widget>[
      sectionHeader(
        filter.listTitle,
        icon: filter.hubSectionIcon,
      ),
      if (items.isEmpty)
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
            AppTheme.screenPaddingH,
            AppTheme.gapXl,
          ),
          child: Text(
            'ไม่มีรายการตามตัวกรองนี้',
            textAlign: TextAlign.center,
            style: AppTheme.prompt(
              fontSize: 15,
              color: AppTheme.gray600,
            ),
          ),
        )
      else
        ...items.map(cardBuilder),
    ];
  }

  static List<Widget> groupedListChildren({
    required List<HospitalsModel> scheduled,
    required List<HospitalsModel> today,
    required bool showTodaySection,
    required Widget Function(HospitalsModel item) cardBuilder,
  }) {
    return <Widget>[
      if (scheduled.isNotEmpty) ...[
        sectionHeader(
          'งานค้างทั้งหมด',
          icon: Icons.schedule,
        ),
        ...scheduled.map(cardBuilder),
      ],
      if (today.isNotEmpty && showTodaySection) ...[
        sectionHeader('รายการวันนี้', icon: Icons.today_outlined),
        ...today.map(cardBuilder),
      ],
    ];
  }

  static Widget sectionHeader(
    String title, {
    required IconData icon,
    String? subtitle,
  }) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: AppTheme.primary700),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  title,
                  style: GoogleFonts.prompt(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.primary700,
                  ),
                ),
              ),
            ],
          ),
          if (subtitle != null && subtitle.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              subtitle,
              style: GoogleFonts.prompt(
                fontSize: 11,
                color: AppTheme.gray500,
                height: 1.35,
              ),
            ),
          ],
        ],
      ),
    );
  }
}
