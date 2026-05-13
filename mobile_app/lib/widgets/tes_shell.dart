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
  });

  final String headline;
  /// Second line under [headline] (e.g. product name in English).
  final String? subtitle;
  /// Optional extra block below title/tagline (rare; omit for compact header).
  final Widget? meta;
  final Widget? leading;
  final Widget? trailing;

  static const EdgeInsets _padding = EdgeInsets.fromLTRB(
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
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.gray800,
                      height: 1.2,
                    ),
                  ),
                  if (subtitle != null && subtitle!.trim().isNotEmpty) ...[
                    const SizedBox(height: 3),
                    Text(
                      subtitle!.trim(),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 13,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.gray600,
                        height: 1.25,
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
  });

  final String label;
  final String? subtitle;
  final List<Color> gradientColors;
  final VoidCallback onPressed;
  final double height;

  @override
  Widget build(BuildContext context) {
    return Material(
      elevation: 1,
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
              colors: gradientColors,
            ),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 6),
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
                      fontSize: 15,
                      height: 1.15,
                    ),
                  )
                : Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        label,
                        textAlign: TextAlign.center,
                        style: GoogleFonts.prompt(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                          fontSize: 15,
                          height: 1.1,
                        ),
                      ),
                      Text(
                        subtitle!,
                        textAlign: TextAlign.center,
                        style: GoogleFonts.prompt(
                          color: Colors.white,
                          fontWeight: FontWeight.w600,
                          fontSize: 12,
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
