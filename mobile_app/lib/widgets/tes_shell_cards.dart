import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// White elevated card (login form, modals).
class TesElevatedCard extends StatelessWidget {
  const TesElevatedCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(24),
  });

  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        border: Border.all(color: AppTheme.gray300),
        boxShadow: AppTheme.cardShadow,
      ),
      padding: padding,
      child: child,
    );
  }
}

/// White stat tile — matches web `.tes-card.stats-card` (label, value, icon badge).
class TesDashboardStatCard extends StatelessWidget {
  const TesDashboardStatCard({
    super.key,
    required this.label,
    required this.value,
    required this.icon,
    required this.accent,
    this.hint,
    this.loading = false,
  });

  final String label;
  final int? value;
  final IconData icon;
  final Color accent;
  final String? hint;
  final bool loading;

  @override
  Widget build(BuildContext context) {
    final iconBg = accent.withValues(alpha: 0.12);
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.gray200),
        boxShadow: AppTheme.cardShadow,
      ),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      label,
                      style: AppTheme.prompt(
                        fontSize: 13,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.gray600,
                        height: 1.25,
                      ),
                    ),
                    const SizedBox(height: 6),
                    SizedBox(
                      height: 32,
                      child: loading
                          ? Align(
                              alignment: Alignment.centerLeft,
                              child: SizedBox(
                                width: 22,
                                height: 22,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: accent,
                                ),
                              ),
                            )
                          : Text(
                              '${value ?? 0}',
                              style: AppTheme.prompt(
                                fontSize: 26,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.gray800,
                              ),
                            ),
                    ),
                    Text(
                      'รายการ',
                      style: AppTheme.prompt(
                        fontSize: 11,
                        color: AppTheme.gray500,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: iconBg,
                  borderRadius: BorderRadius.circular(10),
                ),
                alignment: Alignment.center,
                child: Icon(icon, size: 22, color: accent),
              ),
            ],
          ),
          if (hint != null && hint!.isNotEmpty) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                Icon(
                  Icons.info_outline_rounded,
                  size: 14,
                  color: accent,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    hint!,
                    style: AppTheme.prompt(
                      fontSize: 12,
                      fontWeight: FontWeight.w500,
                      color: accent,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
/// Tappable list row / block: white card, border, [AppTheme.radiusMd].
class TesListCard extends StatelessWidget {
  const TesListCard({
    super.key,
    required this.child,
    this.onTap,
    this.padding = const EdgeInsets.symmetric(
      horizontal: AppTheme.screenPaddingH,
      vertical: AppTheme.gapMd,
    ),
    this.margin = const EdgeInsets.symmetric(
      horizontal: AppTheme.screenPaddingH,
      vertical: AppTheme.gapSm,
    ),
  });

  final Widget child;
  final VoidCallback? onTap;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry margin;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: margin,
      child: Material(
        color: Colors.white,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          side: const BorderSide(color: AppTheme.gray200),
        ),
        child: onTap != null
            ? InkWell(
                onTap: onTap,
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                child: Padding(
                  padding: padding,
                  child: child,
                ),
              )
            : Padding(
                padding: padding,
                child: child,
              ),
      ),
    );
  }
}
