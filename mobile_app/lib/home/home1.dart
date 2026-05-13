import 'dart:async';
import 'dart:math' show min;

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.page.dart';
import 'package:flutterapp/factory/factory.page.dart';
import 'package:flutterapp/firstweight/firstweight.page.dart';
import 'package:flutterapp/home/testshare.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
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

class _MyHomeState extends State<MyHome> {
  late DateTime _dateTimeServer;
  bool isShowError = true;
  bool isNeedCheckIN = false;

  int _statsTotal = 0;
  int _statsCompleted = 0;
  int _statsPending = 0;
  String _statsDateRaw = '';
  bool _statsLoading = true;
  bool _statsError = false;

  static const double _maxBtnWidth = 350;

  /// Opens the home drawer (hamburger).
  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();

  /// Local UI clock (1s tick). Cancelled in [dispose] so widget tests do not leak timers.
  Timer? _localClockTimer;

  @override
  void initState() {
    super.initState();
    checkTimeDIFF();
    fetchGetDateTime();
    fetchHomeCollectionStats();
    _dateTimeServer = DateTime(1900, 01, 01);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      _scheduleLocalClockTick();
    });
  }

  @override
  void dispose() {
    _localClockTimer?.cancel();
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

  double _buttonWidth(BuildContext context) {
    return min(_maxBtnWidth, MediaQuery.sizeOf(context).width - 32);
  }

  /// Full-width menu tile: same order & labels as legacy; visuals aligned with CMS (rounded, shadow, Prompt).
  Widget _menuButton({
    required BuildContext context,
    required VoidCallback onPressed,
    required String label,
    required List<Color> gradientColors,
    IconData? icon,
    double fontSize = 16,
  }) {
    final w = _buttonWidth(context);
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 5),
      child: Material(
        elevation: 2,
        shadowColor: Colors.black.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(12),
          child: Ink(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(12),
              gradient: LinearGradient(
                begin: Alignment.centerLeft,
                end: Alignment.centerRight,
                colors: gradientColors,
              ),
            ),
            child: SizedBox(
              width: w,
              child: Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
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
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Column(
                    children: <Widget>[
                      const SizedBox(height: 12),
                      _homeCurrentTimeCard(),
                      const SizedBox(height: 12),
                      _statsSection(),
                      const SizedBox(height: 16),
                      sizeBox(0),
                      btnHospitalTransection(),
                      sizeBox(5),
                      btnFactoryTransection(),
                      sizeBox(25),
                      btnScanQrCheckIN(),
                      const SizedBox(height: 6),
                      btnRequestChangePosition(),
                      const SizedBox(height: 6),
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

  Widget _homeAppIcon() {
    return ClipRRect(
      borderRadius: BorderRadius.circular(12),
      child: Image.asset(
        'images/app_icon_wtms.png',
        width: 48,
        height: 48,
        fit: BoxFit.cover,
        errorBuilder: (_, __, ___) => FaIcon(
          FontAwesomeIcons.recycle,
          size: 40,
          color: AppTheme.primary600,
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
      child: SafeArea(
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            DrawerHeader(
              margin: EdgeInsets.zero,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    AppTheme.primary600,
                    AppTheme.primary700,
                  ],
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: Image.asset(
                      'images/app_icon_wtms.png',
                      width: 48,
                      height: 48,
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) => const FaIcon(
                        FontAwesomeIcons.recycle,
                        size: 40,
                        color: Colors.white,
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    'TES Group',
                    style: GoogleFonts.prompt(
                      fontSize: 20,
                      fontWeight: FontWeight.w800,
                      color: Colors.white,
                    ),
                  ),
                  if (displayName.isNotEmpty)
                    Text(
                      displayName,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.prompt(
                        fontSize: 14,
                        fontWeight: FontWeight.w500,
                        color: Colors.white.withValues(alpha: 0.9),
                      ),
                    ),
                ],
              ),
            ),
            ListTile(
              leading: const FaIcon(
                FontAwesomeIcons.user,
                color: AppTheme.primary600,
              ),
              title: Text(
                'โปรไฟล์',
                style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
              ),
              onTap: () {
                Navigator.of(context).pop();
                _showProfileBottomSheet();
              },
            ),
            const Divider(height: 1),
            ListTile(
              leading: FaIcon(
                FontAwesomeIcons.rightFromBracket,
                color: AppTheme.error,
              ),
              title: Text(
                'ออกจากระบบ',
                style: GoogleFonts.prompt(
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
    await Services().setGlobalVariable(Services().keyUserProfile, '');
    await Services().setGlobalVariable(Services().keyToken, '');
    await Services().setGlobalVariable(Services().keyLogIdentity, '');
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
      leading: _homeAppIcon(),
      trailing: IconButton(
        icon: const Icon(Icons.menu_rounded),
        tooltip: 'เมนู',
        color: AppTheme.primary700,
        onPressed: () => _scaffoldKey.currentState?.openEndDrawer(),
      ),
      meta: const SizedBox.shrink(),
    );
  }

  /// เวลาที่ sync จากเซิร์ฟเวอร์ + tick ทุกวินาที — แสดงใน main content ก่อนการ์ดสถิติ
  Widget _homeCurrentTimeCard() {
    final timeStr =
        DateFormat('dd/MM/yyyy HH:mm:ss').format(_dateTimeServer);
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Material(
        color: Colors.white,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          side: const BorderSide(color: AppTheme.gray200),
        ),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.schedule_rounded, size: 22, color: AppTheme.primary600),
              const SizedBox(width: AppTheme.gapMd),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'เวลาปัจจุบัน',
                      style: GoogleFonts.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray600,
                        letterSpacing: 0.2,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      timeStr,
                      style: GoogleFonts.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.gray800,
                      ),
                    ),
                    if (isShowError) ...[
                      const SizedBox(height: 6),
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
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            _statsCaption(),
            style: GoogleFonts.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: AppTheme.gray600,
            ),
          ),
          const SizedBox(height: 10),
          _statCard(
            label: 'รายการเก็บขนทั้งหมด',
            value: _statsLoading ? null : _statsTotal,
            accent: AppTheme.primary600,
            icon: FontAwesomeIcons.clipboardList,
          ),
          const SizedBox(height: 8),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: _statCard(
                  label: 'รายการสำเร็จ',
                  value: _statsLoading ? null : _statsCompleted,
                  accent: AppTheme.success,
                  icon: FontAwesomeIcons.circleCheck,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _statCard(
                  label: 'รายการที่กำลังดำเนินการ',
                  value: _statsLoading ? null : _statsPending,
                  accent: const Color(0xFFF59E0B),
                  icon: FontAwesomeIcons.clock,
                ),
              ),
            ],
          ),
          if (_statsError && !_statsLoading) ...[
            const SizedBox(height: 8),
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
  }) {
    return Material(
      color: Colors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: const BorderSide(color: AppTheme.gray200),
      ),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(8, 10, 8, 10),
        child: Column(
          children: [
            Icon(icon, size: 20, color: accent),
            const SizedBox(height: 6),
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
            const SizedBox(height: 6),
            Text(
              label,
              textAlign: TextAlign.center,
              maxLines: 3,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.prompt(
                fontSize: 10,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray600,
                height: 1.2,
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
          Navigator.of(context).push(materialPageRoute).then((res) {});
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
          Navigator.of(context).push(materialPageRoute).then((res) {});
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
          Navigator.of(context).push(materialPageRoute).then((res) {});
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
          fetchHomeCollectionStats();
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
          fetchHomeCollectionStats();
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
          fetchHomeCollectionStats();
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
    setState(() {
      _dateTimeServer = _dateTimeServer.add(const Duration(seconds: 1));
    });
    _localClockTimer = Timer(const Duration(seconds: 1), _scheduleLocalClockTick);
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
            _dateTimeServer = parsed;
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
