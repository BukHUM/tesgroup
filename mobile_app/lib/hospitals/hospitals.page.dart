import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_collection_actions.dart';
import 'package:flutterapp/hospitals/hospitals_list_loader.dart';
import 'package:flutterapp/hospitals/hospitals_qr_scan.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/widgets/home_collection_stats_panel.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';
import 'hospital_collection_detail_actions.dart';
import 'hospitals_hub_list_ui.dart';
import 'hub_today_stats.dart';
import 'hospital_stats_filter.dart';
import 'hospitals.controller.dart';

class Hospitals extends StatefulWidget {
  const Hospitals({
    super.key,
    this.userinfo,
    this.statsFilter,
    this.homeScheduledDueCount,
    this.homePendingBacklogCount,
  });

  final dynamic userinfo;
  final HospitalStatsFilter? statsFilter;
  /// ตัวเลขจาก stats — ใช้แสดง gate ก่อนโหลดรายการครบ
  final int? homeScheduledDueCount;
  final int? homePendingBacklogCount;

  @override
  State<Hospitals> createState() => _HospitalsState();
}

class _HospitalsState extends State<Hospitals> {
  List<HospitalsModel> data = <HospitalsModel>[];
  dynamic hosCode = [];
  bool _isRefreshing = true;
  DateTime? _listUpdatedAt;
  bool _networkFailed = false;
  bool _hasMore = false;
  bool _loadingMore = false;
  String _serverToday = '';
  HubTodayStats? _hubTodayStats;
  HospitalStatsFilter _hubListFilter = HospitalStatsFilter.allToday;
  final ScrollController _scrollController = ScrollController();
  final GlobalKey<HomeCollectionStatsPanelState> _statsPanelKey =
      GlobalKey<HomeCollectionStatsPanelState>();
  final HospitalService _hosServ = HospitalService();

  bool get _isCollectionHub => widget.statsFilter == null;

  HospitalsListLoader get _listLoader => HospitalsListLoader(
        service: _hosServ,
        cacheUserKey: _cacheUserKey,
        expectedUserId: _loggedInUserId,
        userinfo: widget.userinfo,
        isCollectionHub: _isCollectionHub,
        onSnapshot: _onListSnapshot,
        onRequestFallbackStats: _isCollectionHub
            ? () => unawaited(_statsPanelKey.currentState?.refreshStats())
            : null,
      );

  HospitalsCollectionActions get _actions => HospitalsCollectionActions(
        context: context,
        userinfo: widget.userinfo,
        refreshList: getData,
        onStatusChanged: _refreshItemStatus,
        onSumWgChanged: (id, sumWg) {
          setState(() {
            for (var i = 0; i < data.length; i++) {
              if (data[i].id == id) {
                data[i].sumwg = sumWg;
                break;
              }
            }
          });
        },
      );

  void _onListSnapshot(HospitalListSnapshot snap) {
    if (!mounted) return;
    setState(() {
      data = snap.items;
      hosCode = snap.hosCode;
      if (snap.serverToday.isNotEmpty) {
        _serverToday = snap.serverToday;
      }
      if (snap.todayStats != null) {
        _hubTodayStats = snap.todayStats;
      } else if (!snap.isRefreshing && !snap.fromCache) {
        _hubTodayStats = null;
      }
      _isRefreshing = snap.isRefreshing;
      _listUpdatedAt = snap.updatedAt;
      _networkFailed = snap.networkFailed;
      _hasMore = snap.hasMore;
      _loadingMore = snap.isLoadingMore;
    });
  }

  int get _scheduledDueOpenCount => data
      .where(
        (e) => matchesHospitalStatsFilter(
          e,
          _serverToday,
          HospitalStatsFilter.scheduledDue,
        ),
      )
      .length;

  int get _pendingBacklogOpenCount => data
      .where(
        (e) => matchesHospitalStatsFilter(
          e,
          _serverToday,
          HospitalStatsFilter.pendingBacklog,
        ),
      )
      .length;

  int get _gateScheduledDueCount =>
      widget.homeScheduledDueCount ?? _scheduledDueOpenCount;

  int get _gatePendingBacklogCount =>
      widget.homePendingBacklogCount ?? _pendingBacklogOpenCount;

  bool get _isPendingBacklogScreen =>
      widget.statsFilter == HospitalStatsFilter.pendingBacklog;

  bool get _isScheduledDueScreen =>
      widget.statsFilter == HospitalStatsFilter.scheduledDue;

  bool get _todayListBlocked =>
      isTodayStatsFilter(_activeStatsFilter) && _gateScheduledDueCount > 0;

  bool get _hubShowsBacklogGateHint =>
      _isCollectionHub &&
      _hubListFilter == HospitalStatsFilter.pendingBacklog &&
      _gateScheduledDueCount > 0;

  bool get _hubListStatsReady =>
      _hubTodayStats != null ||
      !_isRefreshing ||
      data.isNotEmpty ||
      _listUpdatedAt != null ||
      _networkFailed;

  bool get _hubShowListLoadingShell =>
      _isCollectionHub &&
      data.isEmpty &&
      _isRefreshing &&
      _hubTodayStats == null;

  bool get _hubShowListLoadingWhileStatsReady =>
      _isCollectionHub &&
      data.isEmpty &&
      _isRefreshing &&
      _hubTodayStats != null;

  Widget _hubStatsPanel() {
    return HomeCollectionStatsPanel(
      key: _statsPanelKey,
      userinfo: widget.userinfo,
      listItems: data,
      serverToday: _serverToday,
      listReady: _hubListStatsReady,
      selectedFilter: _hubListFilter,
      onFilterSelected: _onHubStatsFilterSelected,
      todayStats: _hubTodayStats,
    );
  }

  void _onHubStatsFilterSelected(HospitalStatsFilter filter) {
    setState(() => _hubListFilter = filter);
    if (_scrollController.hasClients) {
      unawaited(
        _scrollController.animateTo(
          0,
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOut,
        ),
      );
    }
  }

  HospitalStatsFilter? get _activeStatsFilter =>
      _isCollectionHub ? _hubListFilter : widget.statsFilter;

  List<HospitalsModel> get _visibleData {
    if (_todayListBlocked) {
      return [];
    }
    return applyHospitalStatsFilter(
      data,
      _serverToday,
      _activeStatsFilter,
    );
  }

  String get _screenTitle =>
      widget.statsFilter?.listTitle ?? 'รวมรายการเก็บขนมูลฝอย';

  @override
  void initState() {
    super.initState();
    if (_isCollectionHub) {
      _hubTodayStats = null;
    }
    _scrollController.addListener(_onScroll);
    unawaited(getData());
    DriverLocationTrackService.instance.resumeIfStored();
  }

  void _onScroll() {
    if (!_hasMore || _loadingMore || _isRefreshing) return;
    if (!_scrollController.hasClients) return;
    final pos = _scrollController.position;
    if (pos.pixels >= pos.maxScrollExtent - 280) {
      _loadMore();
    }
  }

  String get _cacheUserKey => MobileCacheUserKey.fromUserinfo(widget.userinfo);

  int get _loggedInUserId =>
      MobileCacheUserKey.userIdFromUserinfo(widget.userinfo);

  Future<void> _loadMore() async {
    await _hosServ.loadTransactions(
      context,
      loadMore: true,
      existingItems: data,
      userCacheKey: _cacheUserKey,
      expectedUserId: _loggedInUserId,
      userinfo: widget.userinfo,
      onUpdate: (snap) {
        if (!mounted) return;
        setState(() {
          data = snap.items;
          hosCode = snap.hosCode;
          _hasMore = snap.hasMore;
          _loadingMore = snap.isLoadingMore;
        });
      },
    );
  }

  @override
  void dispose() {
    _scrollController.dispose();
    ProgressDialog.dismissAll();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: _screenTitle,
      actions: [
        IconButton(
          tooltip: 'โหลดใหม่',
          icon: const Icon(Icons.refresh),
          onPressed: () => getData(force: true),
        ),
      ],
      body: RefreshIndicator(
        color: AppTheme.primary600,
        onRefresh: () async {
          await getData(force: true);
          await _statsPanelKey.currentState?.refreshStats();
        },
        child: _buildBody(),
      ),
    );
  }

  Widget _buildBody() {
    final children = <Widget>[
      if (_isCollectionHub) _hubStatsPanel(),
      if (_updateBanner() != null) _updateBanner()!,
    ];

    if (_hubShowListLoadingShell || _hubShowListLoadingWhileStatsReady) {
      children.addAll(HospitalsHubListUi.hubListLoadingShell(_hubListFilter));
    } else if (!_isCollectionHub && data.isEmpty && _isRefreshing) {
      children.addAll([
        const SizedBox(height: 48),
        Center(
          child: Text(
            'กำลังโหลดรายการ…',
            style: AppTheme.prompt(color: AppTheme.gray600),
          ),
        ),
      ]);
    } else if (_visibleData.isEmpty) {
      if (_todayListBlocked) {
        children.add(_collectionGatePanel());
      } else if (_isCollectionHub) {
        children.addAll(_hubFilteredListChildren());
      } else {
        final filteredEmpty =
            data.isNotEmpty && widget.statsFilter != null;
        children.addAll([
          const SizedBox(height: 48),
          Center(
            child: Text(
              _networkFailed
                  ? 'ไม่สามารถโหลดรายการได้ — ลองออกเข้าระบบใหม่ หรืออัปเดต API ฝั่งเซิร์ฟเวอร์'
                  : filteredEmpty
                      ? 'ไม่มีรายการตามตัวกรองนี้'
                      : 'ไม่มีรายการ',
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 15,
                color: _networkFailed ? AppTheme.error : AppTheme.gray600,
              ),
            ),
          ),
        ]);
      }
    } else {
      if (_todayListBlocked) {
        children.add(_collectionGatePanel());
      } else {
        if (_hubShowsBacklogGateHint ||
            (_isPendingBacklogScreen && _gateScheduledDueCount > 0)) {
          children.add(HospitalsHubListUi.overdueGateHintBanner());
        }
        if (_isCollectionHub) {
          children.addAll(_hubFilteredListChildren());
        } else {
          children.addAll(_groupedListChildren());
        }
      }
      if (_loadingMore) {
        children.add(
          const Padding(
            padding: EdgeInsets.all(AppTheme.gapMd),
            child: Center(
              child: SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            ),
          ),
        );
      }
    }

    final enableScroll = !(data.isEmpty && _isRefreshing);
    return ListView(
      controller: enableScroll ? _scrollController : null,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(
        top: AppTheme.gapMd,
        bottom: AppTheme.gapXl,
      ),
      children: children,
    );
  }

  Widget? _updateBanner() {
    return HospitalsHubListUi.updateBanner(
      isRefreshing: _isRefreshing,
      dataEmpty: data.isEmpty,
      isCollectionHub: _isCollectionHub,
      hubTodayStatsPresent: _hubTodayStats != null,
      networkFailed: _networkFailed,
      listUpdatedAt: _listUpdatedAt,
    );
  }

  Widget _collectionGatePanel() {
    return HospitalsHubListUi.collectionGatePanel(
      scheduledDueCount: _gateScheduledDueCount,
      pendingBacklogCount: _gatePendingBacklogCount,
      onOpenFilter: _openFilteredList,
    );
  }

  void _openFilteredList(HospitalStatsFilter filter) {
    Navigator.of(context).pushReplacement(
      MaterialPageRoute<void>(
        builder: (ctx) => Hospitals(
          userinfo: widget.userinfo,
          statsFilter: filter,
          homeScheduledDueCount: widget.homeScheduledDueCount,
          homePendingBacklogCount: widget.homePendingBacklogCount,
        ),
      ),
    );
  }

  List<HospitalsModel> get _scheduledItems =>
      _visibleData.where((d) => d.isScheduledGroup).toList();

  List<HospitalsModel> get _todayItems =>
      _visibleData.where((d) => d.listGroup == 'today').toList();

  List<Widget> _hubFilteredListChildren() {
    return HospitalsHubListUi.hubFilteredListChildren(
      filter: _hubListFilter,
      items: _visibleData,
      cardBuilder: _hospitalCard,
    );
  }

  List<Widget> _groupedListChildren() {
    return HospitalsHubListUi.groupedListChildren(
      scheduled: _scheduledItems,
      today: _todayItems,
      showTodaySection: !_isPendingBacklogScreen && !_isScheduledDueScreen,
      cardBuilder: _hospitalCard,
    );
  }

  Widget _hospitalCard(HospitalsModel d) {
    return TesListCard(
      margin: const EdgeInsets.symmetric(
        horizontal: AppTheme.screenPaddingH,
        vertical: AppTheme.gapSm,
      ),
      padding: EdgeInsets.zero,
      child: Theme(
        data: Theme.of(context).copyWith(
          dividerColor: Colors.transparent,
        ),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
            vertical: AppTheme.gapSm,
          ),
          childrenPadding: const EdgeInsets.fromLTRB(
            AppTheme.gapMd,
            0,
            AppTheme.gapMd,
            AppTheme.gapMd,
          ),
          title: Text(
            d.hospitalname,
            style: GoogleFonts.prompt(
              fontSize: 16,
              fontWeight: FontWeight.w600,
              color: AppTheme.gray800,
            ),
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 4),
            child: Text(
              HospitalsHubListUi.transactionSubtitle(d),
              style: GoogleFonts.prompt(
                fontSize: 12,
                color: AppTheme.gray600,
              ),
            ),
          ),
          children: <Widget>[
            HospitalCollectionDetailActions(
              d: d,
              bypassProximity: MobileSuperUser.isActive(widget.userinfo),
              onStartDeparture: () => _actions.startDeparture(d),
              onCheckIn: () => _actions.checkIn(d),
              onCheckOut: () => _actions.checkOut(d),
              onOpenMap: () => _actions.openMaps(d),
              onUnload: () => _actions.gotoChangePage(d),
              onCollect: () => _actions.gotoEmpScanPage(d),
            ),
          ],
        ),
      ),
    );
  }

  void _refreshItemStatus(String id, String status) {
    setState(() {
      for (var i = 0; i < data.length; i++) {
        if (data[i].id == id) {
          data[i].status = status;
          break;
        }
      }
    });
  }

  Future<void> getData({bool force = false}) async {
    if (!mounted) return;
    await _listLoader.load(context: context, force: force);
  }

  void scanQRCODE() {
    handleHospitalQrScan(
      context: context,
      data: data,
      hosCode: hosCode,
      actions: _actions,
    );
  }
}
