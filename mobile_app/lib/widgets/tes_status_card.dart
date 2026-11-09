import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// โทนการ์ดสถานะ — ชุดเดียวกับการ์ดงานถัดไปบนหน้าแรก (docs/mockups/home-next-action)
enum TesStatusTone { primary, soft, warning, success, neutral }

/// การ์ดสถานะ: แถบสีบน 4 px + เนื้อหาเว้นระยะเท่ากัน
class TesStatusCard extends StatelessWidget {
  const TesStatusCard({
    super.key,
    required this.tone,
    required this.children,
    this.margin = const EdgeInsets.symmetric(
      horizontal: AppTheme.screenPaddingH,
    ),
    this.minHeight = 172,
  });

  final TesStatusTone tone;
  final List<Widget> children;
  final EdgeInsetsGeometry margin;
  final double minHeight;

  @override
  Widget build(BuildContext context) {
    final (Color bg, Color line) = switch (tone) {
      TesStatusTone.primary => (AppHomeColors.primary, AppHomeColors.primary),
      TesStatusTone.soft => (
        AppHomeColors.primarySoft,
        AppHomeColors.primaryLine,
      ),
      TesStatusTone.warning => (
        AppHomeColors.warningSoft,
        AppHomeColors.warningLine,
      ),
      TesStatusTone.success => (
        AppHomeColors.greenSoft,
        AppHomeColors.greenLine,
      ),
      TesStatusTone.neutral => (Colors.white, AppHomeColors.ink200),
    };
    final Widget stripe = switch (tone) {
      TesStatusTone.warning => const ColoredBox(
        color: AppHomeColors.warningAccent,
      ),
      TesStatusTone.success => const ColoredBox(color: AppHomeColors.logoGreen),
      TesStatusTone.neutral => const SizedBox.shrink(),
      _ => const HomeBrandStripe(),
    };
    return Padding(
      padding: margin,
      child: Container(
        constraints: BoxConstraints(minHeight: minHeight),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: line),
        ),
        clipBehavior: Clip.antiAlias,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SizedBox(height: 4, child: stripe),
            Padding(
              padding: const EdgeInsets.all(AppTheme.gapXl),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  for (var i = 0; i < children.length; i++) ...[
                    if (i > 0) const SizedBox(height: AppTheme.gapLg),
                    children[i],
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// เส้นสองสีแบบโลโก้ (ฟ้า | เขียว ชนกัน ไม่ไล่สี)
class HomeBrandStripe extends StatelessWidget {
  const HomeBrandStripe({super.key, this.height = 4});

  final double height;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: height,
      child: const Row(
        children: [
          Expanded(flex: 62, child: ColoredBox(color: AppHomeColors.logoBlue)),
          Expanded(flex: 38, child: ColoredBox(color: AppHomeColors.logoGreen)),
        ],
      ),
    );
  }
}

class TesStatusEyebrow extends StatelessWidget {
  const TesStatusEyebrow(
    this.text, {
    super.key,
    this.color = AppHomeColors.primary,
  });

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: AppTheme.prompt(
        fontSize: 12,
        fontWeight: FontWeight.w600,
        color: color,
      ),
    );
  }
}

class TesStatusTitle extends StatelessWidget {
  const TesStatusTitle(
    this.text, {
    super.key,
    this.color = AppHomeColors.ink900,
  });

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      header: true,
      child: Text(
        text,
        style: AppTheme.prompt(
          fontSize: 18,
          fontWeight: FontWeight.w600,
          color: color,
          height: 1.35,
        ),
      ),
    );
  }
}

class TesStatusDesc extends StatelessWidget {
  const TesStatusDesc(
    this.text, {
    super.key,
    this.color = AppHomeColors.ink600,
  });

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: AppTheme.prompt(fontSize: 14, color: color, height: 1.6),
    );
  }
}

class TesStatusIconHeader extends StatelessWidget {
  const TesStatusIconHeader({
    super.key,
    required this.icon,
    required this.iconColor,
    required this.eyebrow,
    required this.eyebrowColor,
    required this.title,
  });

  final IconData icon;
  final Color iconColor;
  final String eyebrow;
  final Color eyebrowColor;
  final String title;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(top: 2),
          child: Icon(icon, size: 24, color: iconColor),
        ),
        const SizedBox(width: AppTheme.gapLg),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TesStatusEyebrow(eyebrow, color: eyebrowColor),
              TesStatusTitle(title),
            ],
          ),
        ),
      ],
    );
  }
}

/// ตัวเลขสั้น ๆ ในการ์ด (เส้นสีด้านบนบอกประเภท)
class TesStatusFact extends StatelessWidget {
  const TesStatusFact(this.value, this.label, this.accent, {super.key});

  final String value;
  final String label;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppTheme.gapMd),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        border: Border(top: BorderSide(color: accent, width: 3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            value,
            style: AppTheme.prompt(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: AppHomeColors.ink900,
            ),
          ),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.prompt(fontSize: 12, color: AppHomeColors.ink500),
          ),
        ],
      ),
    );
  }
}

/// ปุ่มเต็มความกว้าง สูงอย่างน้อย 48 — [busy] ล็อกปุ่มและแสดงวงหมุน
class TesStatusButton extends StatelessWidget {
  const TesStatusButton({
    super.key,
    required this.label,
    required this.background,
    required this.foreground,
    required this.onPressed,
    this.icon,
    this.border,
    this.busy = false,
  });

  final String label;
  final Color background;
  final Color foreground;
  final VoidCallback? onPressed;
  final IconData? icon;
  final Color? border;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final i = icon;
    return FilledButton(
      onPressed: busy ? null : onPressed,
      style: FilledButton.styleFrom(
        backgroundColor: background,
        foregroundColor: foreground,
        disabledBackgroundColor: background.withValues(alpha: 0.7),
        disabledForegroundColor: foreground,
        minimumSize: const Size(double.infinity, 48),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          side: border != null ? BorderSide(color: border!) : BorderSide.none,
        ),
        textStyle: AppTheme.prompt(fontSize: 15, fontWeight: FontWeight.w600),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          if (busy) ...[
            SizedBox(
              width: 18,
              height: 18,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                color: foreground,
              ),
            ),
            const SizedBox(width: 8),
          ] else if (i != null) ...[
            Icon(i, size: 20),
            const SizedBox(width: 8),
          ],
          Flexible(child: Text(label, overflow: TextOverflow.ellipsis)),
        ],
      ),
    );
  }
}

/// โครงรอโหลด สูงเท่าการ์ดจริง — layout ไม่กระโดดตอนข้อมูลมา
class TesStatusSkeleton extends StatelessWidget {
  const TesStatusSkeleton({
    super.key,
    required this.semanticsLabel,
    this.margin = const EdgeInsets.symmetric(
      horizontal: AppTheme.screenPaddingH,
    ),
  });

  final String semanticsLabel;
  final EdgeInsetsGeometry margin;

  @override
  Widget build(BuildContext context) {
    Widget bar(double? width, double height) => Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: AppHomeColors.ink50,
        borderRadius: BorderRadius.circular(6),
      ),
    );
    return Semantics(
      label: semanticsLabel,
      child: TesStatusCard(
        tone: TesStatusTone.neutral,
        margin: margin,
        children: [bar(120, 14), bar(200, 28), bar(null, 10), bar(null, 48)],
      ),
    );
  }
}
