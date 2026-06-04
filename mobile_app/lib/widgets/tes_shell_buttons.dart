import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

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
        onTap: enabled ? onPressed : null,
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
