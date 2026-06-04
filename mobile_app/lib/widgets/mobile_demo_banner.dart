import 'package:flutter/material.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// Banner when demo / environment flag is active from remote config.
class MobileDemoBanner extends StatelessWidget {
  const MobileDemoBanner({super.key});

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: MobileConfigService.instance,
      builder: (context, _) {
        final cfg = MobileConfigService.instance.config;
        if (!cfg.shouldShowBanner) {
          return const SizedBox.shrink();
        }
        final text = cfg.bannerText;
        if (text.isEmpty) {
          return const SizedBox.shrink();
        }

        return Container(
          width: double.infinity,
          margin: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.screenPaddingV,
            AppTheme.screenPaddingH,
            AppTheme.screenPaddingV,
          ),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          decoration: BoxDecoration(
            color: AppTheme.warningContainer,
            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
            border: Border.all(color: AppTheme.warning.withValues(alpha: 0.35)),
          ),
          child: Row(
            children: [
              Icon(
                Icons.science_outlined,
                size: 18,
                color: AppTheme.warningDark,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  text,
                  style: AppTheme.prompt(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.warningDark,
                    height: 1.3,
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}
