import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';
import 'package:flutterapp/home/home_drawer_ui.dart';
import 'package:flutterapp/home/home_checkin_gate_banner.dart';
import 'package:flutterapp/home/home_menu.dart';
import 'package:flutterapp/home/home_server_clock.dart';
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
import 'package:flutterapp/widgets/employee_profile_card.dart';
import 'package:flutterapp/widgets/home_collection_stats_panel.dart';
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

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _userinfo = widget.userinfo is Map
        ? Map<String, dynamic>.from(widget.userinfo as Map)
        : <String, dynamic>{};
    _profileSynced = _userinfo['avatar_url']?.toString().trim().isNotEmpty == true;
    isNeedCheckIN = homeNeedsCheckIn(_userinfo);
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
    await loginRefreshSessionInBackground(context);
    if (!mounted) return;
    await _refreshEmployeeProfile();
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
                        builder: (context, _) {
                          if (!MobileAppPolicy.showHomeWidget('server_clock')) {
                            return const SizedBox.shrink();
                          }
                          return HomeCurrentTimeCard(clock: _clock);
                        },
                      ),
                    ),
                    ListenableBuilder(
                      listenable: MobileConfigService.instance,
                      builder: (context, _) {
                        if (!MobileAppPolicy.showHomeWidget('collection_stats')) {
                          return const SliverToBoxAdapter(child: SizedBox.shrink());
                        }
                        return SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 8),
                            child: HomeCollectionStatsPanel(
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
                        if (!MobileAppPolicy.showHomeWidget('factory_ops_stats')) {
                          return const SliverToBoxAdapter(child: SizedBox.shrink());
                        }
                        return SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 8),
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
                            padding: const EdgeInsets.only(top: 8),
                            child: HomeExecutiveOverviewPanel(
                              refreshToken: _homeRefreshToken,
                            ),
                          ),
                        );
                      },
                    ),
                    ListenableBuilder(
                      listenable: MobileConfigService.instance,
                      builder: (context, _) {
                        if (!MobileAppPolicy.showHomeEmployeeProfile()) {
                          return const SliverToBoxAdapter(child: SizedBox.shrink());
                        }
                        return SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 8),
                            child: EmployeeProfileCard(
                              userinfo: _userinfo,
                              avatarSyncPending: !_profileSynced,
                            ),
                          ),
                        );
                      },
                    ),
                    if (isNeedCheckIN)
                      SliverToBoxAdapter(
                        child: ListenableBuilder(
                          listenable: MobileConfigService.instance,
                          builder: (context, _) => HomeCheckinGateBanner(
                            userinfo: _userinfo,
                          ),
                        ),
                      ),
                    ListenableBuilder(
                      listenable: MobileConfigService.instance,
                      builder: (context, _) {
                        if (!MobileAppPolicy.showHomeWidget('menu_tiles')) {
                          return const SliverToBoxAdapter(child: SizedBox.shrink());
                        }
                        return SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 8, bottom: 12),
                            child: HomeMainMenuColumn(
                              userinfo: _userinfo,
                              isNeedCheckIN: isNeedCheckIN,
                              onCheckInResult: _onCheckInResult,
                            ),
                          ),
                        );
                      },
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
