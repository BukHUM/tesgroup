import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';
import 'package:flutterapp/home/home_drawer_ui.dart';
import 'package:flutterapp/home/home_greeting_row.dart';
import 'package:flutterapp/home/home_menu.dart';
import 'package:flutterapp/home/home_next_action.dart';
import 'package:flutterapp/home/home_next_action_card.dart';
import 'package:flutterapp/home/home_server_clock.dart';
import 'package:flutterapp/home/home_stats_controller.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/offline/offline_legacy_migration.dart';
import 'package:flutterapp/offline/offline_sync_feedback.dart';
import 'package:flutterapp/offline/offline_transaction_outbox_producer.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/services/mobile_master_sync_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/login/maintenance_session_guard.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/widgets/home_executive_overview_panel.dart';
import 'package:flutterapp/widgets/home_factory_ops_stats_panel.dart';
import 'package:flutterapp/widgets/mobile_demo_banner.dart';
import 'package:flutterapp/widgets/mobile_offline_status_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class MyHome extends StatefulWidget {
  final dynamic userinfo;
  const MyHome({super.key, required this.userinfo});

  @override
  State<MyHome> createState() => _MyHomeState();
}

class _MyHomeState extends State<MyHome> with WidgetsBindingObserver {
  static const String _homeHeadline = 'ระบบขนส่งมูลฝอยติดเชื้อ';

  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();
  final HomeServerClock _clock = HomeServerClock();
  bool isNeedCheckIN = false;
  bool _checkInGateClearedLocally = false;
  late Map<String, dynamic> _userinfo;
  bool _profileSynced = false;
  int _homeRefreshToken = 0;
  late final HomeStatsController _stats;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _userinfo = widget.userinfo is Map
        ? Map<String, dynamic>.from(widget.userinfo as Map)
        : <String, dynamic>{};
    _profileSynced = _userinfo['avatar_url']?.toString().trim().isNotEmpty == true;
    isNeedCheckIN = homeNeedsCheckIn(_userinfo);
    _stats = HomeStatsController(userinfo: _userinfo);
    _clock.reset();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        unawaited(_warmUpHomeAfterMount());
      }
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    super.didChangeAppLifecycleState(state);
    if (state == AppLifecycleState.resumed) {
      unawaited(_refreshRemoteConfig());
      unawaited(_recheckGpsAfterResume());
      unawaited(_refreshEmployeeProfile());
    }
  }

  /// Paint home first with login [userinfo], then refresh APIs in background.
  Future<void> _warmUpHomeAfterMount() async {
    await MobileConfigService.instance.loadCached();
    await MobileConfigService.instance.loadPublicCached();
    if (!mounted) return;
    if (MobileAppPolicy.isMaintenanceMode()) {
      await MaintenanceSessionGuard.enforceIfNeeded();
      return;
    }
    _clock.notifier.value = DateTime.now();
    _clock.hasError = false;
    setState(() {});
    _scheduleLocalClockTick();
    _loadStats();

    final gpsFuture = MobileAppPolicy.shouldEnforceGps(_userinfo)
        ? GpsRequirement.ensureEnabled(context, reuseRecentOk: true)
        : Future<void>.value();

    unawaited(
      Future<void>.delayed(const Duration(milliseconds: 150), () async {
        if (!mounted) return;
        await Future.wait<void>([
          MobileConfigService.instance.refreshFromServer(),
          _refreshEmployeeProfileOnOpen(),
          gpsFuture,
          _clock.fetchFromServer(context),
        ]);
        if (mounted) setState(() {});
      }),
    );

    unawaited(
      MobileMasterSyncService.instance.syncFromServerIfStale(context),
    );
    unawaited(_flushOfflineEmergencyDrafts());
  }

  /// สถิติหน้าแรก — ดึงเฉพาะเมื่อบทบาทเปิดการ์ด (widget `collection_stats`)
  void _loadStats({bool forceRefresh = false}) {
    if (!mounted || !MobileAppPolicy.showHomeWidget('collection_stats')) return;
    unawaited(_stats.load(context, forceRefresh: forceRefresh));
  }

  Future<void> _flushOfflineEmergencyDrafts() async {
    if (!MobileAppPolicy.showOfflinePendingQueue()) {
      return;
    }
    await OfflineLegacyMigration.migrateIfNeeded();
    final userinfo = await loginLoadCachedUserinfo();
    if (userinfo != null) {
      await OfflineTransactionOutboxProducer.enqueueReadyDrafts(userinfo);
    }
    final result = await OfflineTransactionOutboxProducer.flushAll();
    if (!mounted) return;
    OfflineSyncFeedback.showSyncSuccessFromResult(context, result);
  }

  /// After fresh login the payload already has profile — defer API round-trip.
  Future<void> _refreshEmployeeProfileOnOpen() async {
    if (_profileSynced) {
      unawaited(_refreshEmployeeProfile());
      return;
    }
    await _refreshEmployeeProfile();
  }

  Future<void> _refreshEmployeeProfile() async {
    await loginRefreshSessionInBackground(context);
    if (!mounted) return;
    final latest = await loginLoadCachedUserinfo();
    if (latest == null || !mounted) return;
    _stats.userinfo = latest;
    setState(() {
      _userinfo = latest;
      _profileSynced = true;
      isNeedCheckIN = resolveCheckInGateFromProfile(
        _checkInGateClearedLocally,
        homeNeedsCheckIn(_userinfo),
      );
      if (!isNeedCheckIN) {
        _checkInGateClearedLocally = false;
      }
    });
  }

  Future<void> _refreshRemoteConfig() async {
    if (!mounted) return;
    await MobileConfigService.instance.refreshFromServer(force: true);
    if (!mounted) return;
    await MaintenanceSessionGuard.enforceIfNeeded();
  }

  Future<void> _recheckGpsAfterResume() async {
    if (!mounted) return;
    if (MobileAppPolicy.shouldEnforceGps(_userinfo)) {
      await GpsRequirement.ensureEnabled(context, reuseRecentOk: true);
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _clock.dispose();
    _stats.dispose();
    super.dispose();
  }

  void _scheduleLocalClockTick() {
    if (!mounted) return;
    _clock.scheduleLocalTick(_scheduleLocalClockTick);
  }

  void _onCheckInResult(bool needCheckIn) {
    if (!mounted) return;
    setState(() {
      isNeedCheckIN = needCheckIn;
      _checkInGateClearedLocally = !needCheckIn;
    });
    // หลังเช็คอินหรือจบวัน — ดึง needs_checkin_gate จากเซิร์ฟเวอร์ให้ตรงสถานะ
    unawaited(_refreshEmployeeProfileAfterCheckIn());
  }

  Future<void> _refreshEmployeeProfileAfterCheckIn() async {
    // _refreshEmployeeProfile already calls loginRefreshSessionInBackground
    await _refreshEmployeeProfile();
  }

  HomeMenuActions get _menuActions => HomeMenuActions(
        userinfo: _userinfo,
        isNeedCheckIN: isNeedCheckIN,
        onCheckInResult: _onCheckInResult,
        // กลับมาหน้าแรก — สถานะงานอาจเปลี่ยน (เช่น ออกเดินทาง/ปิดงาน)
        onReturn: () => _loadStats(forceRefresh: true),
      );

  Widget _buildNextActionCard() {
    final cardEnabled = MobileAppPolicy.showHomeWidget('collection_stats');
    final kind = resolveHomeNextAction(
      needsCheckIn: isNeedCheckIN,
      menus: HomeNextActionMenus(
        checkIn: MobileAppPolicy.isMenuEnabled('checkin_prepare'),
        collection: MobileAppPolicy.isMenuEnabled('collection'),
        transferHaul: MobileAppPolicy.isMenuEnabled('transfer_haul'),
        endOfDay: MobileAppPolicy.isMenuEnabled('end_of_day'),
      ),
      stats: cardEnabled ? _stats.stats : null,
    );
    // การ์ดสแกนเข้างานแสดงเสมอ (แทนแถบเตือนเดิม) — การ์ดอื่นคุมด้วย widget collection_stats
    if (kind != HomeNextActionKind.checkIn && !cardEnabled) {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: HomeNextActionCard(
        kind: kind,
        stats: _stats.stats,
        loading: _stats.loading,
        error: _stats.error,
        actions: _menuActions,
        onRetry: () => _loadStats(forceRefresh: true),
        blockTodayWhenBacklog: MobileConfigService
            .instance.config.flags.blockTodayWhenBacklogPending,
      ),
    );
  }

  /// ตัวเลขบนปุ่มเมนู — มาจากสถิติชุดเดียวกับการ์ด (ไม่เรียก API เพิ่ม)
  Map<String, HomeMenuBadge> _menuBadges() {
    final s = _stats.stats;
    if (s == null) return const {};
    final pendingEquipment = s.endDayPendingEquipment ?? 0;
    return {
      if (s.pendingBacklog > 0)
        'collection': HomeMenuBadge('ค้าง ${s.pendingBacklog}', danger: true)
      else if (s.inProgress + s.remaining > 0)
        'collection': HomeMenuBadge('เหลือ ${s.inProgress + s.remaining}'),
      if (s.activeShipment != null)
        'transfer_haul': const HomeMenuBadge('1 เที่ยว'),
      if (pendingEquipment > 0)
        'end_of_day': HomeMenuBadge('คืน $pendingEquipment ชิ้น', danger: true),
    };
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      key: _scaffoldKey,
      backgroundColor: AppTheme.gray50,
      endDrawer: buildHomeEndDrawer(
        context: context,
        userinfo: _userinfo,
      ),
      body: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TesHomeTopStrip(
              compact: true,
              headline: _homeHeadline,
              subtitle: kHomeDrawerSubtitle,
              leading: homeAppIcon(size: 36),
              trailing: IconButton(
                icon: const Icon(Icons.menu_rounded),
                tooltip: 'เมนู',
                color: AppTheme.primary700,
                onPressed: () => _scaffoldKey.currentState?.openEndDrawer(),
              ),
            ),
            const HomeBrandStripe(height: 3),
            const MobileDemoBanner(),
            const MobileOfflineStatusBanner(),
            Expanded(
              child: RefreshIndicator(
                color: AppTheme.primary600,
                onRefresh: () async {
                  ProgressDialog.dismissAll();
                  await MobileConfigService.instance.refreshFromServer(force: true);
                  await _refreshEmployeeProfile();
                  await _clock.fetchFromServer(context);
                  if (mounted) {
                    setState(() => _homeRefreshToken++);
                    _loadStats(forceRefresh: true);
                  }
                },
                child: CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    SliverToBoxAdapter(
                      child: ListenableBuilder(
                        listenable: MobileConfigService.instance,
                        builder: (context, _) {
                          final cfg = MobileConfigService.instance.config;
                          if (MobileDemoBanner.shouldShowForConfig(cfg) &&
                              MobileDemoBanner.labelForConfig(cfg)
                                  .trim()
                                  .isNotEmpty) {
                            return const SizedBox.shrink();
                          }
                          return const SizedBox(
                            height: AppTheme.screenPaddingV,
                          );
                        },
                      ),
                    ),
                    SliverToBoxAdapter(
                      child: ListenableBuilder(
                        listenable: MobileConfigService.instance,
                        builder: (context, _) => HomeGreetingRow(
                          userinfo: _userinfo,
                          clock: _clock,
                          showProfile: MobileAppPolicy.showHomeEmployeeProfile(),
                          showClock: MobileAppPolicy.showHomeWidget('server_clock'),
                        ),
                      ),
                    ),
                    SliverToBoxAdapter(
                      child: ListenableBuilder(
                        listenable: Listenable.merge([
                          MobileConfigService.instance,
                          _stats,
                        ]),
                        builder: (context, _) => _buildNextActionCard(),
                      ),
                    ),
                    ListenableBuilder(
                      listenable: MobileConfigService.instance,
                      builder: (context, _) {
                        if (!MobileAppPolicy.showHomeWidget('factory_ops_stats')) {
                          return const SliverToBoxAdapter(child: SizedBox.shrink());
                        }
                        return SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 12),
                            child: HomeFactoryOpsStatsPanel(
                              userinfo: _userinfo,
                              refreshToken: _homeRefreshToken,
                            ),
                          ),
                        );
                      },
                    ),
                    ListenableBuilder(
                      listenable: MobileConfigService.instance,
                      builder: (context, _) {
                        if (!MobileAppPolicy.showHomeWidget('executive_overview')) {
                          return const SliverToBoxAdapter(child: SizedBox.shrink());
                        }
                        return SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 12),
                            child: HomeExecutiveOverviewPanel(
                              refreshToken: _homeRefreshToken,
                            ),
                          ),
                        );
                      },
                    ),
                    SliverToBoxAdapter(
                      child: ListenableBuilder(
                        listenable: Listenable.merge([
                          MobileConfigService.instance,
                          _stats,
                        ]),
                        builder: (context, _) {
                          if (!MobileAppPolicy.showHomeWidget('menu_tiles')) {
                            return const SizedBox.shrink();
                          }
                          return Padding(
                            padding: const EdgeInsets.only(top: 16, bottom: 16),
                            child: HomeMainMenuColumn(
                              actions: _menuActions,
                              badges: _menuBadges(),
                            ),
                          );
                        },
                      ),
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
}
