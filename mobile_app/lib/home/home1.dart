import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.page.dart';
import 'package:flutterapp/factory/factory.page.dart';
import 'package:flutterapp/firstweight/firstweight.page.dart';
import 'package:flutterapp/home/testshare.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/hospitals/hospitals.page.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';

class MyHome extends StatefulWidget {
  final dynamic userinfo;
  const MyHome({super.key, required this.userinfo});

  @override
  State<MyHome> createState() => _MyHomeState();
}

class _MyHomeState extends State<MyHome> with WidgetsBindingObserver {
  static const String _appTagline = 'ระบบขนส่งมูลฝอยติดเชื้อ';

  /// Vertical rhythm between major blocks (time, stats, menus).
  static const double _sectionGapY = 16;
  static const double _menuStackGapY = 8;
  static const double _menuGroupGapY = 24;

  /// Soft card fills so blocks do not merge with [AppTheme.gray50] scaffold.
  static const Color _timeCardFill = Color(0xFFE0F2FE);
  static const Color _statTotalFill = Color(0xFFEFF6FF);
  static const Color _statSuccessFill = Color(0xFFECFDF5);
  static const Color _statPendingFill = Color(0xFFFFF7ED);

  final ValueNotifier<DateTime> _serverClock =
      ValueNotifier<DateTime>(DateTime(1900, 1, 1));
  bool isShowError = true;
  bool isNeedCheckIN = false;

  int _statsTotal = 0;
  int _statsCompleted = 0;
  int _statsPending = 0;
  String _statsDateRaw = '';
  bool _statsLoading = true;
  bool _statsError = false;

  /// Opens the home drawer (hamburger).
  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();

  /// Local UI clock (1s tick). Cancelled in [dispose] so widget tests do not leak timers.
  Timer? _localClockTimer;

  /// Coalesce rapid [Navigator.pop] chains that each request home stats.
  Timer? _statsRefreshDebounce;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    checkTimeDIFF();
    _serverClock.value = DateTime(1900, 1, 1);
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      await GpsRequirement.ensureEnabled(context);
      if (!mounted) return;
      fetchGetDateTime();
      fetchHomeCollectionStats();
      _scheduleLocalClockTick();
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    super.didChangeAppLifecycleState(state);
    if (state == AppLifecycleState.resumed) {
      unawaited(_recheckGpsAfterResume());
    }
  }

  Future<void> _recheckGpsAfterResume() async {
    if (!mounted) return;
    await GpsRequirement.ensureEnabled(context);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _localClockTimer?.cancel();
    _statsRefreshDebounce?.cancel();
    _serverClock.dispose();
    super.dispose();
  }

  void checkTimeDIFF() {
    try {
      final raw = widget.userinfo['checkin_diff_hh'];
      if (raw == null) return;
      final diff = int.parse(raw.toString().replaceAll('null', '999'));
      if (diff > 15) {
        isNeedCheckIN = true;
      }
    } catch (_) {}
  }

  /// Full-width menu tile (same horizontal inset as stats / time cards).
  Widget _menuButton({
    required BuildContext context,
    required VoidCallback onPressed,
    required String label,
    required List<Color> gradientColors,
    IconData? icon,
    double fontSize = 16,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      key: _scaffoldKey,
      backgroundColor: AppTheme.gray50,
      endDrawer: _buildHomeDrawer(context),
      body: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _topHomeBar(),
            Expanded(
              child: RefreshIndicator(
                color: AppTheme.primary600,
                onRefresh: () async {
                  fetchGetDateTime();
                  await fetchHomeCollectionStats();
                },
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.only(bottom: AppTheme.gapXl),
                  child: Column(
                    children: <Widget>[
                      const SizedBox(height: _sectionGapY),
                      _homeCurrentTimeCard(),
                      const SizedBox(height: _sectionGapY),
                      _statsSection(),
                      const SizedBox(height: _sectionGapY),
                      sizeBox(0),
                      btnHospitalTransection(),
                      sizeBox(_menuStackGapY),
                      btnFactoryTransection(),
                      sizeBox(_menuGroupGapY),
                      btnScanQrCheckIN(),
                      const SizedBox(height: _menuStackGapY),
                      btnRequestChangePosition(),
                      const SizedBox(height: _menuStackGapY),
                      btnScanQrSaveFirstWeight(),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _homeAppIcon({double size = 48}) {
    final errIconSize = size >= 44 ? 36.0 : 28.0;
    final radius = size >= 44 ? 12.0 : 10.0;
    return ClipRRect(
      borderRadius: BorderRadius.circular(radius),
      child: Image.asset(
        'images/app_icon_wtms.png',
        width: size,
        height: size,
        fit: BoxFit.cover,
        errorBuilder: (_, __, ___) => FaIcon(
          FontAwesomeIcons.recycle,
          size: errIconSize,
          color: AppTheme.primary600,
        ),
      ),
    );
  }

  /// Compact strip: same gradient + typography as [TesHomeTopStrip] (no tall [DrawerHeader]).
  Widget _drawerCompactHeader(String displayName) {
    return Material(
      color: AppTheme.primaryContainer,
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
        padding: const EdgeInsets.fromLTRB(14, 10, 10, 10),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _homeAppIcon(size: 40),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    Services().companyShotName,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.prompt(
                      fontSize: 17,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.gray800,
                      height: 1.2,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    _appTagline,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.prompt(
                      fontSize: 12,
                      fontWeight: FontWeight.w500,
                      color: AppTheme.gray600,
                      height: 1.25,
                    ),
                  ),
                  if (displayName.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Text(
                      displayName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.prompt(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHomeDrawer(BuildContext context) {
    final u = widget.userinfo;
    String gv(String k) {
      if (u is! Map) return '';
      return u[k]?.toString().trim() ?? '';
    }

    final displayName = gv('full_name').isNotEmpty ? gv('full_name') : gv('uname');

    return Drawer(
      backgroundColor: AppTheme.gray50,
      child: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _drawerCompactHeader(displayName),
            Expanded(
              child: ListView(
                padding: EdgeInsets.zero,
                children: [
                  ListTile(
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 2,
                    ),
                    leading: const FaIcon(
                      FontAwesomeIcons.user,
                      color: AppTheme.primary700,
                      size: 20,
                    ),
                    title: Text(
                      'โปรไฟล์',
                      style: GoogleFonts.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray800,
                      ),
                    ),
                    onTap: () {
                      Navigator.of(context).pop();
                      _showProfileBottomSheet();
                    },
                  ),
                  const Divider(height: 1, thickness: 1, color: AppTheme.gray200),
                  ListTile(
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 2,
                    ),
                    leading: const FaIcon(
                      FontAwesomeIcons.rightFromBracket,
                      color: AppTheme.error,
                      size: 20,
                    ),
                    title: Text(
                      'ออกจากระบบ',
                      style: GoogleFonts.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.error,
                      ),
                    ),
                    onTap: () {
                      Navigator.of(context).pop();
                      _performLogout();
                    },
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showProfileBottomSheet() {
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder: (ctx) {
        final u = widget.userinfo;
        String gv(String k) {
          if (u is! Map) return '';
          return u[k]?.toString().trim() ?? '';
        }

        Widget row(String label, String value) {
          if (value.isEmpty) return const SizedBox.shrink();
          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: 88,
                  child: Text(
                    label,
                    style: GoogleFonts.prompt(
                      fontSize: 13,
                      color: AppTheme.gray600,
                    ),
                  ),
                ),
                Expanded(
                  child: Text(
                    value,
                    style: GoogleFonts.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
          );
        }

        return Padding(
          padding: const EdgeInsets.fromLTRB(20, 4, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'โปรไฟล์',
                style: GoogleFonts.prompt(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 12),
              row('ชื่อ', gv('full_name')),
              row('ไอดี', gv('uname')),
              row('อีเมล', gv('email')),
              row('เบอร์', gv('phone')),
            ],
          ),
        );
      },
    );
  }

  Future<void> _performLogout() async {
    final sv = Services();
    sv.showLoading = false;
    await sv.revokeAuthTokenOnServer();
    await sv.setGlobalVariable(sv.keyUserProfile, '');
    await sv.setGlobalVariable(sv.keyToken, '');
    await sv.setGlobalVariable(sv.keyLogIdentity, '');
    if (!mounted) return;
    final materialPageRoute =
        MaterialPageRoute(builder: (BuildContext context) => const Login());
    Navigator.of(context).pushAndRemoveUntil(
      materialPageRoute,
      (Route<dynamic> route) => false,
    );
  }

  Widget _topHomeBar() {
    return TesHomeTopStrip(
      headline: Services().companyShotName,
      subtitle: _appTagline,
      leading: _homeAppIcon(),
      trailing: IconButton(
        icon: const Icon(Icons.menu_rounded),
        tooltip: 'เมนู',
        color: AppTheme.primary700,
        onPressed: () => _scaffoldKey.currentState?.openEndDrawer(),
      ),
    );
  }

  /// เวลาที่ sync จากเซิร์ฟเวอร์ + tick ทุกวินาที — อัปเดตเฉพาะการ์ดเวลา (ไม่ rebuild ทั้งเมนู)
  Widget _homeCurrentTimeCard() {
    return ValueListenableBuilder<DateTime>(
      valueListenable: _serverClock,
      builder: (context, value, __) {
        final timeStr =
            DateFormat('dd/MM/yyyy HH:mm:ss').format(value);
        return Padding(
          padding:
              const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
          child: Material(
            color: _timeCardFill,
            elevation: 0,
            shadowColor: Colors.transparent,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              side: BorderSide(
                  color: AppTheme.primary500.withValues(alpha: 0.35)),
            ),
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.schedule_rounded,
                      size: 22, color: AppTheme.primary600),
                  const SizedBox(width: AppTheme.gapLg),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'เวลาปัจจุบัน',
                          style: GoogleFonts.prompt(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.gray700,
                            letterSpacing: 0.15,
                          ),
                        ),
                        const SizedBox(height: AppTheme.gapSm),
                        Text(
                          timeStr,
                          style: GoogleFonts.prompt(
                            fontSize: 17,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.gray800,
                          ),
                        ),
                        if (isShowError) ...[
                          const SizedBox(height: AppTheme.gapSm),
                          Text(
                            'กำลังรอเวลาจากเซิร์ฟเวอร์…',
                            style: GoogleFonts.prompt(
                              fontSize: 12,
                              color: AppTheme.error,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  String _formatStatDate(String ymd) {
    final d = DateTime.tryParse(ymd);
    if (d == null) return ymd;
    return DateFormat('dd/MM/yyyy').format(d);
  }

  String _statsCaption() {
    if (_statsDateRaw.isNotEmpty) {
      return 'สรุปรายการตามวันที่เอกสาร ${_formatStatDate(_statsDateRaw)}';
    }
    return 'สรุปรายการตามวันที่เอกสารวันนี้';
  }

  Widget _statsSection() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            _statsCaption(),
            style: GoogleFonts.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: AppTheme.gray700,
              height: 1.3,
            ),
          ),
          const SizedBox(height: AppTheme.gapMd),
          _statCard(
            label: 'รายการเก็บขนทั้งหมด',
            value: _statsLoading ? null : _statsTotal,
            accent: AppTheme.primary600,
            icon: FontAwesomeIcons.clipboardList,
            cardFill: _statTotalFill,
            borderColor: AppTheme.primary500.withValues(alpha: 0.28),
          ),
          const SizedBox(height: AppTheme.gapMd),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: _statCard(
                  label: 'รายการสำเร็จ',
                  value: _statsLoading ? null : _statsCompleted,
                  accent: AppTheme.success,
                  icon: FontAwesomeIcons.circleCheck,
                  cardFill: _statSuccessFill,
                  borderColor: AppTheme.success.withValues(alpha: 0.35),
                ),
              ),
              const SizedBox(width: AppTheme.gapMd),
              Expanded(
                child: _statCard(
                  label: 'รายการที่กำลังดำเนินการ',
                  value: _statsLoading ? null : _statsPending,
                  accent: const Color(0xFFF59E0B),
                  icon: FontAwesomeIcons.clock,
                  cardFill: _statPendingFill,
                  borderColor: const Color(0xFFF59E0B).withValues(alpha: 0.4),
                ),
              ),
            ],
          ),
          if (_statsError && !_statsLoading) ...[
            const SizedBox(height: AppTheme.gapMd),
            Text(
              'ไม่สามารถโหลดสถิติได้ — ดึงลงเพื่อลองใหม่',
              style: GoogleFonts.prompt(fontSize: 11, color: AppTheme.error),
            ),
          ],
        ],
      ),
    );
  }

  Widget _statCard({
    required String label,
    required int? value,
    required Color accent,
    required IconData icon,
    required Color cardFill,
    Color? borderColor,
  }) {
    return Material(
      color: cardFill,
      elevation: 0,
      shadowColor: Colors.transparent,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        side: BorderSide(
          color: borderColor ?? AppTheme.gray200,
          width: 1,
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(10, 12, 10, 12),
        child: Column(
          children: [
            Icon(icon, size: 20, color: accent),
            const SizedBox(height: AppTheme.gapSm),
            SizedBox(
              height: 28,
              child: value == null
                  ? Center(
                      child: SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: accent,
                        ),
                      ),
                    )
                  : FittedBox(
                      fit: BoxFit.scaleDown,
                      child: Text(
                        '$value',
                        style: GoogleFonts.prompt(
                          fontSize: 22,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.gray800,
                        ),
                      ),
                    ),
            ),
            const SizedBox(height: AppTheme.gapSm),
            Text(
              label,
              textAlign: TextAlign.center,
              maxLines: 3,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.prompt(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray600,
                height: 1.25,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget sizeBox(double myHeight) {
    if (isNeedCheckIN == true) {
      myHeight = 0;
    }
    return SizedBox(height: myHeight);
  }

  Widget btnScanQrCheckIN() {
    return _menuButton(
      context: context,
      onPressed: () {
        isShowError = false;
        if (isShowError) {
        } else {
          final needBeforeRoute = isNeedCheckIN;
          final materialPageRoute = MaterialPageRoute(
            builder: (BuildContext context) => CheckInPrepare(),
          );
          Navigator.of(context).push(materialPageRoute).then((Object? res) {
            if (!mounted) return;
            setState(() {
              // หน้า prepare ส่ง null เมื่อออกโดยยังไม่มีข้อมูล check-in ที่ซิงค์ — อย่าเปลี่ยนเมนูหน้าแรก
              if (res == null) {
                isNeedCheckIN = needBeforeRoute;
              } else if (res is bool) {
                isNeedCheckIN = res;
              }
            });
            _scheduleHomeStatsRefresh();
          });
        }
      },
      label: 'สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ',
      gradientColors: const [
        Color(0xFFF59E0B),
        Color(0xFFFBBF24),
      ],
      icon: FontAwesomeIcons.idCard,
      fontSize: 17,
    );
  }

  Widget btnScanQrSaveFirstWeight() {
    return _menuButton(
      context: context,
      onPressed: () {
        isShowError = false;
        if (isShowError) {
        } else {
          final materialPageRoute = MaterialPageRoute(
            builder: (BuildContext context) =>
                FirstWeight(paramsdatatype: ''),
          );
          Navigator.of(context).push(materialPageRoute).then((res) {
            _scheduleHomeStatsRefresh();
          });
        }
      },
      label: 'เก็บน้ำหนักถังครั้งแรก',
      gradientColors: const [
        Color(0xFF5B21B6),
        Color(0xFF7C3AED),
      ],
      icon: FontAwesomeIcons.weightScale,
      fontSize: 17,
    );
  }

  Widget btnScanQrSavePositionToHosFac() {
    return _menuButton(
      context: context,
      onPressed: () {
        isShowError = false;
        if (isShowError) {
        } else {
          final materialPageRoute = MaterialPageRoute(
            builder: (BuildContext context) =>
                FirstWeight(paramsdatatype: 'setposition'),
          );
          Navigator.of(context).push(materialPageRoute).then((res) {
            _scheduleHomeStatsRefresh();
          });
        }
      },
      label: 'ระบุสถานที่เก็บถัง',
      gradientColors: const [
        Color(0xFF86198F),
        Color(0xFFC026D3),
      ],
      icon: FontAwesomeIcons.locationDot,
    );
  }

  Widget btnScanQrSendDamagedBin() {
    return _menuButton(
      context: context,
      onPressed: () {
        isShowError = false;
        if (isShowError) {
        } else {
          final materialPageRoute = MaterialPageRoute(
            builder: (BuildContext context) => TestShare(),
          );
          Navigator.of(context).push(materialPageRoute).then((res) {
            _scheduleHomeStatsRefresh();
          });
        }
      },
      label: 'แจ้งถังชำรุดเสียหาย\nแจ้งจำหน่ายถัง',
      gradientColors: const [
        Color(0xFF374151),
        Color(0xFF6B7280),
      ],
      icon: FontAwesomeIcons.triangleExclamation,
      fontSize: 12,
    );
  }

  Widget btnHospitalTransection() {
    if (isNeedCheckIN == true) {
      return const SizedBox(height: 0);
    }

    return _menuButton(
      context: context,
      onPressed: () {
        final materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => Hospitals());
        Navigator.of(context).push(materialPageRoute).then((value) {
          _scheduleHomeStatsRefresh();
        });
      },
      label: 'รายการเก็บขนมูลฝอย\nโรงพยาบาล',
      gradientColors: const [
        Color(0xFF059669),
        Color(0xFF34D399),
      ],
      icon: FontAwesomeIcons.hospital,
      fontSize: 15,
    );
  }

  Widget btnFactoryTransection() {
    if (isNeedCheckIN == true) {
      return const SizedBox(height: 0);
    }

    return _menuButton(
      context: context,
      onPressed: () {
        final materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => FactoryPage());
        Navigator.of(context).push(materialPageRoute).then((value) {
          _scheduleHomeStatsRefresh();
        });
      },
      label: 'รายการส่งมูลฝอย\nโรงงานเผา',
      gradientColors: const [
        AppTheme.primary700,
        AppTheme.primary500,
      ],
      icon: FontAwesomeIcons.industry,
      fontSize: 15,
    );
  }

  Widget btnRequestChangePosition() {
    if (isNeedCheckIN == true) {
      return const SizedBox(height: 0);
    }

    return _menuButton(
      context: context,
      onPressed: () {
        final materialPageRoute = MaterialPageRoute(
          builder: (BuildContext context) => ReqChangePosPage(),
        );
        Navigator.of(context).push(materialPageRoute).then((value) {
          _scheduleHomeStatsRefresh();
        });
      },
      label: 'ร้องขอเปลี่ยนข้อมูลถัง',
      gradientColors: const [
        Color(0xFF78350F),
        Color(0xFFB45309),
      ],
      icon: FontAwesomeIcons.penToSquare,
      fontSize: 17,
    );
  }

  void _scheduleLocalClockTick() {
    _localClockTimer?.cancel();
    if (!mounted) return;
    _serverClock.value =
        _serverClock.value.add(const Duration(seconds: 1));
    _localClockTimer = Timer(const Duration(seconds: 1), _scheduleLocalClockTick);
  }

  void _scheduleHomeStatsRefresh() {
    _statsRefreshDebounce?.cancel();
    _statsRefreshDebounce = Timer(const Duration(milliseconds: 400), () {
      if (mounted) fetchHomeCollectionStats();
    });
  }

  DateTime? _parseServerDateTime(dynamic data) {
    if (data == null) return null;
    String? s;
    if (data is Map) {
      s = data['serverDate']?.toString() ?? data['server_datetime']?.toString();
    } else if (data is List && data.isNotEmpty) {
      final row = data.first;
      if (row is Map) {
        s = row['serverDate']?.toString() ??
            row['server_datetime']?.toString();
      }
    }
    if (s == null || s.trim().isEmpty) return null;
    final t = s.trim();
    return DateTime.tryParse(t) ?? DateTime.tryParse(t.replaceFirst(' ', 'T'));
  }

  int? _readStatInt(Map<dynamic, dynamic> m, String key) {
    return int.tryParse(m[key]?.toString() ?? '');
  }

  Future<void> fetchHomeCollectionStats() async {
    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/gethomecollectionstats';
    try {
      final value = await sv.getData(null, context, null);
      if (!mounted) return;
      final sc = value['statusCode'];
      final ok = sc == 200 || sc == '200';
      if (!ok) {
        setState(() {
          _statsLoading = false;
          _statsError = true;
        });
        return;
      }
      MapHTTP res;
      try {
        res = MapHTTP.fromJson(value as Map<String, dynamic>);
      } catch (e, st) {
        debugPrint('fetchHomeCollectionStats parse: $e\n$st');
        if (!mounted) return;
        setState(() {
          _statsLoading = false;
          _statsError = true;
        });
        return;
      }
      if (res.statusCode != '200' || res.body.fnsuccess != 'true') {
        setState(() {
          _statsLoading = false;
          _statsError = true;
        });
        return;
      }
      final data = res.body.data;
      if (data is List &&
          data.isNotEmpty &&
          data.first is Map<dynamic, dynamic>) {
        final m = Map<dynamic, dynamic>.from(data.first as Map);
        setState(() {
          _statsTotal = _readStatInt(m, 'total') ?? 0;
          _statsCompleted = _readStatInt(m, 'completed') ?? 0;
          _statsPending = _readStatInt(m, 'pending') ?? 0;
          _statsDateRaw = m['stat_date']?.toString() ?? '';
          _statsLoading = false;
          _statsError = false;
        });
      } else {
        setState(() {
          _statsLoading = false;
          _statsError = true;
        });
      }
    } catch (e, st) {
      debugPrint('fetchHomeCollectionStats: $e\n$st');
      if (!mounted) return;
      setState(() {
        _statsLoading = false;
        _statsError = true;
      });
    }
  }

  void fetchGetDateTime() {
    final sv = Services();
    sv.showLoading = false;
    final params = <String, dynamic>{};
    sv.apiUrl = 'api/getdatetime';
    sv.getData(params, context, null).then((value) {
      if (!mounted) return;
      final sc = value['statusCode'];
      final ok = sc == 200 || sc == '200';
      if (!ok) {
        setState(() => isShowError = true);
        return;
      }
      MapHTTP res;
      try {
        res = MapHTTP.fromJson(value as Map<String, dynamic>);
      } catch (e, st) {
        debugPrint('fetchGetDateTime parse: $e\n$st');
        if (!mounted) return;
        setState(() => isShowError = true);
        return;
      }
      if (res.statusCode == '200') {
        final parsed = _parseServerDateTime(res.body.data);
        if (parsed != null) {
          setState(() {
            isShowError = false;
            _serverClock.value = parsed;
          });
        } else {
          setState(() => isShowError = true);
        }
      }
    }).catchError((onError) {
      if (!mounted) return;
      isShowError = true;
      showDialog(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('ไม่สามารถดึงเวลาจากเซิร์ฟเวอร์'),
          content: Text(onError.toString()),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              child: const Text('OK'),
            ),
          ],
        ),
      );
    });
  }
}
