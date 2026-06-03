import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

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

/// Inner flows: [AppTheme.gray50] scaffold + themed app bar + optional FAB.
class TesScreenScaffold extends StatelessWidget {
  const TesScreenScaffold({
    super.key,
    required this.title,
    required this.body,
    this.leading,
    this.actions,
    this.bottom,
    this.floatingActionButton,
    this.resizeToAvoidBottomInset,
    this.bottomNavigationBar,
  });

  final String title;
  final Widget body;
  final Widget? leading;
  final List<Widget>? actions;
  final PreferredSizeWidget? bottom;
  final Widget? floatingActionButton;
  final bool? resizeToAvoidBottomInset;
  final Widget? bottomNavigationBar;

  @override
  Widget build(BuildContext context) {
    final canPop = Navigator.of(context).canPop();
    return Scaffold(
      backgroundColor: AppTheme.gray50,
      resizeToAvoidBottomInset: resizeToAvoidBottomInset,
      appBar: AppBar(
        leading: leading ??
            (canPop
                ? IconButton(
                    icon: const Icon(Icons.arrow_back_rounded),
                    onPressed: () => Navigator.of(context).maybePop(),
                  )
                : null),
        title: Text(
          title,
          style: GoogleFonts.prompt(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            color: AppTheme.gray800,
          ),
        ),
        actions: actions,
        bottom: bottom,
      ),
      body: body,
      floatingActionButton: floatingActionButton,
      bottomNavigationBar: bottomNavigationBar,
    );
  }
}

/// Sticky bottom actions (white bar + top border).
class TesBottomBar extends StatelessWidget {
  const TesBottomBar({
    super.key,
    required this.child,
  });

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Material(
      elevation: 6,
      color: Colors.white,
      child: SafeArea(
        top: false,
        child: Container(
          width: double.infinity,
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(
              top: BorderSide(color: AppTheme.gray200),
            ),
          ),
          padding: const EdgeInsets.symmetric(
            horizontal: AppTheme.gapMd,
            vertical: AppTheme.gapSm,
          ),
          child: child,
        ),
      ),
    );
  }
}

/// Compact gradient CTA (hospital/factory action row).
class TesGradientActionButton extends StatelessWidget {
  const TesGradientActionButton({
    super.key,
    required this.label,
    this.subtitle,
    required this.gradientColors,
    required this.onPressed,
    this.height = 56,
    this.enabled = true,
    this.labelFontSize = 15,
  });

  final String label;
  final String? subtitle;
  final List<Color> gradientColors;
  final VoidCallback onPressed;
  final double height;
  final bool enabled;
  final double labelFontSize;

  @override
  Widget build(BuildContext context) {
    final colors = enabled
        ? gradientColors
        : const [AppTheme.gray400, AppTheme.gray500];
    final subtitleSize = labelFontSize >= 14 ? 12.0 : 10.0;

    return Material(
      elevation: enabled ? 1 : 0,
      shadowColor: Colors.black26,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: InkWell(
        onTap: onPressed,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Ink(
          height: height,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            gradient: LinearGradient(
              begin: Alignment.centerLeft,
              end: Alignment.centerRight,
              colors: colors,
            ),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 4),
          child: Center(
            child: subtitle == null
                ? Text(
                    label,
                    textAlign: TextAlign.center,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.prompt(
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
                      fontSize: labelFontSize,
                      height: 1.15,
                    ),
                  )
                : Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        label,
                        textAlign: TextAlign.center,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.prompt(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                          fontSize: labelFontSize,
                          height: 1.1,
                        ),
                      ),
                      Text(
                        subtitle!,
                        textAlign: TextAlign.center,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.prompt(
                          color: Colors.white.withValues(alpha: 0.92),
                          fontWeight: FontWeight.w600,
                          fontSize: subtitleSize,
                          height: 1.1,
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

/// Full-width gradient CTA (home menu / primary actions).
class TesMenuActionButton extends StatelessWidget {
  const TesMenuActionButton({
    super.key,
    required this.label,
    required this.gradientColors,
    required this.onPressed,
    this.icon,
    this.fontSize = 16,
    this.margin,
  });

  final String label;
  final List<Color> gradientColors;
  final VoidCallback onPressed;
  final IconData? icon;
  final double fontSize;
  final EdgeInsetsGeometry? margin;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: margin ??
          const EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
            vertical: AppTheme.gapSm,
          ),
      child: Material(
        elevation: 1,
        shadowColor: Colors.black.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          splashColor: Colors.white.withValues(alpha: 0.2),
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
            child: SizedBox(
              width: double.infinity,
              child: Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    if (icon != null) ...[
                      Icon(icon, color: Colors.white, size: 22),
                      const SizedBox(width: 10),
                    ],
                    Flexible(
                      child: Text(
                        label,
                        textAlign: TextAlign.center,
                        style: GoogleFonts.prompt(
                          fontSize: fontSize,
                          fontWeight: FontWeight.w600,
                          color: Colors.white,
                          height: 1.25,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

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
