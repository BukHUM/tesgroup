import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

/// ปุ่มกระชับในการ์ดรายการเก็บขน — มีไอคอนตาม action
class HospitalCollectionActionButton extends StatelessWidget {
  const HospitalCollectionActionButton({
    super.key,
    required this.label,
    this.subtitle,
    required this.icon,
    required this.gradientColors,
    required this.onPressed,
    this.enabled = true,
    this.dense = false,
    this.onDisabledTap,
  });

  final String label;
  final String? subtitle;
  final IconData icon;
  final List<Color> gradientColors;
  final VoidCallback onPressed;
  final bool enabled;
  /// ปุ่มเต็มแถว (เช็คเอาท์) — สูงกว่าเล็กน้อย
  final bool dense;
  final VoidCallback? onDisabledTap;

  static const double _iconSize = 18;
  static const double _heightSingle = 38;
  static const double _heightWithSubtitle = 42;
  static const double _heightCheckout = 40;

  @override
  Widget build(BuildContext context) {
    final colors = enabled
        ? gradientColors
        : const [AppTheme.gray400, AppTheme.gray500];
    final hasSubtitle = subtitle != null && subtitle!.trim().isNotEmpty;
    final height = dense
        ? _heightCheckout
        : hasSubtitle
            ? _heightWithSubtitle
            : _heightSingle;

    return Material(
      elevation: enabled ? 1 : 0,
      shadowColor: Colors.black26,
      borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      child: InkWell(
        onTap: () {
          if (enabled) {
            onPressed();
          } else {
            onDisabledTap?.call();
          }
        },
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        child: Ink(
          height: height,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
            gradient: LinearGradient(
              begin: Alignment.centerLeft,
              end: Alignment.centerRight,
              colors: colors,
            ),
          ),
          padding: EdgeInsets.symmetric(
            horizontal: hasSubtitle ? 8 : 6,
            vertical: hasSubtitle ? 5 : 0,
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, color: Colors.white, size: _iconSize),
              const SizedBox(width: 6),
              Flexible(
                child: hasSubtitle
                    ? Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            label,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: GoogleFonts.prompt(
                              color: Colors.white,
                              fontWeight: FontWeight.w700,
                              fontSize: 11,
                              height: 1.1,
                            ),
                          ),
                          Text(
                            subtitle!,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: GoogleFonts.prompt(
                              color: Colors.white.withValues(alpha: 0.9),
                              fontWeight: FontWeight.w500,
                              fontSize: 9,
                              height: 1.1,
                            ),
                          ),
                        ],
                      )
                    : Text(
                        label,
                        textAlign: TextAlign.center,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.prompt(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                          fontSize: 11,
                          height: 1.1,
                        ),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// ไอคอนมาตรฐานต่อปุ่มในการ์ดเก็บขน
abstract class HospitalCollectionActionIcons {
  static const IconData depart = Icons.directions_car_rounded;
  static const IconData checkIn = Icons.login_rounded;
  static const IconData map = Icons.map_rounded;
  static const IconData checkOut = Icons.logout_rounded;
  static const IconData unload = Icons.inventory_2_outlined;
  static const IconData collect = Icons.scale_rounded;
  static const IconData reprint = Icons.print_rounded;
}
