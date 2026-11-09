import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_group_heading.dart';
import 'package:flutterapp/widgets/tes_status_card.dart';

/// หน้าปิดงาน — docs/mockups/end-of-day

String endOfDayPendingTypeLabel(String? checkinType) {
  switch (checkinType) {
    case 'car':
      return 'รถเก็บขน';
    case 'other':
      return 'อุปกรณ์';
    case 'emp':
      return 'พนักงาน';
    default:
      return checkinType?.trim().isNotEmpty == true ? checkinType! : '—';
  }
}

String _rowName(Map<String, dynamic> row) {
  final name = row['name']?.toString().trim() ?? '';
  return name.isNotEmpty ? name : '—';
}

String _initials(String name) {
  const leadingVowels = 'เแโใไ';
  final parts = name
      .replaceFirst(RegExp(r'^(นางสาว|นาย|นาง|น\.ส\.)\s*'), '')
      .split(RegExp(r'\s+'))
      .where((p) => p.isNotEmpty);
  final out = parts
      .take(2)
      .map(
        (p) => p.characters.firstWhere(
          (c) => !leadingVowels.contains(c),
          orElse: () => p.characters.first,
        ),
      )
      .join();
  return out.isNotEmpty ? out : '?';
}

/// การ์ดบนสุด: สถานะ + ปุ่มปิดงาน
class EndOfDayStatusCard extends StatelessWidget {
  const EndOfDayStatusCard({
    super.key,
    required this.loading,
    required this.loadFailed,
    required this.pendingEquipment,
    required this.pendingEmployees,
    required this.busy,
    required this.onEndDay,
    required this.onRetry,
  });

  final bool loading;
  final bool loadFailed;
  final int pendingEquipment;
  final int pendingEmployees;
  final bool busy;
  final VoidCallback onEndDay;
  final VoidCallback onRetry;

  Widget _endDayButton() => TesStatusButton(
    label: busy ? 'กำลังปิดงาน…' : 'ปิดงานวันนี้',
    icon: Icons.nightlight_outlined,
    background: AppHomeColors.greenButton,
    foreground: Colors.white,
    busy: busy,
    onPressed: onEndDay,
  );

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return const TesStatusSkeleton(
        semanticsLabel: 'กำลังโหลดรายการที่ยังไม่เช็คเอาท์',
        margin: EdgeInsets.zero,
      );
    }

    if (loadFailed) {
      return TesStatusCard(
        tone: TesStatusTone.neutral,
        margin: EdgeInsets.zero,
        minHeight: 0,
        children: [
          const TesStatusIconHeader(
            icon: Icons.wifi_off_rounded,
            iconColor: AppHomeColors.ink500,
            eyebrow: 'ขั้นสุดท้ายของวันนี้',
            eyebrowColor: AppHomeColors.ink500,
            title: 'โหลดรายการที่ยังค้างไม่ได้',
          ),
          const TesStatusDesc(
            'ยังกดปิดงานได้ ระบบจะเช็คเอาท์ทุกอย่างที่ยังค้างให้',
          ),
          _endDayButton(),
          TesStatusButton(
            label: 'โหลดอีกครั้ง',
            icon: Icons.refresh_rounded,
            background: Colors.white,
            foreground: AppHomeColors.ink900,
            border: AppHomeColors.ink300,
            onPressed: busy ? null : onRetry,
          ),
        ],
      );
    }

    final total = pendingEquipment + pendingEmployees;
    if (total == 0) {
      return TesStatusCard(
        tone: TesStatusTone.success,
        margin: EdgeInsets.zero,
        minHeight: 0,
        children: [
          const TesStatusIconHeader(
            icon: Icons.check_circle_outline_rounded,
            iconColor: AppHomeColors.greenText,
            eyebrow: 'เช็คเอาท์ครบแล้ว',
            eyebrowColor: AppHomeColors.greenText,
            title: 'พร้อมปิดงาน',
          ),
          const TesStatusDesc(
            'รถ อุปกรณ์ และพนักงานเช็คเอาท์ครบแล้ว กดปิดงานเพื่อจบวัน',
          ),
          _endDayButton(),
        ],
      );
    }

    return TesStatusCard(
      tone: TesStatusTone.warning,
      margin: EdgeInsets.zero,
      minHeight: 0,
      children: [
        TesStatusIconHeader(
          icon: Icons.nightlight_outlined,
          iconColor: AppHomeColors.warningText,
          eyebrow: 'ขั้นสุดท้ายของวันนี้',
          eyebrowColor: AppHomeColors.warningText,
          title: 'ยังไม่ได้เช็คเอาท์ $total รายการ',
        ),
        Row(
          children: [
            Expanded(
              child: TesStatusFact(
                '$pendingEquipment',
                'รถและอุปกรณ์',
                AppMenuColor.transferHaul.foreground,
              ),
            ),
            const SizedBox(width: AppTheme.gapMd),
            Expanded(
              child: TesStatusFact(
                '$pendingEmployees',
                'พนักงาน',
                AppMenuColor.endOfDay.foreground,
              ),
            ),
          ],
        ),
        const TesStatusDesc(
          'กดปิดงานได้เลย ระบบจะเช็คเอาท์ที่เหลือให้ พร้อมบันทึกพิกัดตอนนี้',
        ),
        _endDayButton(),
      ],
    );
  }
}

/// กลุ่มรายการที่ยังค้าง + ปุ่มสแกนคืนเอง (ไม่บังคับ)
class EndOfDayPendingGroup extends StatelessWidget {
  const EndOfDayPendingGroup({
    super.key,
    required this.title,
    required this.accent,
    required this.hint,
    required this.doneLabel,
    required this.children,
    required this.scanLabel,
    required this.scanIcon,
    required this.onScan,
  });

  final String title;
  final Color accent;
  final String hint;
  final String doneLabel;
  final List<Widget> children;
  final String scanLabel;
  final IconData scanIcon;

  /// null = ปิดปุ่มชั่วคราว (กำลังบันทึก)
  final VoidCallback? onScan;

  @override
  Widget build(BuildContext context) {
    final empty = children.isEmpty;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        TesGroupHeading(
          title: title,
          accent: accent,
          trailing: empty ? null : '${children.length}',
        ),
        if (!empty)
          Padding(
            padding: const EdgeInsets.fromLTRB(4, 2, 4, 0),
            child: Text(
              hint,
              style: AppTheme.prompt(fontSize: 12, color: AppHomeColors.ink500),
            ),
          ),
        const SizedBox(height: AppTheme.gapMd),
        if (empty)
          _DoneLine(doneLabel)
        else ...[
          for (var i = 0; i < children.length; i++) ...[
            if (i > 0) const SizedBox(height: AppTheme.gapMd),
            children[i],
          ],
          const SizedBox(height: AppTheme.gapMd),
          TesStatusButton(
            label: scanLabel,
            icon: scanIcon,
            background: Colors.white,
            foreground: AppHomeColors.ink900,
            border: AppHomeColors.ink300,
            onPressed: onScan,
          ),
        ],
      ],
    );
  }
}

/// แถวรถ / อุปกรณ์ที่ยังไม่คืน
class EndOfDayEquipmentRow extends StatelessWidget {
  const EndOfDayEquipmentRow({super.key, required this.row});

  final Map<String, dynamic> row;

  @override
  Widget build(BuildContext context) {
    final isCar = row['checkin_type']?.toString() == 'car';
    return _PendingRow(
      leading: TesTintedIcon(
        icon: isCar
            ? Icons.local_shipping_outlined
            : Icons.inventory_2_outlined,
        color: isCar ? AppMenuColor.transferHaul : AppMenuColor.tankChange,
        size: 36,
      ),
      title: _rowName(row),
      subtitle: endOfDayPendingTypeLabel(row['checkin_type']?.toString()),
      tag: 'ยังไม่คืน',
    );
  }
}

/// แถวพนักงานที่ยังไม่ออกงาน
class EndOfDayEmployeeRow extends StatelessWidget {
  const EndOfDayEmployeeRow({super.key, required this.row});

  final Map<String, dynamic> row;

  @override
  Widget build(BuildContext context) {
    final name = _rowName(row);
    final position = row['position_name']?.toString().trim() ?? '';
    return _PendingRow(
      leading: TesTintedIcon(
        initials: _initials(name),
        color: AppMenuColor.endOfDay,
        size: 36,
      ),
      title: name,
      subtitle: position.isNotEmpty ? position : null,
      tag: 'ยังไม่ออกงาน',
    );
  }
}

class _PendingRow extends StatelessWidget {
  const _PendingRow({
    required this.leading,
    required this.title,
    required this.tag,
    this.subtitle,
  });

  final Widget leading;
  final String title;
  final String? subtitle;
  final String tag;

  @override
  Widget build(BuildContext context) {
    final sub = subtitle;
    // ตัวอักษรระบบใหญ่ — ย้ายป้ายสถานะลงใต้ชื่อ ไม่ให้ดันแถวล้นจอ
    final stackTag = MediaQuery.textScalerOf(context).scale(14) > 18;
    final tagChip = Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(
        color: AppHomeColors.warningSoft,
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        tag,
        style: AppTheme.prompt(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: AppHomeColors.warningText,
        ),
      ),
    );
    return Container(
      constraints: const BoxConstraints(minHeight: 56),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppHomeColors.ink200),
      ),
      child: Row(
        children: [
          leading,
          const SizedBox(width: AppTheme.gapLg),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.prompt(
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                    color: AppHomeColors.ink900,
                  ),
                ),
                if (sub != null)
                  Text(
                    sub,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.prompt(
                      fontSize: 12,
                      color: AppHomeColors.ink500,
                    ),
                  ),
                if (stackTag) ...[const SizedBox(height: 4), tagChip],
              ],
            ),
          ),
          if (!stackTag) ...[const SizedBox(width: AppTheme.gapMd), tagChip],
        ],
      ),
    );
  }
}

class _DoneLine extends StatelessWidget {
  const _DoneLine(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: const BoxConstraints(minHeight: 48),
      padding: const EdgeInsets.symmetric(horizontal: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppHomeColors.ink200),
      ),
      child: Row(
        children: [
          const Icon(
            Icons.check_rounded,
            size: 18,
            color: AppHomeColors.greenText,
          ),
          const SizedBox(width: AppTheme.gapMd),
          Expanded(
            child: Text(
              text,
              style: AppTheme.prompt(
                fontSize: 14,
                color: AppHomeColors.greenText,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// ยืนยันก่อนปิดงานเมื่อยังมีรายการค้าง — คืน true เมื่อกดปิดงาน
Future<bool> showEndOfDayConfirmSheet(
  BuildContext context, {
  required List<Map<String, dynamic>> equipment,
  required List<Map<String, dynamic>> employees,
}) async {
  final lines = <(String, String)>[
    for (final row in equipment)
      (
        row['checkin_type']?.toString() == 'car' ? 'รถ' : 'อุปกรณ์',
        _rowName(row),
      ),
    for (final row in employees) ('พนักงาน', _rowName(row)),
  ];

  final result = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    backgroundColor: Colors.white,
    constraints: const BoxConstraints(maxWidth: 480),
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) {
      final maxListHeight = MediaQuery.sizeOf(ctx).height * 0.4;
      return Padding(
        padding: EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          0,
          AppTheme.screenPaddingH,
          AppTheme.screenPaddingH + MediaQuery.paddingOf(ctx).bottom,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const TesStatusTitle('ปิดงานวันนี้เลยไหม'),
            const SizedBox(height: AppTheme.gapMd),
            const TesStatusDesc('ระบบจะเช็คเอาท์รายการเหล่านี้ให้'),
            const SizedBox(height: AppTheme.gapMd),
            ConstrainedBox(
              constraints: BoxConstraints(maxHeight: maxListHeight),
              child: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    for (final (label, name) in lines)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 6),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            SizedBox(
                              width: 72,
                              child: Text(
                                label,
                                style: AppTheme.prompt(
                                  fontSize: 13,
                                  color: AppHomeColors.ink500,
                                ),
                              ),
                            ),
                            Expanded(
                              child: Text(
                                name,
                                style: AppTheme.prompt(
                                  fontSize: 14,
                                  color: AppHomeColors.ink900,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: AppTheme.gapSm),
            Row(
              children: [
                const Icon(
                  Icons.place_outlined,
                  size: 16,
                  color: AppHomeColors.ink500,
                ),
                const SizedBox(width: AppTheme.gapSm),
                Expanded(
                  child: Text(
                    'บันทึกพิกัดตอนนี้เป็นจุดปิดงาน',
                    style: AppTheme.prompt(
                      fontSize: 13,
                      color: AppHomeColors.ink500,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppTheme.gapLg),
            TesStatusButton(
              label: 'ปิดงาน',
              background: AppHomeColors.greenButton,
              foreground: Colors.white,
              onPressed: () => Navigator.of(ctx).pop(true),
            ),
            const SizedBox(height: AppTheme.gapMd),
            TesStatusButton(
              label: 'ยังไม่ปิด',
              background: Colors.white,
              foreground: AppHomeColors.ink900,
              border: AppHomeColors.ink300,
              onPressed: () => Navigator.of(ctx).pop(false),
            ),
          ],
        ),
      );
    },
  );
  return result ?? false;
}
