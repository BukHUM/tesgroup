import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:google_fonts/google_fonts.dart';

/// Widget ส่วน list / gate / banner ของหน้ารายการเก็บขน (แยกจาก [Hospitals] page)
class HospitalsHubListUi {
  HospitalsHubListUi._();

  /// ช่องว่างใต้ AppBar ก่อนบล็อกแรก (สถิติ / แบนเนอร์)
  static const double belowHeaderGap = AppTheme.screenPaddingV;

  /// ระยะระหว่างบล็อกเนื้อหา (แบนเนอร์, gate, หัวข้อรายการ)
  static const double blockGap = AppTheme.gapSm;

  /// ระยะใต้การ์ดสถิติก่อนบรรทัดอัปเดตล่าสุด
  static const double statsToUpdatedGap = 4;

  /// ระยะหลังบรรทัดอัปเดตล่าสุดถึงหัวข้อรายการ (ไม่ซ้อน padding)
  static const double updatedToListGap = 8;

  static EdgeInsets hubHorizontalInset({double top = 0, double bottom = 0}) {
    return EdgeInsets.fromLTRB(
      AppTheme.screenPaddingH,
      top,
      AppTheme.screenPaddingH,
      bottom,
    );
  }

  /// บรรทัดเวลานัด (ถ้ามี) — แยกจากวันที่+เลขที่
  static String? transactionScheduleLine(HospitalsModel d) {
    final slot = d.scheduleTimeLabel.trim();
    if (slot.isEmpty) {
      return null;
    }
    return 'เวลานัด: $slot';
  }

  /// วันที่ + เลขที่รายการ บรรทัดเดียว
  static String transactionDateRefLine(HospitalsModel d) {
    final dateTh = ThaiDateFormat.formatDocDate(d.docdate);
    return 'วันที่: $dateTh   ${d.orderno}';
  }

  static Widget transactionMeta(HospitalsModel d) {
    final schedule = transactionScheduleLine(d);
    final metaStyle = AppTheme.prompt(fontSize: 11, color: AppTheme.gray600);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        if (schedule != null) Text(schedule, style: metaStyle),
        Wrap(
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 6,
          runSpacing: 2,
          children: [
            Text(transactionDateRefLine(d), style: metaStyle),
            _tripBadge(d),
            if (d.wasteTypeDisplayLabel.isNotEmpty) _wasteTypeBadge(d),
          ],
        ),
      ],
    );
  }

  static Widget _tripBadge(HospitalsModel d) {
    final locked = d.tripLocked;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 1),
      decoration: BoxDecoration(
        color: locked ? const Color(0xFFFFF3E0) : const Color(0xFFF3E5F5),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(
          color: locked ? const Color(0xFFFFCC80) : const Color(0xFFCE93D8),
        ),
      ),
      child: Text(
        'เที่ยว ${d.tripNo}',
        style: AppTheme.prompt(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: locked ? const Color(0xFFE65100) : const Color(0xFF6A1B9A),
        ),
      ),
    );
  }

  static Widget _wasteTypeBadge(HospitalsModel d) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 1),
      decoration: BoxDecoration(
        color: const Color(0xFFFFEBEE),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: const Color(0xFFEF9A9A)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.delete_outline, size: 12, color: Color(0xFFC62828)),
          const SizedBox(width: 4),
          Text(
            d.wasteTypeDisplayLabel,
            style: AppTheme.prompt(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              color: const Color(0xFFC62828),
            ),
          ),
        ],
      ),
    );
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
        padding: hubHorizontalInset(),
        child: Text(
          'อัปเดตล่าสุด: $t',
          textAlign: TextAlign.center,
          style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
        ),
      );
    }
    return null;
  }

  static Widget departurePrerequisitesBanner({
    required List<String> missingLabels,
  }) {
    if (missingLabels.isEmpty) {
      return const SizedBox.shrink();
    }

    final bulletLines = missingLabels.map((label) => '• $label').join('\n');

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
              Icons.qr_code_scanner_rounded,
              size: 20,
              color: AppTheme.warningDark,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'ยังสแกนไม่ครบก่อนเริ่มเดินทาง — ทำให้ครบก่อนกด「กำลังเดินทาง」:\n'
                '$bulletLines\n\n'
                'ไปที่เมนู「สแกนบัตรพนักงานและอุปกรณ์」',
                style: AppTheme.prompt(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: AppTheme.warningDark,
                  height: 1.4,
                ),
              ),
            ),
          ],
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

    final message =
        'ต้องดำเนินการ${parts.join(' และ ')}ให้เสร็จทั้งหมดก่อน '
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
          border: Border.all(color: AppTheme.warning.withValues(alpha: 0.45)),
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
              border: Border.all(color: AppTheme.error.withValues(alpha: 0.35)),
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
      sectionHeader(filter.listTitle, icon: filter.hubSectionIcon),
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

  static Widget? selectAllTrailing({
    required bool selectionMode,
    required VoidCallback? onSelectAll,
    required bool allSelected,
    required int selectedCount,
  }) {
    if (!selectionMode || onSelectAll == null) {
      return null;
    }
    return TextButton(
      onPressed: onSelectAll,
      style: TextButton.styleFrom(
        padding: const EdgeInsets.symmetric(horizontal: 8),
        minimumSize: Size.zero,
        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
      ),
      child: Text(
        allSelected
            ? 'ล้างการเลือก'
            : selectedCount > 0
            ? 'เลือกทั้งหมด ($selectedCount)'
            : 'เลือกทั้งหมด',
        style: AppTheme.prompt(
          fontSize: 13,
          fontWeight: FontWeight.w600,
          color: AppTheme.primary700,
        ),
      ),
    );
  }

  static String? selectionSubtitle({
    required bool selectionMode,
    required int selectedCount,
  }) {
    if (!selectionMode) {
      return null;
    }
    return selectedCount > 0
        ? 'เลือกแล้ว $selectedCount รายการ — แตะการ์ดเพื่อเลือก/ยกเลิก'
        : 'แตะการ์ดเพื่อเลือกหลายรายการ หรือกดเลือกทั้งหมด';
  }

  static List<Widget> hubFilteredListChildren({
    required HospitalStatsFilter filter,
    required List<HospitalsModel> items,
    required Widget Function(HospitalsModel item) cardBuilder,
    int? statsExpectedCount,
    int? statsLoadedCount,
    bool selectionMode = false,
    int selectedCount = 0,
    bool allSelected = false,
    VoidCallback? onSelectAll,
  }) {
    return <Widget>[
      ...hubFilteredListHeaderWidgets(
        filter: filter,
        statsExpectedCount: statsExpectedCount,
        statsLoadedCount: statsLoadedCount,
        selectionMode: selectionMode,
        selectedCount: selectedCount,
        allSelected: allSelected,
        onSelectAll: onSelectAll,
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
            style: AppTheme.prompt(fontSize: 15, color: AppTheme.gray600),
          ),
        )
      else
        ...items.map(cardBuilder),
    ];
  }

  /// Header / partial-load hint for hub filtered lists (cards built lazily).
  static List<Widget> hubFilteredListHeaderWidgets({
    required HospitalStatsFilter filter,
    int? statsExpectedCount,
    int? statsLoadedCount,
    bool selectionMode = false,
    int selectedCount = 0,
    bool allSelected = false,
    VoidCallback? onSelectAll,
  }) {
    final partial =
        statsExpectedCount != null &&
        statsLoadedCount != null &&
        statsExpectedCount > 0 &&
        statsLoadedCount < statsExpectedCount;

    return <Widget>[
      sectionHeader(
        filter.listTitle,
        icon: filter.hubSectionIcon,
        trailing: selectAllTrailing(
          selectionMode: selectionMode,
          onSelectAll: onSelectAll,
          allSelected: allSelected,
          selectedCount: selectedCount,
        ),
        subtitle: selectionSubtitle(
          selectionMode: selectionMode,
          selectedCount: selectedCount,
        ),
      ),
      if (partial)
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            0,
            AppTheme.screenPaddingH,
            AppTheme.gapSm,
          ),
          child: Text(
            'แสดง $statsLoadedCount จาก $statsExpectedCount รายการ — ดึงลงเพื่อโหลดเพิ่มหรือกด refresh',
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
          ),
        ),
    ];
  }

  static List<Widget> groupedListChildren({
    required List<HospitalsModel> scheduled,
    required List<HospitalsModel> today,
    required bool showTodaySection,
    required Widget Function(HospitalsModel item) cardBuilder,
    bool selectionMode = false,
    int selectedCount = 0,
    bool allSelected = false,
    VoidCallback? onSelectAll,
  }) {
    return <Widget>[
      if (scheduled.isNotEmpty) ...[
        sectionHeader(
          'งานค้างทั้งหมด',
          icon: Icons.schedule,
          trailing: selectAllTrailing(
            selectionMode: selectionMode,
            onSelectAll: onSelectAll,
            allSelected: allSelected,
            selectedCount: selectedCount,
          ),
          subtitle: selectionSubtitle(
            selectionMode: selectionMode,
            selectedCount: selectedCount,
          ),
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
    Widget? trailing,
  }) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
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
              if (trailing != null) trailing,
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
