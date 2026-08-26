import 'package:flutter/material.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Persistent top banner for demo / training / environment modes.
///
/// Shown on every [TesScreenScaffold] and home — not as a scan-time toast.
class MobileDemoBanner extends StatelessWidget {
  const MobileDemoBanner({
    super.key,
    this.compact = false,
    this.asAppBarStrip = false,
  });

  /// Tighter padding when placed under [AppBar].
  final bool compact;

  /// Full-bleed strip for [AppBar.bottom] (no side margin).
  final bool asAppBarStrip;

  static bool shouldShowForConfig(MobileRemoteConfig cfg) {
    if (MobileAppPolicy.isTrainingMode(null)) {
      return true;
    }
    if (cfg.flags.demoModeActive) {
      return true;
    }
    return cfg.shouldShowBanner;
  }

  static String labelForConfig(MobileRemoteConfig cfg) {
    // แยกโหมดฝึกอบรมรายคนจาก Demo ทั้งระบบ — กันเข้าใจผิดว่าเปิด demo ไว้
    if (MobileAppPolicy.isTrainingMode(null)) {
      return 'โหมดฝึกอบรม';
    }
    if (cfg.flags.demoModeActive) {
      return 'Demo Mode';
    }
    if (cfg.shouldShowBanner && cfg.bannerText.trim().isNotEmpty) {
      return cfg.bannerText.trim();
    }
    return '';
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: MobileConfigService.instance,
      builder: (context, _) {
        final cfg = MobileConfigService.instance.config;
        if (!shouldShowForConfig(cfg)) {
          return const SizedBox.shrink();
        }
        final text = labelForConfig(cfg);
        if (text.isEmpty) {
          return const SizedBox.shrink();
        }

        final isTraining = MobileAppPolicy.isTrainingMode(null);
        final bg = isTraining || cfg.flags.demoModeActive
            ? AppTheme.warningContainer
            : AppTheme.warningContainer;
        final fg = AppTheme.warningDark;

        final content = Row(
          children: [
            Icon(
              isTraining ? Icons.school_outlined : Icons.science_outlined,
              size: asAppBarStrip ? 16 : 18,
              color: fg,
            ),
            SizedBox(width: asAppBarStrip ? 6 : 8),
            Expanded(
              child: Text(
                text,
                maxLines: asAppBarStrip ? 1 : 2,
                overflow: TextOverflow.ellipsis,
                style: AppTheme.prompt(
                  fontSize: asAppBarStrip || compact ? 12 : 13,
                  fontWeight: FontWeight.w700,
                  color: fg,
                  height: 1.3,
                ),
              ),
            ),
          ],
        );

        if (asAppBarStrip) {
          return Material(
            color: bg,
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              decoration: BoxDecoration(
                color: bg,
                border: Border(
                  bottom: BorderSide(
                    color: AppTheme.warning.withValues(alpha: 0.35),
                  ),
                ),
              ),
              child: content,
            ),
          );
        }

        return Container(
          width: double.infinity,
          margin: EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            compact ? 4 : AppTheme.screenPaddingV,
            AppTheme.screenPaddingH,
            compact ? 4 : AppTheme.screenPaddingV,
          ),
          padding: EdgeInsets.symmetric(
            horizontal: 12,
            vertical: compact ? 6 : 8,
          ),
          decoration: BoxDecoration(
            color: bg,
            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
            border: Border.all(color: AppTheme.warning.withValues(alpha: 0.35)),
          ),
          child: content,
        );
      },
    );
  }
}

/// PreferredSize wrapper for [AppBar.bottom] when mode banner is active.
class MobileDemoBannerAppBarBottom extends StatelessWidget
    implements PreferredSizeWidget {
  const MobileDemoBannerAppBarBottom({super.key, this.extra});

  /// Optional existing app-bar bottom (tabs etc.) stacked under the mode strip.
  final PreferredSizeWidget? extra;

  static const double _stripHeight = 32;

  @override
  Size get preferredSize {
    final extraH = extra?.preferredSize.height ?? 0;
    final cfg = MobileConfigService.instance.config;
    final show =
        MobileDemoBanner.shouldShowForConfig(cfg) &&
        MobileDemoBanner.labelForConfig(cfg).isNotEmpty;
    return Size.fromHeight((show ? _stripHeight : 0) + extraH);
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: MobileConfigService.instance,
      builder: (context, _) {
        final cfg = MobileConfigService.instance.config;
        final show =
            MobileDemoBanner.shouldShowForConfig(cfg) &&
            MobileDemoBanner.labelForConfig(cfg).isNotEmpty;
        return Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (show) const MobileDemoBanner(asAppBarStrip: true),
            if (extra != null) extra!,
          ],
        );
      },
    );
  }
}
