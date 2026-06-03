import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.page.dart';
import 'package:flutterapp/factory/factory.page.dart';
import 'package:flutterapp/firstweight/firstweight.page.dart';
import 'package:flutterapp/home/testshare.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.page.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/services/mobile_master_sync_service.dart';
import 'package:flutterapp/services/mobile_outbox_sync_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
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
  static const String _homeHeadline = 'ระบบขนส่งมูลฝอยติดเชื้อ';
  static const String _homeSubtitle = 'WTMS';

  static const List<String> _thaiMonthsShort = [
    'ม.ค.',
    'ก.พ.',
    'มี.ค.',
    'เม.ย.',
    'พ.ค.',
    'มิ.ย.',
    'ก.ค.',
    'ส.ค.',
    'ก.ย.',
    'ต.ค.',
    'พ.ย.',
    'ธ.ค.',
  ];

  final ValueNotifier<DateTime> _serverClock =
      ValueNotifier<DateTime>(DateTime(1900, 1, 1));
  bool isShowError = true;
  bool isNeedCheckIN = false;

  int _statsTotal = 0;
  int _statsCompleted = 0;
  int _statsInProgress = 0;
  int _statsRemaining = 0;
  int _statsOverdue = 0;
  int _statsHospitalsDue = 0;
  bool _statsLoading = true;
  bool _statsError = false;
  bool _statsRefreshing = false;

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
      if (!MobileSuperUser.isActive(widget.userinfo)) {
        await GpsRequirement.ensureEnabled(context);
      }
      if (!mounted) return;
      fetchGetDateTime();
      unawaited(_loadHomeStatsFromCache());
      fetchHomeCollectionStats();
      unawaited(MobileMasterSyncService.instance.syncFromServerIfStale(context));
      unawaited(MobileOutboxSyncService.instance.flushPending());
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
    if (!MobileSuperUser.isActive(widget.userinfo)) {
      await GpsRequirement.ensureEnabled(context);
    }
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
    if (MobileSuperUser.isActive(widget.userinfo)) {
      isNeedCheckIN = false;
      return;
    }
    try {
      final raw = widget.userinfo['checkin_diff_hh'];
      if (raw == null) return;
      final diff = int.parse(raw.toString().replaceAll('null', '999'));
      if (diff > 15) {
        isNeedCheckIN = true;
      }
    } catch (_) {}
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
                  ProgressDialog.dismissAll();
                  fetchGetDateTime();
                  await fetchHomeCollectionStats();
                },
                child: CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    const SliverToBoxAdapter(child: SizedBox(height: 6)),
                    SliverToBoxAdapter(child: _homeCurrentTimeCard()),
                    const SliverToBoxAdapter(child: SizedBox(height: 8)),
                    SliverToBoxAdapter(child: _statsSection()),
                    SliverToBoxAdapter(
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(
                          AppTheme.screenPaddingH,
                          6,
                          AppTheme.screenPaddingH,
                          4,
                        ),
                        child: Text(
                          'เมนูหลัก',
                          style: AppTheme.prompt(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.gray600,
                          ),
                        ),
                      ),
                    ),
                    SliverFillRemaining(
                      hasScrollBody: false,
                      child: _mainMenuColumn(),
                    ),
                  ],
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
    final logoH = size;
    final logoW = size * 2.6;
    return Image.asset(
      'images/logo-removebg-preview.png',
      width: logoW,
      height: logoH,
      fit: BoxFit.contain,
      errorBuilder: (_, __, ___) => FaIcon(
        FontAwesomeIcons.recycle,
        size: errIconSize,
        color: AppTheme.primary600,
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
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (displayName.isNotEmpty)
              Text(
                displayName,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.prompt(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.gray800,
                  height: 1.25,
                ),
              ),
            if (displayName.isNotEmpty) const SizedBox(height: 4),
            Text(
              _homeSubtitle,
              style: GoogleFonts.prompt(
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: AppTheme.gray600,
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
    DriverLocationTrackService.instance.stop();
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

  Widget _mainMenuColumn() {
    if (isNeedCheckIN) {
      return Column(
        children: [
          Expanded(child: btnScanQrCheckIN()),
        ],
      );
    }
    final items = <Widget>[
      btnHospitalTransection(),
      btnFactoryTransection(),
      btnScanQrCheckIN(),
      btnRequestChangePosition(),
      btnScanQrSaveFirstWeight(),
    ];
    return Column(
      children: [
        for (final item in items) Expanded(child: item),
      ],
    );
  }

  Widget _topHomeBar() {
    return TesHomeTopStrip(
      compact: true,
      headline: _homeHeadline,
      subtitle: _homeSubtitle,
      leading: _homeAppIcon(size: 36),
      trailing: IconButton(
        icon: const Icon(Icons.menu_rounded),
        tooltip: 'เมนู',
        color: AppTheme.primary700,
        onPressed: () => _scaffoldKey.currentState?.openEndDrawer(),
      ),
    );
  }

  static String _formatThaiDate(DateTime d) {
    final m = d.month;
    final month =
        (m >= 1 && m <= 12) ? _thaiMonthsShort[m - 1] : '$m';
    return '${d.day} $month ${d.year + 543}';
  }

  /// Compact clock + date (Thai BE) for one-screen home.
  Widget _homeCurrentTimeCard() {
    return ValueListenableBuilder<DateTime>(
      valueListenable: _serverClock,
      builder: (context, value, __) {
        final timeStr = DateFormat('HH:mm:ss').format(value);
        final dateStr = _formatThaiDate(value);
        final waiting = isShowError;
        return Padding(
          padding:
              const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
          child: Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(color: AppTheme.gray200),
              boxShadow: AppTheme.cardShadow,
            ),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            child: Row(
              children: [
                Icon(
                  Icons.schedule_rounded,
                  size: 20,
                  color: AppTheme.primary600,
                ),
                const SizedBox(width: 8),
                Text(
                  waiting ? '--:--:--' : timeStr,
                  style: AppTheme.prompt(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.gray800,
                  ),
                ),
                const Spacer(),
                Text(
                  waiting ? 'รอเวลาเซิร์ฟเวอร์…' : dateStr,
                  style: AppTheme.prompt(
                    fontSize: 13,
                    color: waiting ? AppTheme.error : AppTheme.gray600,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _statMiniTile({
    required String label,
    required int? value,
    required Color accent,
    required IconData icon,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.gray200),
        boxShadow: AppTheme.cardShadow,
      ),
      child: Row(
        children: [
          Icon(icon, size: 18, color: accent),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.prompt(
                    fontSize: 11,
                    color: AppTheme.gray600,
                    height: 1.2,
                  ),
                ),
                const SizedBox(height: 2),
                _statsLoading
                    ? SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: accent,
                        ),
                      )
                    : Text(
                        '${value ?? 0}',
                        style: AppTheme.prompt(
                          fontSize: 20,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.gray800,
                        ),
                      ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _todayBreakdownChip(String label, int value, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: color.withValues(alpha: 0.25)),
        ),
        child: Column(
          children: [
            Text(
              '$value',
              style: AppTheme.prompt(
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: AppTheme.gray800,
              ),
            ),
            Text(
              label,
              textAlign: TextAlign.center,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray600),
            ),
          ],
        ),
      ),
    );
  }

  Widget _statsSection() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(
            padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(color: AppTheme.gray200),
              boxShadow: AppTheme.cardShadow,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    const FaIcon(
                      FontAwesomeIcons.clipboardList,
                      size: 18,
                      color: AppTheme.primary600,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      'รายการวันนี้',
                      style: AppTheme.prompt(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                    const Spacer(),
                    _statsLoading && _statsTotal == 0
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Text(
                            '$_statsTotal',
                            style: AppTheme.prompt(
                              fontSize: 24,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.gray800,
                            ),
                          ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    _todayBreakdownChip(
                      'เสร็จสิ้น',
                      _statsCompleted,
                      AppTheme.success,
                    ),
                    const SizedBox(width: 6),
                    _todayBreakdownChip(
                      'กำลังดำเนินการ',
                      _statsInProgress,
                      AppTheme.warning,
                    ),
                    const SizedBox(width: 6),
                    _todayBreakdownChip(
                      'คงเหลือ',
                      _statsRemaining,
                      AppTheme.primary600,
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: _statMiniTile(
                  label: 'รายการเก็บขนเกินกำหนด',
                  value: _statsOverdue,
                  accent: AppTheme.error,
                  icon: FontAwesomeIcons.triangleExclamation,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _statMiniTile(
                  label: 'ร.พ. ที่ต้องเข้าตามกำหนด',
                  value: _statsHospitalsDue,
                  accent: AppTheme.primary700,
                  icon: FontAwesomeIcons.hospital,
                ),
              ),
            ],
          ),
          if (_statsRefreshing) ...[
            const SizedBox(height: 4),
            Text(
              'กำลังอัปเดตสถิติ…',
              style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
            ),
          ],
          if (_statsError && !_statsLoading && _statsTotal == 0) ...[
            const SizedBox(height: 6),
            Text(
              'ไม่สามารถโหลดสถิติได้ — ดึงลงเพื่อลองใหม่',
              style: AppTheme.prompt(fontSize: 11, color: AppTheme.error),
            ),
          ],
        ],
      ),
    );
  }

  Widget btnScanQrCheckIN() {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuCheckIn,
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
      icon: FontAwesomeIcons.idCard,
    );
  }

  Widget btnScanQrSaveFirstWeight() {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuFirstWeight,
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
      icon: FontAwesomeIcons.weightScale,
    );
  }

  Widget btnScanQrSavePositionToHosFac() {
    return TesHomeMenuTile(
      gradientColors: AppGradients.position,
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
      icon: FontAwesomeIcons.locationDot,
    );
  }

  Widget btnScanQrSendDamagedBin() {
    return TesHomeMenuTile(
      gradientColors: AppGradients.damage,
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
      label: 'แจ้งถังชำรุดเสียหาย / จำหน่ายถัง',
      icon: FontAwesomeIcons.triangleExclamation,
    );
  }

  Widget btnHospitalTransection() {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuHospital,
      onPressed: () {
        final materialPageRoute =
            MaterialPageRoute(
              builder: (BuildContext context) =>
                  Hospitals(userinfo: widget.userinfo),
            );
        Navigator.of(context).push(materialPageRoute).then((value) {
          _scheduleHomeStatsRefresh();
        });
      },
      label: 'รายการเก็บขนมูลฝอยโรงพยาบาล',
      icon: FontAwesomeIcons.hospital,
    );
  }

  Widget btnFactoryTransection() {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuFactory,
      onPressed: () {
        final materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => FactoryPage());
        Navigator.of(context).push(materialPageRoute).then((value) {
          _scheduleHomeStatsRefresh();
        });
      },
      label: 'รายการส่งมูลฝอยโรงงานเผา',
      icon: FontAwesomeIcons.industry,
    );
  }

  Widget btnRequestChangePosition() {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuChangeRequest,
      onPressed: () {
        final materialPageRoute = MaterialPageRoute(
          builder: (BuildContext context) => ReqChangePosPage(),
        );
        Navigator.of(context).push(materialPageRoute).then((value) {
          _scheduleHomeStatsRefresh();
        });
      },
      label: 'ร้องขอเปลี่ยนข้อมูลถัง',
      icon: FontAwesomeIcons.penToSquare,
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

  void _applyStatsSnapshot(HomeCollectionStatsSnapshot snap) {
    _statsTotal = snap.total;
    _statsCompleted = snap.completed;
    _statsInProgress = snap.inProgress;
    _statsRemaining = snap.remaining;
    _statsOverdue = snap.overdue;
    _statsHospitalsDue = snap.hospitalsDue;
  }

  String get _statsCacheUserKey {
    final u = widget.userinfo;
    if (u is Map) {
      final uname = u['uname']?.toString().trim() ?? '';
      if (uname.isNotEmpty) {
        return uname;
      }
    }
    return '';
  }

  int get _loggedInUserId {
    final u = widget.userinfo;
    if (u is! Map) return 0;
    for (final key in ['id', 'user_id', 'uid']) {
      final id = int.tryParse(u[key]?.toString() ?? '');
      if (id != null && id > 0) {
        return id;
      }
    }
    return 0;
  }

  void _resetStatsToZero() {
    _statsTotal = 0;
    _statsCompleted = 0;
    _statsInProgress = 0;
    _statsRemaining = 0;
    _statsOverdue = 0;
    _statsHospitalsDue = 0;
  }

  Future<void> _loadHomeStatsFromCache() async {
    try {
      final cached = await HomeStatsCache.instance.load(
        userKey: _statsCacheUserKey,
        expectedUserId: _loggedInUserId,
      );
      if (cached == null || !mounted) return;
      setState(() {
        _applyStatsSnapshot(cached);
        _statsLoading = false;
        _statsError = false;
        _statsRefreshing = cached.isStale;
      });
    } catch (e) {
      debugPrint('_loadHomeStatsFromCache: $e');
    }
  }

  Future<void> fetchHomeCollectionStats({bool force = false}) async {
    final cached = await HomeStatsCache.instance.load(
      userKey: _statsCacheUserKey,
      expectedUserId: _loggedInUserId,
    );
    if (cached != null && mounted) {
      setState(() {
        _applyStatsSnapshot(cached);
        _statsLoading = false;
        _statsError = false;
        _statsRefreshing = true;
      });
    } else if (mounted) {
      setState(() {
        _statsLoading = true;
        _statsError = false;
        _statsRefreshing = true;
      });
    }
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
          _statsLoading = cached == null;
          _statsError = cached == null;
          _statsRefreshing = false;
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
          _statsLoading = cached == null;
          _statsError = cached == null;
          _statsRefreshing = false;
        });
        return;
      }
      if (res.statusCode != '200' || res.body.fnsuccess != 'true') {
        setState(() {
          _statsLoading = cached == null;
          _statsError = cached == null;
          _statsRefreshing = false;
        });
        return;
      }
      final data = res.body.data;
      if (data is List &&
          data.isNotEmpty &&
          data.first is Map<dynamic, dynamic>) {
        final m = Map<dynamic, dynamic>.from(data.first as Map);
        final pending = _readStatInt(m, 'pending') ?? 0;
        final inProg = _readStatInt(m, 'in_progress') ?? 0;
        final remain = _readStatInt(m, 'remaining') ??
            (pending - inProg).clamp(0, pending);
        final apiUserId = _readStatInt(m, 'user_id') ?? 0;
        final scoped = m['scoped'] == true || m['scoped']?.toString() == 'true';
        final profileSuper = MobileSuperUser.isActive(widget.userinfo);
        final superStats = profileSuper ||
            m['mobile_super_user'] == true ||
            m['mobile_super_user']?.toString() == '1';
        final loginId = _loggedInUserId;
        final userMismatch =
            loginId > 0 && apiUserId > 0 && apiUserId != loginId;
        final statsOk = superStats
            ? !userMismatch
            : (apiUserId > 0 && scoped && !userMismatch);
        if (!statsOk) {
          debugPrint(
            'fetchHomeCollectionStats: ปฏิเสธ payload '
            '(scoped=$scoped super=$superStats profileSuper=$profileSuper '
            'apiUserId=$apiUserId loginId=$loginId)',
          );
          await HomeStatsCache.instance.clear(userKey: _statsCacheUserKey);
          if (!mounted) return;
          setState(() {
            _resetStatsToZero();
            _statsLoading = false;
            _statsError = true;
            _statsRefreshing = false;
          });
          return;
        }
        final snapUserId = apiUserId > 0 ? apiUserId : loginId;
        final snap = HomeCollectionStatsSnapshot(
          statDate: m['stat_date']?.toString() ?? '',
          userId: snapUserId,
          isMobileSuperUser: superStats,
          isEmployeeScoped: !superStats && scoped,
          total: _readStatInt(m, 'total') ?? 0,
          completed: _readStatInt(m, 'completed') ?? 0,
          inProgress: inProg,
          remaining: remain,
          overdue: _readStatInt(m, 'overdue') ?? 0,
          hospitalsDue: _readStatInt(m, 'hospitals_due') ?? 0,
          updatedAt: DateTime.now(),
        );
        await HomeStatsCache.instance.save(
          snap,
          userKey: _statsCacheUserKey,
        );
        setState(() {
          _applyStatsSnapshot(snap);
          _statsLoading = false;
          _statsError = false;
          _statsRefreshing = false;
        });
      } else {
        setState(() {
          _statsLoading = cached == null;
          _statsError = cached == null;
          _statsRefreshing = false;
        });
      }
    } catch (e, st) {
      debugPrint('fetchHomeCollectionStats: $e\n$st');
      if (!mounted) return;
      setState(() {
        _statsLoading = cached == null;
        _statsError = cached == null;
        _statsRefreshing = false;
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
