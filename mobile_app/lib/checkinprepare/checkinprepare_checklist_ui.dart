import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

/// Checklist card + incomplete alert (CTA lives in [CheckInPrepareGoCollectionBar]).
class CheckInPrepareChecklistPanel extends StatelessWidget {
  const CheckInPrepareChecklistPanel({
    super.key,
    required this.snapshot,
    required this.expandedKind,
    required this.onToggleExpand,
    required this.onRowPrimaryAction,
    required this.detailBuilder,
  });

  final CheckInPrepareChecklistSnapshot snapshot;
  final CheckInPrepareChecklistKind? expandedKind;
  final ValueChanged<CheckInPrepareChecklistKind> onToggleExpand;
  final ValueChanged<CheckInPrepareChecklistItem> onRowPrimaryAction;
  final Widget Function(CheckInPrepareChecklistKind kind) detailBuilder;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          'สแกนบัตรพนักงานและอุปกรณ์',
          textAlign: TextAlign.center,
          style: GoogleFonts.prompt(
            fontSize: 20,
            fontWeight: FontWeight.w700,
            color: AppTheme.gray900,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          'กรุณาสแกนรายการด้านล่างให้ครบก่อนไปเก็บขน',
          textAlign: TextAlign.center,
          style: GoogleFonts.prompt(
            fontSize: 13,
            fontWeight: FontWeight.w500,
            color: AppTheme.gray600,
            height: 1.35,
          ),
        ),
        const SizedBox(height: AppTheme.gapLg),
        Material(
          color: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            side: const BorderSide(color: AppTheme.gray200),
          ),
          child: Column(
            children: [
              for (var i = 0; i < snapshot.items.length; i++) ...[
                if (i > 0)
                  const Divider(height: 1, color: AppTheme.gray200),
                _ChecklistRow(
                  item: snapshot.items[i],
                  expanded: expandedKind == snapshot.items[i].kind,
                  onTap: () => onRowPrimaryAction(snapshot.items[i]),
                  onChevron: () => onToggleExpand(snapshot.items[i].kind),
                  detail: expandedKind == snapshot.items[i].kind
                      ? detailBuilder(snapshot.items[i].kind)
                      : null,
                ),
              ],
            ],
          ),
        ),
        if (snapshot.missingTitles.isNotEmpty) ...[
          const SizedBox(height: AppTheme.gapMd),
          _IncompleteAlert(titles: snapshot.missingTitles),
        ],
      ],
    );
  }
}

/// Sticky bottom CTA — ชิดขอบล่างหน้าจอ
class CheckInPrepareGoCollectionBar extends StatelessWidget {
  const CheckInPrepareGoCollectionBar({
    super.key,
    required this.enabled,
    required this.onPressed,
  });

  final bool enabled;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      elevation: 8,
      shadowColor: Colors.black26,
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  key: const Key('checkin_prepare_go_collection'),
                  onPressed: enabled ? onPressed : null,
                  icon: Icon(
                    enabled
                        ? Icons.local_shipping_outlined
                        : Icons.lock_outline_rounded,
                    size: 20,
                  ),
                  label: Text(
                    'ไปรายการเก็บขน',
                    style: GoogleFonts.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  style: FilledButton.styleFrom(
                    backgroundColor:
                        enabled ? AppTheme.primary700 : AppTheme.gray300,
                    foregroundColor:
                        enabled ? Colors.white : AppTheme.gray600,
                    disabledBackgroundColor: AppTheme.gray300,
                    disabledForegroundColor: AppTheme.gray600,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius:
                          BorderRadius.circular(AppTheme.radiusMd),
                    ),
                  ),
                ),
              ),
              if (!enabled) ...[
                const SizedBox(height: 8),
                Text(
                  'เมื่อสแกนครบถ้วน ปุ่ม「ไปรายการเก็บขน」จะใช้งานได้',
                  textAlign: TextAlign.center,
                  style: GoogleFonts.prompt(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: AppTheme.gray500,
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _IncompleteAlert extends StatelessWidget {
  const _IncompleteAlert({required this.titles});

  final List<String> titles;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(
        color: AppTheme.errorContainer,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.error.withValues(alpha: 0.35)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.error_outline_rounded,
                size: 18,
                color: AppTheme.errorDark,
              ),
              const SizedBox(width: 8),
              Text(
                'ยังสแกนไม่ครบ',
                style: GoogleFonts.prompt(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.errorDark,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          for (final title in titles)
            Padding(
              padding: const EdgeInsets.only(left: 4, top: 2),
              child: Text(
                '• $title',
                style: GoogleFonts.prompt(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: AppTheme.errorDark,
                  height: 1.35,
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _ChecklistRow extends StatelessWidget {
  const _ChecklistRow({
    required this.item,
    required this.expanded,
    required this.onTap,
    required this.onChevron,
    this.detail,
  });

  final CheckInPrepareChecklistItem item;
  final bool expanded;
  final VoidCallback onTap;
  final VoidCallback onChevron;
  final Widget? detail;

  IconData get _leadingIcon {
    switch (item.kind) {
      case CheckInPrepareChecklistKind.employee:
        return Icons.badge_outlined;
      case CheckInPrepareChecklistKind.car:
        return Icons.local_shipping_outlined;
      case CheckInPrepareChecklistKind.equipment:
        return Icons.precision_manufacturing_outlined;
      case CheckInPrepareChecklistKind.tank:
        return Icons.inventory_2_outlined;
    }
  }

  Color get _statusColor {
    switch (item.status) {
      case CheckInPrepareRowStatus.done:
        return AppTheme.successDark;
      case CheckInPrepareRowStatus.missing:
        return AppTheme.errorDark;
      case CheckInPrepareRowStatus.optional:
        return AppTheme.gray500;
    }
  }

  IconData get _statusIcon {
    switch (item.status) {
      case CheckInPrepareRowStatus.done:
        return Icons.check_circle;
      case CheckInPrepareRowStatus.missing:
        return Icons.error;
      case CheckInPrepareRowStatus.optional:
        return Icons.radio_button_unchecked;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
            child: Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: AppTheme.primary50,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(
                    _leadingIcon,
                    color: AppTheme.primary700,
                    size: 22,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        item.title,
                        style: GoogleFonts.prompt(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.gray900,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        item.statusLabel,
                        style: GoogleFonts.prompt(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: _statusColor,
                        ),
                      ),
                      if (item.detail.isNotEmpty) ...[
                        const SizedBox(height: 2),
                        Text(
                          item.detail,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.prompt(
                            fontSize: 12,
                            fontWeight: FontWeight.w500,
                            color: AppTheme.gray600,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                Icon(_statusIcon, color: _statusColor, size: 26),
                const SizedBox(width: 4),
                IconButton(
                  tooltip: expanded ? 'ย่อ' : 'รายละเอียด',
                  onPressed: onChevron,
                  icon: Icon(
                    expanded
                        ? Icons.expand_less_rounded
                        : Icons.chevron_right_rounded,
                    color: AppTheme.gray500,
                  ),
                ),
              ],
            ),
          ),
        ),
        if (detail != null)
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
            child: detail!,
          ),
      ],
    );
  }
}
