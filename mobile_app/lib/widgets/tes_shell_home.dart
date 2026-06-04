import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// Home dashboard header: light blue strip (same family as [AppTheme.primaryContainer] / app bar) + title + optional tagline.
class TesHomeTopStrip extends StatelessWidget {
  const TesHomeTopStrip({
    super.key,
    required this.headline,
    this.subtitle,
    this.meta,
    this.leading,
    this.trailing,
    this.compact = false,
  });

  final String headline;
  /// Second line under [headline] (e.g. product name in English).
  final String? subtitle;
  /// Optional extra block below title/tagline (rare; omit for compact header).
  final Widget? meta;
  final Widget? leading;
  final Widget? trailing;
  final bool compact;

  EdgeInsets get _padding => compact
      ? const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          4,
          AppTheme.screenPaddingH,
          6,
        )
      : const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          8,
          AppTheme.screenPaddingH,
          10,
        );

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppTheme.primaryContainer,
      elevation: 0,
      child: Container(
        width: double.infinity,
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              AppTheme.primaryContainer,
              Colors.white.withValues(alpha: 0.92),
            ],
          ),
          border: const Border(
            bottom: BorderSide(color: AppTheme.gray200, width: 1),
          ),
        ),
        padding: _padding,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            if (leading != null) ...[
              leading!,
              const SizedBox(width: AppTheme.gapMd),
            ],
            Expanded(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    headline,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.prompt(
                      fontSize: compact ? 14 : 18,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.gray800,
                      height: 1.2,
                    ),
                  ),
                  if (subtitle != null && subtitle!.trim().isNotEmpty) ...[
                    SizedBox(height: compact ? 1 : 3),
                    Text(
                      subtitle!.trim(),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: compact ? 11 : 13,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.gray600,
                        height: 1.2,
                      ),
                    ),
                  ],
                  if (meta != null) ...[
                    const SizedBox(height: 8),
                    meta!,
                  ],
                ],
              ),
            ),
            if (trailing != null) trailing!,
          ],
        ),
      ),
    );
  }
}
/// Home menu CTA — full-width gradient (clear tap target on dashboard).
class TesHomeMenuTile extends StatelessWidget {
  const TesHomeMenuTile({
    super.key,
    required this.label,
    required this.icon,
    required this.gradientColors,
    required this.onPressed,
    this.margin,
    this.compact = false,
  });

  final String label;
  final IconData icon;
  final List<Color> gradientColors;
  final VoidCallback onPressed;
  final EdgeInsetsGeometry? margin;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final iconBox = compact ? 38.0 : 42.0;
    final vPad = compact ? 5.0 : AppTheme.gapSm;
    final labelSize = compact ? 15.0 : 16.0;
    final iconGlyph = compact ? 19.0 : 21.0;

    return Padding(
      padding: margin ??
          EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
            vertical: vPad,
          ),
      child: Material(
        elevation: 1,
        shadowColor: Colors.black.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          splashColor: Colors.white.withValues(alpha: 0.22),
          highlightColor: Colors.white.withValues(alpha: 0.12),
          child: Ink(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              gradient: LinearGradient(
                begin: Alignment.centerLeft,
                end: Alignment.centerRight,
                colors: gradientColors,
              ),
            ),
            child: Padding(
              padding: EdgeInsets.symmetric(
                horizontal: 14,
                vertical: compact ? 11 : 14,
              ),
              child: Row(
                children: [
                  Container(
                    width: iconBox,
                    height: iconBox,
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.22),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.35),
                        width: 1,
                      ),
                    ),
                    alignment: Alignment.center,
                    child: Icon(icon, size: iconGlyph, color: Colors.white),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      label,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: labelSize,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                        height: 1.22,
                      ),
                    ),
                  ),
                  Icon(
                    Icons.chevron_right_rounded,
                    color: Colors.white.withValues(alpha: 0.92),
                    size: compact ? 22 : 24,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Section label above lists or form groups (muted, Prompt).
class TesSectionTitle extends StatelessWidget {
  const TesSectionTitle(
    this.text, {
    super.key,
    this.padding,
  });

  final String text;
  final EdgeInsetsGeometry? padding;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: padding ??
          const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapXl,
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
          ),
      child: Text(
        text,
        style: AppTheme.prompt(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: AppTheme.gray600,
        ),
      ),
    );
  }
}
