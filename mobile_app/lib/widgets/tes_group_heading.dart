import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// หัวข้อกลุ่มแบบหน้าแรก: แถบสี 4 px + ชื่อกลุ่ม (+ ข้อความท้ายแถว เช่น จำนวน)
class TesGroupHeading extends StatelessWidget {
  const TesGroupHeading({
    super.key,
    required this.title,
    required this.accent,
    this.trailing,
  });

  final String title;
  final Color accent;
  final String? trailing;

  @override
  Widget build(BuildContext context) {
    final t = trailing;
    return Padding(
      padding: const EdgeInsets.only(left: 4),
      child: Row(
        children: [
          Container(
            width: 4,
            height: 14,
            decoration: BoxDecoration(
              color: accent,
              borderRadius: BorderRadius.circular(2),
            ),
          ),
          const SizedBox(width: AppTheme.gapMd),
          Expanded(
            child: Semantics(
              header: true,
              child: Text(
                title,
                style: AppTheme.prompt(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppHomeColors.ink600,
                ),
              ),
            ),
          ),
          if (t != null)
            Padding(
              padding: const EdgeInsets.only(right: 4),
              child: Text(
                t,
                style: AppTheme.prompt(
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                  color: AppHomeColors.ink500,
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// ไอคอนในกรอบสีอ่อนตามเมนู ([AppMenuColor]) — ใส่ตัวอักษรย่อแทนไอคอนได้
class TesTintedIcon extends StatelessWidget {
  const TesTintedIcon({
    super.key,
    required this.color,
    this.icon,
    this.initials,
    this.size = 40,
  }) : assert(icon != null || initials != null);

  final AppMenuColor color;
  final IconData? icon;
  final String? initials;
  final double size;

  @override
  Widget build(BuildContext context) {
    final i = icon;
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: color.background,
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      ),
      alignment: Alignment.center,
      child: i != null
          ? Icon(i, size: size * 0.45, color: color.foreground)
          : Text(
              initials!,
              style: AppTheme.prompt(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: color.foreground,
              ),
            ),
    );
  }
}
