import 'package:flutter/material.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// เตือนบนหน้าแรกเมื่อยังไม่ผ่าน check-in gate — เมนูอื่นถูกซ่อน
class HomeCheckinGateBanner extends StatelessWidget {
  const HomeCheckinGateBanner({super.key, this.userinfo});

  final dynamic userinfo;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        8,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: AppTheme.warningContainer,
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          border: Border.all(color: AppTheme.warning.withValues(alpha: 0.4)),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Padding(
              padding: EdgeInsets.only(top: 2),
              child: Icon(
                Icons.badge_outlined,
                size: 22,
                color: AppTheme.warningDark,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    homeCheckinGateBannerTitle(),
                    style: AppTheme.prompt(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.warningDark,
                      height: 1.35,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    homeCheckinGateBannerDetail(userinfo: userinfo),
                    style: AppTheme.prompt(
                      fontSize: 12,
                      color: AppTheme.gray700,
                      height: 1.4,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
