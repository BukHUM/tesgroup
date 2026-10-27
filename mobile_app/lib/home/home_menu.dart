import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.page.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';
import 'package:flutterapp/endofday/end_of_day_page.dart';
import 'package:flutterapp/factory/factory.page.dart';
import 'package:flutterapp/factory_visit/factory_visit_list_page.dart';
import 'package:flutterapp/firstweight/firstweight.page.dart';
import 'package:flutterapp/home/testshare.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.page.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_haul_page.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_yard_page.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

/// การนำทางจากหน้าแรก — ใช้ร่วมกันระหว่างแถวเมนูและการ์ดงานถัดไป
class HomeMenuActions {
  const HomeMenuActions({
    required this.userinfo,
    required this.isNeedCheckIN,
    required this.onCheckInResult,
    this.onReturn,
  });

  final dynamic userinfo;
  final bool isNeedCheckIN;
  final void Function(bool needCheckIn) onCheckInResult;

  /// เรียกเมื่อกลับมาหน้าแรก (เช่น ให้การ์ดงานถัดไปโหลดสถานะใหม่)
  final VoidCallback? onReturn;

  Future<void> _push(BuildContext context, Widget page) async {
    await Navigator.of(
      context,
    ).push(MaterialPageRoute<void>(builder: (_) => page));
    onReturn?.call();
  }

  void openCollection(BuildContext context, {HospitalStatsFilter? filter}) {
    _push(context, Hospitals(userinfo: userinfo, statsFilter: filter));
  }

  void openFactory(BuildContext context) =>
      _push(context, FactoryPage(userinfo: userinfo));

  void openFactoryVisit(BuildContext context) =>
      _push(context, const FactoryVisitListPage());

  void openTransferHub(BuildContext context) =>
      _push(context, const TransferHubYardPage());

  void openTransferHaul(BuildContext context) =>
      _push(context, const TransferHubHaulPage());

  void openTankChange(BuildContext context) =>
      _push(context, ReqChangePosPage());

  void openFirstWeight(BuildContext context) =>
      _push(context, FirstWeight(paramsdatatype: ''));

  void openCheckIn(BuildContext context) {
    final needBeforeRoute = isNeedCheckIN;
    Navigator.of(context)
        .push(
          MaterialPageRoute(builder: (_) => CheckInPrepare(userinfo: userinfo)),
        )
        .then((Object? res) {
          onCheckInResult(resolveCheckInAfterPop(res, needBeforeRoute));
          onReturn?.call();
          if (!context.mounted) {
            return;
          }
          if (res == kCheckInPrepareGoCollection &&
              MobileAppPolicy.isMenuEnabled('collection')) {
            openCollection(context);
          }
        });
  }

  void openEndOfDay(BuildContext context) {
    Navigator.of(context)
        .push(
          MaterialPageRoute(builder: (_) => EndOfDayPage(userinfo: userinfo)),
        )
        .then((Object? res) {
          // จบวัน — ล็อกเมนูใหม่เฉพาะพนักงานขับรถ/เก็บขน
          if (res == true &&
              MobileAppPolicy.requiresTripCheckinGate(userinfo)) {
            onCheckInResult(true);
          }
          onReturn?.call();
        });
  }
}

/// ตัวเลขบนปุ่มเมนู (เช่น เหลือ 5 / ค้าง 2)
class HomeMenuBadge {
  const HomeMenuBadge(this.label, {this.danger = false});

  final String label;
  final bool danger;
}

/// เมนูหลักบนหน้าแรก — จัดกลุ่มตามลำดับงาน (docs/mockups/home-next-action)
class HomeMainMenuColumn extends StatelessWidget {
  const HomeMainMenuColumn({
    super.key,
    required this.actions,
    this.badges = const {},
  });

  final HomeMenuActions actions;

  /// ตัวเลขต่อเมนู (key = menu key เช่น `collection`)
  final Map<String, HomeMenuBadge> badges;

  @override
  Widget build(BuildContext context) {
    if (actions.isNeedCheckIN &&
        MobileAppPolicy.isMenuEnabled('checkin_prepare')) {
      // ปุ่มสแกนเข้างานอยู่ในการ์ดงานถัดไปแล้ว — ตรงนี้บอกแค่ว่าเมนูถูกล็อก
      return const _LockedMenuNote();
    }

    bool on(String key) => MobileAppPolicy.isMenuEnabled(key);

    final groups = <Widget>[
      _HomeMenuGroup(
        title: 'งานประจำวัน',
        accent: AppHomeColors.logoBlue,
        children: [
          if (on('collection'))
            _HomeMenuRow(
              title: 'รายการเก็บขน',
              subtitle: 'โรงพยาบาลที่ต้องเก็บ',
              icon: FontAwesomeIcons.hospital.data,
              color: AppMenuColor.collection,
              badge: badges['collection'],
              onTap: () => actions.openCollection(context),
            ),
          if (on('factory'))
            _HomeMenuRow(
              title: 'ส่งโรงงานเผา',
              subtitle: 'รายการส่งมูลฝอยไปโรงงานเผา',
              icon: FontAwesomeIcons.industry.data,
              color: AppMenuColor.factory,
              onTap: () => actions.openFactory(context),
            ),
          // แยกจาก factory — ตั้งค่า Home ต่อบทบาทเปิดได้ทีละปุ่ม (อย่าซ่อนเมื่อ factory เปิด)
          if (on('factory_visit'))
            _HomeMenuRow(
              title: 'ที่โรงกำจัด',
              subtitle: 'ชั่งน้ำหนักและรับรายการที่โรง',
              icon: FontAwesomeIcons.weightScale.data,
              color: AppMenuColor.factoryVisit,
              onTap: () => actions.openFactoryVisit(context),
            ),
        ],
      ),
      _HomeMenuGroup(
        title: 'ส่งต่อ',
        accent: AppHomeColors.logoGreen,
        children: [
          if (on('transfer_hub'))
            _HomeMenuRow(
              title: 'รายการหน้าลาน',
              subtitle: 'รายการตกค้างที่ศูนย์พัก',
              icon: FontAwesomeIcons.warehouse.data,
              color: AppMenuColor.transferHub,
              onTap: () => actions.openTransferHub(context),
            ),
          if (on('transfer_haul'))
            _HomeMenuRow(
              title: 'รายการส่งต่อโรงกำจัด',
              subtitle: 'ขนจากศูนย์พักไปส่งโรงกำจัด',
              icon: FontAwesomeIcons.truck.data,
              color: AppMenuColor.transferHaul,
              badge: badges['transfer_haul'],
              onTap: () => actions.openTransferHaul(context),
            ),
        ],
      ),
      _HomeMenuGroup(
        title: 'เริ่มและปิดวัน',
        accent: AppMenuColor.endOfDay.foreground,
        children: [
          if (on('checkin_prepare'))
            _HomeMenuRow(
              title: 'สแกนเข้างาน',
              subtitle: 'นำรถ อุปกรณ์ และถังขึ้นรถ',
              icon: FontAwesomeIcons.idCard.data,
              color: AppMenuColor.checkIn,
              onTap: () => actions.openCheckIn(context),
            ),
          if (on('end_of_day'))
            _HomeMenuRow(
              title: 'ปิดงาน',
              subtitle: 'คืนอุปกรณ์และเช็คเอาท์',
              icon: FontAwesomeIcons.moon.data,
              color: AppMenuColor.endOfDay,
              badge: badges['end_of_day'],
              onTap: () => actions.openEndOfDay(context),
            ),
        ],
      ),
      _HomeMenuGroup(
        title: 'อื่น ๆ',
        accent: AppHomeColors.ink300,
        compactGrid: true,
        children: [
          if (on('tank_change'))
            _HomeMenuTile(
              title: 'ขอเปลี่ยนข้อมูลถัง',
              icon: FontAwesomeIcons.penToSquare.data,
              color: AppMenuColor.tankChange,
              onTap: () => actions.openTankChange(context),
            ),
          if (on('first_weight'))
            _HomeMenuTile(
              title: 'ชั่งถังครั้งแรก',
              icon: FontAwesomeIcons.database.data,
              color: AppMenuColor.firstWeight,
              onTap: () => actions.openFirstWeight(context),
            ),
        ],
      ),
    ].where((g) => (g as _HomeMenuGroup).children.isNotEmpty).toList();

    if (groups.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(16),
          child: Text(
            'ไม่มีเมนูที่เปิดใช้งาน — ติดต่อผู้ดูแลระบบ',
            textAlign: TextAlign.center,
          ),
        ),
      );
    }

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: LayoutBuilder(
        builder: (context, constraints) {
          // แท็บเล็ต: กลุ่มเมนู 2 คอลัมน์
          if (constraints.maxWidth >= 640) {
            final half = (constraints.maxWidth - AppTheme.gapXl) / 2;
            return Wrap(
              spacing: AppTheme.gapXl,
              runSpacing: AppTheme.gapXl,
              children: [
                for (final g in groups) SizedBox(width: half, child: g),
              ],
            );
          }
          return Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              for (var i = 0; i < groups.length; i++) ...[
                if (i > 0) const SizedBox(height: AppTheme.gapXl),
                groups[i],
              ],
            ],
          );
        },
      ),
    );
  }
}

class _LockedMenuNote extends StatelessWidget {
  const _LockedMenuNote();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: AppTheme.screenPaddingH + 4,
      ),
      child: Row(
        children: [
          const Icon(
            Icons.lock_outline_rounded,
            size: 16,
            color: AppHomeColors.ink500,
          ),
          const SizedBox(width: AppTheme.gapMd),
          Expanded(
            child: Text(
              'เมนูอื่นจะเปิดหลังสแกนเข้างาน',
              style: AppTheme.prompt(fontSize: 13, color: AppHomeColors.ink500),
            ),
          ),
        ],
      ),
    );
  }
}

class _HomeMenuGroup extends StatelessWidget {
  const _HomeMenuGroup({
    required this.title,
    required this.accent,
    required this.children,
    this.compactGrid = false,
  });

  final String title;
  final Color accent;
  final List<Widget> children;
  final bool compactGrid;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      container: true,
      label: title,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.only(left: 4, bottom: AppTheme.gapMd),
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
                Flexible(
                  child: Text(
                    title,
                    style: AppTheme.prompt(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: AppHomeColors.ink600,
                    ),
                  ),
                ),
              ],
            ),
          ),
          if (compactGrid)
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (var i = 0; i < 2; i++) ...[
                  if (i > 0) const SizedBox(width: AppTheme.gapMd),
                  Expanded(
                    child: i < children.length
                        ? children[i]
                        : const SizedBox.shrink(),
                  ),
                ],
              ],
            )
          else
            for (var i = 0; i < children.length; i++) ...[
              if (i > 0) const SizedBox(height: AppTheme.gapMd),
              children[i],
            ],
        ],
      ),
    );
  }
}

class _HomeMenuIcon extends StatelessWidget {
  const _HomeMenuIcon({
    required this.icon,
    required this.color,
    this.size = 40,
  });

  final IconData icon;
  final AppMenuColor color;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: color.background,
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      ),
      alignment: Alignment.center,
      child: Icon(icon, size: size * 0.45, color: color.foreground),
    );
  }
}

class _HomeMenuRow extends StatelessWidget {
  const _HomeMenuRow({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.color,
    required this.onTap,
    this.badge,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final AppMenuColor color;
  final VoidCallback onTap;
  final HomeMenuBadge? badge;

  @override
  Widget build(BuildContext context) {
    final b = badge;
    return Material(
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(10),
        side: const BorderSide(color: AppHomeColors.ink200),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 60),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            child: Row(
              children: [
                _HomeMenuIcon(icon: icon, color: color),
                const SizedBox(width: AppTheme.gapLg),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        title,
                        style: AppTheme.prompt(
                          fontSize: 15,
                          fontWeight: FontWeight.w600,
                          color: AppHomeColors.ink900,
                        ),
                      ),
                      Text(
                        subtitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.prompt(
                          fontSize: 13,
                          color: AppHomeColors.ink500,
                        ),
                      ),
                    ],
                  ),
                ),
                if (b != null) ...[
                  const SizedBox(width: AppTheme.gapMd),
                  Flexible(
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: b.danger
                            ? AppHomeColors.dangerSoft
                            : AppHomeColors.primarySoft,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        b.label,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.prompt(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: b.danger
                              ? AppHomeColors.dangerText
                              : AppHomeColors.primary,
                        ),
                      ),
                    ),
                  ),
                ],
                const SizedBox(width: 4),
                const Icon(
                  Icons.chevron_right_rounded,
                  color: AppHomeColors.ink300,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _HomeMenuTile extends StatelessWidget {
  const _HomeMenuTile({
    required this.title,
    required this.icon,
    required this.color,
    required this.onTap,
  });

  final String title;
  final IconData icon;
  final AppMenuColor color;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(10),
        side: const BorderSide(color: AppHomeColors.ink200),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 84),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _HomeMenuIcon(icon: icon, color: color, size: 32),
                const SizedBox(height: 6),
                Text(
                  title,
                  style: AppTheme.prompt(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppHomeColors.ink900,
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

/// Legacy tiles kept for reuse (not on default home menu).
class HomeExtraMenuTiles {
  HomeExtraMenuTiles._();

  static Widget savePositionTile(BuildContext context) {
    return TesHomeMenuTile(
      gradientColors: AppGradients.position,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => FirstWeight(paramsdatatype: 'setposition'),
          ),
        );
      },
      label: 'ระบุสถานที่เก็บถัง',
      icon: FontAwesomeIcons.locationDot.data,
    );
  }

  static Widget damagedBinTile(BuildContext context) {
    return TesHomeMenuTile(
      gradientColors: AppGradients.damage,
      onPressed: () {
        Navigator.of(
          context,
        ).push(MaterialPageRoute(builder: (_) => TestShare()));
      },
      label: 'แจ้งถังชำรุดเสียหาย / จำหน่ายถัง',
      icon: FontAwesomeIcons.triangleExclamation.data,
    );
  }
}
