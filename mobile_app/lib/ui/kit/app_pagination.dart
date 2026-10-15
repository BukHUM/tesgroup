import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/core/formatting/thai_number.dart';
import 'package:{{PACKAGE_NAME}}/core/pagination/page_result.dart';
import 'package:{{PACKAGE_NAME}}/core/pagination/per_page.dart';
import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_theme.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// Pagination bar (AGENTS.md rule 12). ≥ 640 px: summary, per-page selector, page numbers.
/// < 640 px: ก่อนหน้า · หน้า 3 จาก 12 · ถัดไป. Callers keep page/per_page in the route query.
class AppPagination extends StatelessWidget {
  const AppPagination({super.key, required this.page, required this.onPageChanged, required this.onPerPageChanged});

  final PageResult<Object?> page;
  final ValueChanged<int> onPageChanged;

  /// Receives a whitelisted size; callers go back to page 1.
  final ValueChanged<int> onPerPageChanged;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return LayoutBuilder(
      builder: (context, constraints) {
        final previous = _NavButton(
          label: l10n.paginationPrevious,
          icon: AppIcons.chevronLeft,
          onPressed: page.hasPrevious ? () => onPageChanged(page.currentPage - 1) : null,
        );
        final next = _NavButton(
          label: l10n.paginationNext,
          icon: AppIcons.chevronRight,
          iconAfter: true,
          onPressed: page.hasNext ? () => onPageChanged(page.currentPage + 1) : null,
        );
        if (constraints.maxWidth < AppBreakpoints.sm) {
          return Row(
            children: [
              previous,
              Expanded(
                child: Text(
                  l10n.paginationPageOf(ThaiNumber.integer(page.currentPage), ThaiNumber.integer(page.lastPage)),
                  textAlign: TextAlign.center,
                ),
              ),
              next,
            ],
          );
        }
        return Wrap(
          spacing: AppSpace.s4,
          runSpacing: AppSpace.s2,
          crossAxisAlignment: WrapCrossAlignment.center,
          alignment: WrapAlignment.spaceBetween,
          children: [
            Text(
              l10n.paginationSummary(
                ThaiNumber.integer(page.firstItem),
                ThaiNumber.integer(page.lastItem),
                ThaiNumber.integer(page.total),
              ),
            ),
            Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(l10n.paginationPerPage),
                const SizedBox(width: AppSpace.s2),
                RingFocus(
                  child: DropdownButton<int>(
                    value: PerPage.resolve(page.perPage),
                    underline: const SizedBox.shrink(),
                    focusColor: AppThemeColors.transparent,
                    items: [
                      for (final size in PerPage.options) DropdownMenuItem(value: size, child: Text('$size')),
                    ],
                    onChanged: (size) => onPerPageChanged(PerPage.resolve(size)),
                  ),
                ),
                const SizedBox(width: AppSpace.s4),
                previous,
                for (final number in _window(page.currentPage, page.lastPage))
                  number == null
                      ? const Padding(padding: EdgeInsets.symmetric(horizontal: AppSpace.s1), child: Text('…'))
                      : _PageNumber(number: number, current: number == page.currentPage, onPressed: onPageChanged),
                next,
              ],
            ),
          ],
        );
      },
    );
  }

  /// 1 … 4 5 6 … 20 (null = gap).
  static List<int?> _window(int current, int last) {
    final pages = <int>{1, last, current - 1, current, current + 1}.where((p) => p >= 1 && p <= last).toList()..sort();
    final result = <int?>[];
    for (final page in pages) {
      if (result.isNotEmpty && result.last != null && page - result.last! > 1) result.add(null);
      result.add(page);
    }
    return result;
  }
}

class _NavButton extends StatelessWidget {
  const _NavButton({required this.label, required this.icon, required this.onPressed, this.iconAfter = false});

  final String label;
  final IconData icon;
  final VoidCallback? onPressed;
  final bool iconAfter;

  @override
  Widget build(BuildContext context) {
    final iconWidget = Icon(icon, size: AppIcons.sizeSmall);
    return RingFocus(
      keyboardOnly: true,
      child: TextButton(
        onPressed: onPressed,
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (!iconAfter) iconWidget,
            Text(label),
            if (iconAfter) iconWidget,
          ],
        ),
      ),
    );
  }
}

class _PageNumber extends StatelessWidget {
  const _PageNumber({required this.number, required this.current, required this.onPressed});

  final int number;
  final bool current;
  final ValueChanged<int> onPressed;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      selected: current,
      child: RingFocus(
        keyboardOnly: true,
        child: TextButton(
          onPressed: current ? null : () => onPressed(number),
          style: current
              ? TextButton.styleFrom(
                  disabledForegroundColor: AppColors.brand700,
                  backgroundColor: AppColors.brand50,
                )
              : null,
          child: Text(ThaiNumber.integer(number)),
        ),
      ),
    );
  }
}
