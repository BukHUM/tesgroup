import 'package:flutter/material.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';
import 'package:flutterapp/home/home_menu.dart';
import 'package:flutterapp/home/home_next_action.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// การ์ด "งานถัดไป" บนหน้าแรก (docs/mockups/home-next-action)
class HomeNextActionCard extends StatelessWidget {
  const HomeNextActionCard({
    super.key,
    required this.kind,
    required this.stats,
    required this.loading,
    required this.error,
    required this.actions,
    required this.onRetry,
    this.blockTodayWhenBacklog = true,
  });

  final HomeNextActionKind? kind;
  final HomeCollectionStatsSnapshot? stats;
  final bool loading;
  final bool error;
  final HomeMenuActions actions;
  final VoidCallback onRetry;

  /// ตั้งค่า "เคลียร์งานค้างก่อนวันนี้" — เปลี่ยนข้อความการ์ดงานค้าง
  final bool blockTodayWhenBacklog;

  @override
  Widget build(BuildContext context) {
    final k = kind;
    final s = stats;
    if (k == HomeNextActionKind.checkIn) {
      return _checkIn(context);
    }
    if (s == null) {
      if (loading) return const _SkeletonCard();
      if (error) return _error();
      return const SizedBox.shrink();
    }
    return switch (k) {
      HomeNextActionKind.backlog => _backlog(context, s),
      HomeNextActionKind.transferShipment => _transfer(
        context,
        s.activeShipment!,
      ),
      HomeNextActionKind.collectionProgress => _progress(context, s),
      HomeNextActionKind.endOfDay => _endOfDay(context, s),
      HomeNextActionKind.noWork => _noWork(),
      _ => const SizedBox.shrink(),
    };
  }

  Widget _checkIn(BuildContext context) {
    return _CardShell(
      tone: _Tone.primary,
      children: [
        const _Eyebrow('ขั้นแรกของวันนี้', color: Colors.white),
        _Title(homeCheckinGateBannerTitle(), color: Colors.white),
        _Desc(
          homeCheckinGateBannerDetail(userinfo: actions.userinfo),
          color: Colors.white,
        ),
        _ActionButton(
          label: 'สแกนบัตรเข้างาน',
          icon: Icons.badge_outlined,
          background: Colors.white,
          foreground: AppHomeColors.primary,
          onPressed: () => actions.openCheckIn(context),
        ),
      ],
    );
  }

  Widget _backlog(BuildContext context, HomeCollectionStatsSnapshot s) {
    final today = s.total > 0 ? ' (วันนี้มี ${s.total} รายการรออยู่)' : '';
    return _CardShell(
      tone: _Tone.warning,
      children: [
        _IconHeader(
          icon: Icons.warning_amber_rounded,
          iconColor: AppHomeColors.warningText,
          eyebrow: blockTodayWhenBacklog ? 'ต้องทำก่อน' : 'งานค้าง',
          eyebrowColor: AppHomeColors.warningText,
          title: 'มีงานค้างจากวันก่อน ${s.pendingBacklog} รายการ',
        ),
        _Desc(
          blockTodayWhenBacklog
              ? 'ปิดงานค้างให้เสร็จก่อน แล้วจึงเริ่มงานของวันนี้ได้$today'
              : 'เคลียร์งานค้างไปพร้อมกับงานของวันนี้$today',
        ),
        _ActionButton(
          label: 'ดูงานค้าง',
          background: AppHomeColors.warningText,
          foreground: Colors.white,
          onPressed: () => actions.openCollection(
            context,
            filter: HospitalStatsFilter.pendingBacklog,
          ),
        ),
      ],
    );
  }

  Widget _transfer(BuildContext context, HomeActiveShipment shipment) {
    final cars = [
      if (shipment.headCarNo != null) 'หัว ${shipment.headCarNo}',
      if (shipment.trailerCarNo != null) 'พ่วง ${shipment.trailerCarNo}',
    ].join(' · ');
    final load = [
      '${shipment.itemsCount} รายการ',
      if (shipment.manifestTotalKg != null)
        '${shipment.manifestTotalKg!.toStringAsFixed(2)} กก.',
    ].join(' · ');
    return _CardShell(
      tone: _Tone.soft,
      children: [
        Row(
          children: [
            const Expanded(child: _Eyebrow('รายการส่งต่อของคุณ')),
            if (shipment.statusLabel.isNotEmpty) _Pill(shipment.statusLabel),
          ],
        ),
        _Title(shipment.tripLabel),
        _KeyValues({
          'ปลายทาง': shipment.destination ?? '—',
          'รถ': cars.isEmpty ? '—' : cars,
          'บรรทุก': load,
        }),
        _ActionButton(
          label: 'เปิดเที่ยวนี้',
          icon: Icons.local_shipping_outlined,
          background: AppHomeColors.primary,
          foreground: Colors.white,
          onPressed: () => actions.openTransferHaul(context),
        ),
      ],
    );
  }

  Widget _progress(BuildContext context, HomeCollectionStatsSnapshot s) {
    final ratio = s.total > 0 ? (s.completed / s.total).clamp(0.0, 1.0) : 0.0;
    return _CardShell(
      tone: _Tone.soft,
      children: [
        const _Eyebrow('งานเก็บขนวันนี้'),
        Semantics(
          label: 'เก็บขนเสร็จแล้ว ${s.completed} จาก ${s.total} รายการ',
          excludeSemantics: true,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.baseline,
                textBaseline: TextBaseline.alphabetic,
                children: [
                  Text(
                    '${s.completed}',
                    style: AppTheme.prompt(
                      fontSize: 28,
                      fontWeight: FontWeight.w700,
                      color: AppHomeColors.ink900,
                    ),
                  ),
                  const SizedBox(width: 6),
                  Flexible(
                    child: Text(
                      'จาก ${s.total} รายการเสร็จแล้ว',
                      style: AppTheme.prompt(
                        fontSize: 14,
                        color: AppHomeColors.ink500,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              ClipRRect(
                borderRadius: BorderRadius.circular(5),
                child: Container(
                  height: 10,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    border: Border.all(color: AppHomeColors.primaryLine),
                    borderRadius: BorderRadius.circular(5),
                  ),
                  child: FractionallySizedBox(
                    alignment: Alignment.centerLeft,
                    widthFactor: ratio,
                    child: const ColoredBox(color: AppHomeColors.logoGreenDeep),
                  ),
                ),
              ),
            ],
          ),
        ),
        Row(
          children: [
            Expanded(
              child: _Fact(
                '${s.inProgress}',
                'กำลังเก็บ',
                AppHomeColors.logoBlue,
              ),
            ),
            const SizedBox(width: AppTheme.gapMd),
            Expanded(
              child: _Fact(
                '${s.remaining}',
                'ยังไม่เริ่ม',
                AppHomeColors.warningAccent,
              ),
            ),
            const SizedBox(width: AppTheme.gapMd),
            Expanded(
              child: _Fact(
                '${s.hospitalsDue}',
                'รพ. ที่ต้องไป',
                AppMenuColor.collection.foreground,
              ),
            ),
          ],
        ),
        _ActionButton(
          label: 'ไปที่รายการเก็บขน',
          icon: Icons.local_hospital_outlined,
          background: AppHomeColors.primary,
          foreground: Colors.white,
          onPressed: () => actions.openCollection(context),
        ),
      ],
    );
  }

  Widget _endOfDay(BuildContext context, HomeCollectionStatsSnapshot s) {
    final pending = s.endDayPendingEquipment ?? 0;
    return _CardShell(
      tone: _Tone.success,
      children: [
        _IconHeader(
          icon: Icons.check_circle_outline_rounded,
          iconColor: AppHomeColors.greenText,
          eyebrow: 'เก็บขนครบแล้ว ${s.completed}/${s.total} รายการ',
          eyebrowColor: AppHomeColors.greenText,
          title: 'ปิดงานและคืนอุปกรณ์',
        ),
        _Desc(
          pending > 0
              ? 'ยังไม่ได้เช็คเอาท์อุปกรณ์ $pending ชิ้น — กดปิดงานแล้วระบบจะเช็คเอาท์ให้'
              : 'อุปกรณ์เช็คเอาท์ครบแล้ว กดปิดงานเพื่อจบวัน',
        ),
        _ActionButton(
          label: 'ปิดงาน / คืนอุปกรณ์',
          icon: Icons.nightlight_outlined,
          background: AppHomeColors.greenButton,
          foreground: Colors.white,
          onPressed: () => actions.openEndOfDay(context),
        ),
      ],
    );
  }

  Widget _noWork() {
    return _CardShell(
      tone: _Tone.neutral,
      children: [
        const _Eyebrow('งานเก็บขนวันนี้', color: AppHomeColors.ink500),
        const _Title('วันนี้ยังไม่มีงานเก็บขน'),
        const _Desc(
          'ถ้าคิดว่าควรมีงาน ดึงหน้าจอลงเพื่อโหลดใหม่ หรือแจ้งหัวหน้าสายงาน',
        ),
        _ActionButton(
          label: 'โหลดใหม่',
          icon: Icons.refresh_rounded,
          background: Colors.white,
          foreground: AppHomeColors.ink900,
          border: AppHomeColors.ink300,
          onPressed: onRetry,
        ),
      ],
    );
  }

  Widget _error() {
    return _CardShell(
      tone: _Tone.neutral,
      children: [
        const _IconHeader(
          icon: Icons.wifi_off_rounded,
          iconColor: AppHomeColors.ink500,
          eyebrow: 'งานเก็บขนวันนี้',
          eyebrowColor: AppHomeColors.ink500,
          title: 'โหลดสถานะงานไม่ได้',
        ),
        const _Desc('เมนูด้านล่างยังใช้งานได้ตามปกติ'),
        _ActionButton(
          label: 'ลองอีกครั้ง',
          icon: Icons.refresh_rounded,
          background: Colors.white,
          foreground: AppHomeColors.ink900,
          border: AppHomeColors.ink300,
          onPressed: onRetry,
        ),
      ],
    );
  }
}

enum _Tone { primary, soft, warning, success, neutral }

class _CardShell extends StatelessWidget {
  const _CardShell({required this.tone, required this.children});

  final _Tone tone;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    final (Color bg, Color line) = switch (tone) {
      _Tone.primary => (AppHomeColors.primary, AppHomeColors.primary),
      _Tone.soft => (AppHomeColors.primarySoft, AppHomeColors.primaryLine),
      _Tone.warning => (AppHomeColors.warningSoft, AppHomeColors.warningLine),
      _Tone.success => (AppHomeColors.greenSoft, AppHomeColors.greenLine),
      _Tone.neutral => (Colors.white, AppHomeColors.ink200),
    };
    final Widget stripe = switch (tone) {
      _Tone.warning => const ColoredBox(color: AppHomeColors.warningAccent),
      _Tone.success => const ColoredBox(color: AppHomeColors.logoGreen),
      _Tone.neutral => const SizedBox.shrink(),
      _ => const HomeBrandStripe(),
    };
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Container(
        constraints: const BoxConstraints(minHeight: 172),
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

class _Eyebrow extends StatelessWidget {
  const _Eyebrow(this.text, {this.color = AppHomeColors.primary});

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

class _Title extends StatelessWidget {
  const _Title(this.text, {this.color = AppHomeColors.ink900});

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

class _Desc extends StatelessWidget {
  const _Desc(this.text, {this.color = AppHomeColors.ink600});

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

class _IconHeader extends StatelessWidget {
  const _IconHeader({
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
              _Eyebrow(eyebrow, color: eyebrowColor),
              _Title(title),
            ],
          ),
        ),
      ],
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
      decoration: BoxDecoration(
        color: AppHomeColors.warningSoft,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: AppHomeColors.warningLine),
      ),
      child: Text(
        text,
        style: AppTheme.prompt(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: AppHomeColors.warningText,
        ),
      ),
    );
  }
}

class _KeyValues extends StatelessWidget {
  const _KeyValues(this.values);

  final Map<String, String> values;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        for (final e in values.entries)
          Padding(
            padding: const EdgeInsets.only(bottom: 4),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 64,
                  child: Text(
                    e.key,
                    style: AppTheme.prompt(
                      fontSize: 14,
                      color: AppHomeColors.ink500,
                    ),
                  ),
                ),
                Expanded(
                  child: Text(
                    e.value,
                    style: AppTheme.prompt(
                      fontSize: 14,
                      fontWeight: FontWeight.w500,
                      color: AppHomeColors.ink900,
                    ),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

class _Fact extends StatelessWidget {
  const _Fact(this.value, this.label, this.accent);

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

class _ActionButton extends StatelessWidget {
  const _ActionButton({
    required this.label,
    required this.background,
    required this.foreground,
    required this.onPressed,
    this.icon,
    this.border,
  });

  final String label;
  final Color background;
  final Color foreground;
  final VoidCallback onPressed;
  final IconData? icon;
  final Color? border;

  @override
  Widget build(BuildContext context) {
    final i = icon;
    return FilledButton(
      onPressed: onPressed,
      style: FilledButton.styleFrom(
        backgroundColor: background,
        foregroundColor: foreground,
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
          if (i != null) ...[Icon(i, size: 20), const SizedBox(width: 8)],
          Flexible(child: Text(label, overflow: TextOverflow.ellipsis)),
        ],
      ),
    );
  }
}

class _SkeletonCard extends StatelessWidget {
  const _SkeletonCard();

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
      label: 'กำลังโหลดสถานะงาน',
      child: _CardShell(
        tone: _Tone.neutral,
        children: [bar(120, 14), bar(200, 28), bar(null, 10), bar(null, 48)],
      ),
    );
  }
}
