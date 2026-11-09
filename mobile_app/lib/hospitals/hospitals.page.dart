import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/backlog_selection_helper.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_collection_actions.dart';
import 'package:flutterapp/hosptransection/hospital_collect_page_result.dart';
import 'package:flutterapp/hospitals/hospitals_list_loader.dart';
import 'package:flutterapp/hospitals/hospitals_location_header.dart';
import 'package:flutterapp/hospitals/hospitals_qr_scan.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/widgets/home_collection_stats_panel.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:geocoding/geocoding.dart';
import 'hospitals_page_list_body.dart';
import 'hospitals_hub_list_ui.dart';
import 'hub_today_stats.dart';
import 'hospital_stats_filter.dart';
import 'hospitals.controller.dart';
import 'hospital_collection_action_state.dart';
import 'backlog_resolution_wizard.dart';
import 'package:flutterapp/utils/services_dialogs.dart';
import 'package:flutterapp/widgets/home_collection_stats_loader.dart';

class Hospitals extends StatefulWidget {
  const Hospitals({
    super.key,
    this.userinfo,
    this.statsFilter,
    this.homeScheduledDueCount,
    this.homePendingBacklogCount,
    this.homeInProgressCount,
  });

  final dynamic userinfo;
  final HospitalStatsFilter? statsFilter;
  /// ตัวเลขจาก stats — ใช้แสดง gate ก่อนโหลดรายการครบ
  final int? homeScheduledDueCount;
  final int? homePendingBacklogCount;
  final int? homeInProgressCount;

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
  final Set<String> _selectedBacklogIds = <String>{};
  double? _userLat;
  double? _userLng;
  String _locationLabel = 'กำลังระบุตำแหน่ง…';
  bool _locationLoading = false;
  bool _locationReady = false;
  /// ค่าเริ่มต้น = แสดงทุกรายการ (ใกล้สุดขึ้นก่อนเมื่อมี GPS)
  double? _searchRadiusKm;

  bool get _isCollectionHub => widget.statsFilter == null;

  HospitalsListLoader get _listLoader {
    final filter = _activeStatsFilter;
    final expected = filter != null ? _expectedCountForFilter(filter) : 0;
    return HospitalsListLoader(
      service: _hosServ,
      cacheUserKey: _cacheUserKey,
      expectedUserId: _loggedInUserId,
      userinfo: widget.userinfo,
      isCollectionHub: _isCollectionHub,
      onSnapshot: _onListSnapshot,
      onRequestFallbackStats: null,
      userLat: _userLat,
      userLng: _userLng,
      statsFilter: filter,
      expectedFilteredCount: expected,
    );
  }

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
        onCollectWorkReturned: (id, HospitalCollectPageResult result) {
          setState(() {
            for (var i = 0; i < data.length; i++) {
              if (data[i].id != id) continue;
              data[i].sumwg = result.sumWg;
              if (result.checkoutReady) {
                data[i].checkoutReady = true;
                data[i].checkoutHint = MobileAppPolicy.showLineCustomerNotices()
                    ? 'แจ้ง LINE ประเมิน'
                    : 'พร้อมเช็คเอาท์';
              }
              break;
            }
          });
        },
        onTankCountsChanged: (id, tankhos, qty) {
          setState(() {
            for (var i = 0; i < data.length; i++) {
              if (data[i].id == id) {
                data[i].tankhos = tankhos.toString();
                if (qty > 0) {
                  data[i].qty = qty.toString();
                }
                break;
              }
            }
          });
        },
      );

  void _onListSnapshot(HospitalListSnapshot snap) {
    if (!mounted) return;
    setState(() {
      data = orderHospitalCollectionList(
        snap.items,
        userLat: _userLat,
        userLng: _userLng,
      );
      hosCode = snap.hosCode;
      if (snap.serverToday.isNotEmpty) {
        _serverToday = snap.serverToday;
      }
      if (snap.todayStats != null) {
        _hubTodayStats = snap.todayStats;
      }
      // อย่าเคลียร์สถิติตอน refresh / cache อุ่นที่ยังไม่มี today_stats ใน snapshot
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

  String? get _activeDepartureTransactionId =>
      resolveActiveDepartureTransactionId(data);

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
      _hubTodayStats?.scheduledDue ??
      widget.homeScheduledDueCount ??
      _scheduledDueOpenCount;

  int get _gatePendingBacklogCount =>
      _hubTodayStats?.pendingBacklog ??
      widget.homePendingBacklogCount ??
      _pendingBacklogOpenCount;

  bool get _isPendingBacklogScreen =>
      widget.statsFilter == HospitalStatsFilter.pendingBacklog;

  bool get _backlogResolveMode {
    if (!MobileAppPolicy.canResolveBacklog(widget.userinfo)) {
      return false;
    }
    if (_activeStatsFilter != HospitalStatsFilter.pendingBacklog) {
      return false;
    }
    if (_hubShowListLoadingShell || _hubShowListLoadingWhileStatsReady) {
      return false;
    }
    if (_prefetchingFilteredList) {
      return false;
    }
    return _visibleData.isNotEmpty;
  }

  int get _selectedBacklogCount => _selectedBacklogIds.length;

  List<String> get _visibleBacklogIds =>
      BacklogSelectionHelper.selectableIds(_visibleData.map((e) => e.id));

  bool get _allVisibleBacklogSelected => BacklogSelectionHelper.isAllSelected(
        selected: _selectedBacklogIds,
        visibleIds: _visibleBacklogIds,
      );

  void _clearBacklogSelection() {
    if (_selectedBacklogIds.isEmpty) return;
    setState(_selectedBacklogIds.clear);
  }

  void _toggleBacklogSelection(HospitalsModel item, bool selected) {
    setState(() {
      final next = BacklogSelectionHelper.applyToggle(
        selected: _selectedBacklogIds,
        id: item.id,
        select: selected,
      );
      _selectedBacklogIds
        ..clear()
        ..addAll(next);
    });
  }

  void _toggleSelectAllBacklog() {
    setState(() {
      final next = BacklogSelectionHelper.toggleSelectAll(
        selected: _selectedBacklogIds,
        visibleIds: _visibleBacklogIds,
      );
      _selectedBacklogIds
        ..clear()
        ..addAll(next);
    });
  }

  Future<void> _openBacklogResolutionWizard() async {
    final selected = _visibleData
        .where((e) => _selectedBacklogIds.contains(e.id))
        .toList();
    if (selected.isEmpty) {
      await ServicesDialogs.alertOK(
        context,
        'เลือกรายการ',
        'กรุณาเลือกอย่างน้อย 1 รายการงานค้าง',
      );
      return;
    }

    final result = await showBacklogResolutionWizard(
      context: context,
      selectedItems: selected,
      serverToday: _serverToday,
    );
    if (!mounted || result == null) {
      return;
    }

    if (result.ok) {
      var message = result.message;
      if (result.skipped.isNotEmpty) {
        final skipLines = result.skipped
            .take(3)
            .map((s) => '#${s.id}: ${s.reason}')
            .join('\n');
        message = '$message\n\nข้าม ${result.skipped.length} รายการ:\n$skipLines';
      }
      await ServicesDialogs.alertOK(context, 'สำเร็จ', message);
      _clearBacklogSelection();
      await _reloadConfigAndList();
      await _statsPanelKey.currentState?.refreshStats();
    } else {
      var message = result.message;
      if (result.skipped.isNotEmpty) {
        final skipLines = result.skipped
            .take(5)
            .map((s) => '#${s.id}: ${s.reason}')
            .join('\n');
        message = '$message\n\nรายละเอียด:\n$skipLines';
      }
      await ServicesDialogs.alertOK(context, 'ไม่สำเร็จ', message);
    }
  }

  bool get _isScheduledDueScreen =>
      widget.statsFilter == HospitalStatsFilter.scheduledDue;

  bool get _scheduledDueGateActive =>
      MobileAppPolicy.enforceScheduledDueGate(widget.userinfo) &&
      _gateScheduledDueCount > 0;

  bool get _backlogGateActive =>
      MobileAppPolicy.enforceBacklogGate(widget.userinfo) &&
      _gatePendingBacklogCount > 0;

  bool get _todayListBlocked {
    if (MobileAppPolicy.isCollectionMonitorReadOnly(widget.userinfo)) {
      return false;
    }
    if (!isTodayStatsFilter(_activeStatsFilter)) {
      return false;
    }
    if (_scheduledDueGateActive) {
      return true;
    }
    return _backlogGateActive;
  }

  bool get _hubShowsBacklogGateHint =>
      _isCollectionHub &&
      _hubListFilter == HospitalStatsFilter.pendingBacklog &&
      _scheduledDueGateActive &&
      !MobileAppPolicy.isCollectionMonitorReadOnly(widget.userinfo);

  bool get _hubOnTodayFilter =>
      _isCollectionHub && isTodayStatsFilter(_hubListFilter);

  bool get _hubShowsBacklogReminder =>
      _hubOnTodayFilter &&
      _backlogGateActive &&
      _hubListFilter != HospitalStatsFilter.pendingBacklog;

  bool get _hubShowsScheduledReminder =>
      _hubOnTodayFilter &&
      _scheduledDueGateActive &&
      _hubListFilter != HospitalStatsFilter.scheduledDue;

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

  int get _hubStatsExpectedForFilter {
    final f = _activeStatsFilter;
    if (f == HospitalStatsFilter.scheduledDue) {
      return _gateScheduledDueCount;
    }
    if (f == HospitalStatsFilter.pendingBacklog) {
      return _gatePendingBacklogCount;
    }
    return 0;
  }

  int get _hubStatsLoadedForFilter {
    final f = _activeStatsFilter;
    if (f == HospitalStatsFilter.scheduledDue) {
      return _scheduledDueOpenCount;
    }
    if (f == HospitalStatsFilter.pendingBacklog) {
      return _pendingBacklogOpenCount;
    }
    return _visibleData.length;
  }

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
    setState(() {
      _hubListFilter = filter;
      _selectedBacklogIds.clear();
    });
    unawaited(_prefetchListForActiveFilter(filter));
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

  /// Memoized filtered/sorted list — filter+GPS sort ครั้งเดียวต่อชุด input
  List<HospitalsModel>? _visibleDataMemo;
  int? _visibleDataMemoToken;

  int get _visibleDataCacheToken => Object.hash(
        data.length,
        _dataContentHash(),
        _serverToday,
        _activeStatsFilter,
        _userLat,
        _userLng,
        _searchRadiusKm,
        _todayListBlocked,
      );

  int _dataContentHash() {
    var h = 0;
    for (final d in data) {
      h = Object.hash(
        h,
        d.id,
        d.status,
        d.sumwg,
        d.checkoutReady,
        d.checkedInAt,
        d.listGroup,
      );
    }
    return h;
  }

  List<HospitalsModel> get _visibleData {
    final token = _visibleDataCacheToken;
    final memo = _visibleDataMemo;
    if (memo != null && token == _visibleDataMemoToken) {
      return memo;
    }
    final computed = _computeVisibleData();
    _visibleDataMemo = computed;
    _visibleDataMemoToken = token;
    return computed;
  }

  List<HospitalsModel> _computeVisibleData() {
    if (_todayListBlocked) {
      return const <HospitalsModel>[];
    }
    var list = applyHospitalStatsFilter(
      data,
      _serverToday,
      _activeStatsFilter,
    );
    if (_userLat != null &&
        _userLng != null &&
        _searchRadiusKm != null) {
      list = filterHospitalsByRadiusKm(
        list,
        userLat: _userLat!,
        userLng: _userLng!,
        radiusKm: _searchRadiusKm!,
      );
    }
    // กำลังดำเนินการ: เดินทางล่าสุดก่อน — เช็คเอาท์แล้วไปท้าย
    if (_activeStatsFilter == HospitalStatsFilter.inProgress) {
      return orderInProgressHospitalList(list);
    }
    // เรียงใกล้สุดทุกครั้งที่แสดง — ไม่พึ่งลำดับจาก API/cache ที่อาจถูกเขียนทับ
    return orderHospitalCollectionList(
      list,
      userLat: _userLat,
      userLng: _userLng,
    );
  }

  String get _screenTitle =>
      widget.statsFilter?.listTitle ?? 'รายการเก็บขน';

  @override
  void initState() {
    super.initState();
    if (_isCollectionHub) {
      _hubTodayStats = null;
    }
    _scrollController.addListener(_onScroll);
    unawaited(_bootstrap());
    unawaited(_refreshUserLocation());
    DriverLocationTrackService.instance.resumeIfStored();
  }

  String _shortPlaceLabel(Placemark place) {
    final district = (place.subLocality?.trim().isNotEmpty ?? false)
        ? place.subLocality!.trim()
        : (place.locality?.trim().isNotEmpty ?? false)
            ? place.locality!.trim()
            : (place.subAdministrativeArea?.trim() ?? '');
    final province = place.administrativeArea?.trim() ?? '';
    if (district.isEmpty && province.isEmpty) {
      return 'พิกัดพร้อมใช้งาน';
    }
    if (district.isEmpty) {
      return province;
    }
    if (province.isEmpty) {
      return district;
    }
    // รูปแบบไทย เช่น เขตทุ่งครุ กรุงเทพมหานคร
    return '$district $province';
  }

  Future<void> _refreshUserLocation() async {
    if (!mounted) return;
    setState(() {
      _locationLoading = true;
      if (!_locationReady) {
        _locationLabel = 'กำลังระบุตำแหน่ง…';
      }
    });
    try {
      final quick = await GeoLocateServices().getPositionForCheckIn();
      final pos = quick.position;
      if (pos == null) {
        if (!mounted) return;
        setState(() {
          _locationLoading = false;
          _locationReady = false;
          _locationLabel = 'ไม่พบตำแหน่ง — แตะเพื่อลองใหม่';
        });
        return;
      }

      var label = '${pos.latitude.toStringAsFixed(4)}, '
          '${pos.longitude.toStringAsFixed(4)}';
      try {
        final place = await GeoLocateServices().getUserLocationName(
          pos.latitude,
          pos.longitude,
        );
        final short = _shortPlaceLabel(place);
        if (short.isNotEmpty) {
          label = short;
        }
      } catch (_) {
        // Keep coordinate fallback.
      }

      if (!mounted) return;
      setState(() {
        _userLat = pos.latitude;
        _userLng = pos.longitude;
        _locationLabel = label;
        _locationReady = true;
        _locationLoading = false;
        if (data.isNotEmpty) {
          data = orderHospitalCollectionList(
            data,
            userLat: _userLat,
            userLng: _userLng,
          );
        }
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _locationLoading = false;
        _locationReady = false;
        _locationLabel = 'ไม่พบตำแหน่ง — แตะเพื่อลองใหม่';
      });
    }
  }

  /// โหลด remote config กับ list ขนาน — gate อ่านจาก cache ได้ทันที
  Future<void> _bootstrap() async {
    await MobileConfigService.instance.loadCached();
    if (!mounted) return;
    setState(() {});

    unawaited(_warmHubStatsFromHomeCache());

    await Future.wait([
      MobileConfigService.instance.refreshFromServer(force: true),
      getData(),
    ]);
    if (!mounted) return;
    setState(() {});
  }

  /// โชว์ตัวเลขสถิติจาก cache หน้าแรกทันที ขณะรอ hos
  Future<void> _warmHubStatsFromHomeCache() async {
    if (!_isCollectionHub || _hubTodayStats != null) {
      return;
    }
    try {
      final cached = await loadHomeCollectionStatsCache(widget.userinfo);
      if (!mounted || cached == null || _hubTodayStats != null) {
        return;
      }
      setState(() {
        _hubTodayStats = HubTodayStats(
          total: cached.total,
          completed: cached.completed,
          inProgress: cached.inProgress,
          remaining: cached.remaining,
          scheduledDue: cached.scheduledDue,
          pendingBacklog: cached.pendingBacklog,
        );
      });
    } catch (_) {}
  }

  Future<void> _reloadConfigAndList({bool forceList = true}) async {
    final refresh = MobileConfigService.instance.refreshFromServer(force: true);
    if (forceList) {
      await Future.wait([
        refresh,
        getData(force: true),
      ]);
    } else {
      await refresh;
    }
    if (!mounted) return;
    setState(() {});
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

  bool _filterNeedsListPrefetch(HospitalStatsFilter? filter) {
    if (filter == HospitalStatsFilter.scheduledDue ||
        filter == HospitalStatsFilter.pendingBacklog ||
        filter == HospitalStatsFilter.inProgress) {
      return true;
    }
    if (filter == null || !isTodayStatsFilter(filter)) {
      return false;
    }
    return _expectedCountForFilter(filter) > _loadedCountForFilter(filter);
  }

  int _loadedCountForFilter(HospitalStatsFilter filter) {
    return data
        .where((e) => matchesHospitalStatsFilter(e, _serverToday, filter))
        .length;
  }

  int _expectedCountForFilter(HospitalStatsFilter filter) {
    switch (filter) {
      case HospitalStatsFilter.scheduledDue:
        return _gateScheduledDueCount;
      case HospitalStatsFilter.pendingBacklog:
        return _gatePendingBacklogCount;
      case HospitalStatsFilter.allToday:
        return _hubTodayStats?.total ?? widget.homeInProgressCount ?? 0;
      case HospitalStatsFilter.completed:
        return _hubTodayStats?.completed ?? 0;
      case HospitalStatsFilter.inProgress:
        return widget.homeInProgressCount ??
            _hubTodayStats?.inProgress ??
            0;
      case HospitalStatsFilter.remaining:
        return _hubTodayStats?.remaining ?? 0;
      default:
        return 0;
    }
  }

  /// รายการค้าง/ตามกำหนดมักอยู่หลัง pagination — โหลดหน้าถัดไปจนครบ
  Future<void> _prefetchListForActiveFilter([HospitalStatsFilter? filter]) async {
    final f = filter ?? _activeStatsFilter;
    if (!_filterNeedsListPrefetch(f)) {
      return;
    }
    var guard = 0;
    while (mounted && _hasMore && !_loadingMore && guard < 40) {
      if (f != null &&
          f != HospitalStatsFilter.inProgress &&
          isTodayStatsFilter(f) &&
          _loadedCountForFilter(f) >= _expectedCountForFilter(f)) {
        break;
      }
      guard++;
      await _loadMore();
    }
    if (mounted) {
      setState(() {});
    }
  }

  bool get _prefetchingFilteredList {
    final f = _activeStatsFilter;
    if (!_filterNeedsListPrefetch(f) || f == null) {
      return false;
    }
    if (_visibleData.isNotEmpty) {
      return false;
    }
    if (_loadingMore) {
      return true;
    }
    if (!_hasMore) {
      return false;
    }
    return _expectedCountForFilter(f) > 0;
  }

  Future<void> _loadMore() async {
    final filter = _activeStatsFilter;
    final expected = filter != null ? _expectedCountForFilter(filter) : 0;
    final preferLarge = filter == HospitalStatsFilter.pendingBacklog ||
        filter == HospitalStatsFilter.scheduledDue ||
        filter == HospitalStatsFilter.inProgress;
    final perPage = preferLarge
        ? math.min(
            HospitalService.maxPerPage,
            math.max(
              HospitalService.defaultPerPage,
              expected > 0 ? expected : HospitalService.maxPerPage,
            ),
          )
        : HospitalService.defaultPerPage;

    await _hosServ.loadTransactions(
      context,
      loadMore: true,
      existingItems: data,
      userCacheKey: _cacheUserKey,
      expectedUserId: _loggedInUserId,
      userinfo: widget.userinfo,
      userLat: _userLat,
      userLng: _userLng,
      perPage: perPage,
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
      bottomNavigationBar: _backlogResolveBottomBar(),
      onRefresh: () async {
        await Future.wait([
          _reloadConfigAndList(),
          _refreshUserLocation(),
        ]);
        await _statsPanelKey.currentState?.refreshStats(forceRefresh: true);
      },
      body: ListenableBuilder(
        listenable: MobileConfigService.instance,
        builder: (context, _) => _buildBody(),
      ),
    );
  }

  Widget _buildBody() {
    return HospitalsPageListBody(
      scrollController: _scrollController,
      locationHeader: HospitalsLocationHeader(
        locationLabel: _locationLabel,
        locationReady: _locationReady,
        loadingLocation: _locationLoading,
        searchRadiusKm: _searchRadiusKm,
        onRadiusChanged: (km) => setState(() {
          _searchRadiusKm = km;
          _selectedBacklogIds.clear();
        }),
        onRefreshLocation: () => unawaited(_refreshUserLocation()),
      ),
      userLat: _userLat,
      userLng: _userLng,
      statsPanel: _isCollectionHub ? _hubStatsPanel() : null,
      updateBanner: _updateBanner(),
      isCollectionHub: _isCollectionHub,
      hubListFilter: _hubListFilter,
      hubShowListLoadingShell: _hubShowListLoadingShell,
      hubShowListLoadingWhileStatsReady: _hubShowListLoadingWhileStatsReady,
      hubPrefetchingFilteredList: _prefetchingFilteredList,
      hubStatsExpectedCount: _hubStatsExpectedForFilter,
      hubStatsLoadedCount: _hubStatsLoadedForFilter,
      data: data,
      isRefreshing: _isRefreshing,
      visibleData: _visibleData,
      todayListBlocked: _todayListBlocked,
      networkFailed: _networkFailed,
      statsFilter: widget.statsFilter,
      gateScheduledDueCount: _gateScheduledDueCount,
      gatePendingBacklogCount: _gatePendingBacklogCount,
      hubShowsBacklogGateHint: _hubShowsBacklogGateHint,
      hubShowsBacklogReminder: _hubShowsBacklogReminder,
      hubShowsScheduledReminder: _hubShowsScheduledReminder,
      backlogGateActive: _backlogGateActive,
      scheduledDueGateActive: _scheduledDueGateActive,
      isPendingBacklogScreen: _isPendingBacklogScreen,
      isScheduledDueScreen: _isScheduledDueScreen,
      loadingMore: _loadingMore,
      bypassProximity: MobileAppPolicy.bypassHospitalProximity(widget.userinfo),
      activeDepartureTransactionId: _activeDepartureTransactionId,
      onStartDeparture: (d) => _actions.startDeparture(
            d,
            allItems: data,
            activeDepartureTransactionId: _activeDepartureTransactionId,
          ),
      onCheckIn: (d) => _actions.checkIn(d),
      onCheckOut: (d) => _actions.checkOut(d),
      onOpenMap: (d) async => _actions.openMaps(d),
      onUnload: (d) async => _actions.gotoChangePage(d),
      onCollect: (d) async => _actions.gotoEmpScanPage(d),
      onReprint: (d) => _actions.reprintSlip(d),
      backlogSelectionMode: _backlogResolveMode,
      selectedBacklogIds: _selectedBacklogIds,
      onBacklogSelectionChanged: _toggleBacklogSelection,
      onSelectAllBacklog: _backlogResolveMode ? _toggleSelectAllBacklog : null,
      allBacklogSelected: _allVisibleBacklogSelected,
      selectedBacklogCount: _selectedBacklogCount,
      userinfo: widget.userinfo,
      collectionReadOnlyMonitor:
          MobileAppPolicy.isCollectionMonitorReadOnly(widget.userinfo),
      onCancelStateChanged: () {
        if (mounted) setState(() {});
      },
    );
  }

  Widget? _backlogResolveBottomBar() {
    if (!_backlogResolveMode) {
      return null;
    }
    final count = _selectedBacklogCount;
    return TesBottomBar(
      child: TesGradientActionButton(
        label: count > 0
            ? 'จัดการงานค้างที่เลือก ($count)'
            : 'เลือกรายการงานค้าง',
        subtitle: count > 0
            ? null
            : 'แตะการ์ดหรือกด「เลือกทั้งหมด」ข้างหัวข้อรายการ',
        gradientColors: const [AppTheme.primary600, AppTheme.primary700],
        enabled: true,
        onPressed: _openBacklogResolutionWizard,
      ),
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

  void _refreshItemStatus(String id, String status) {
    setState(() {
      for (var i = 0; i < data.length; i++) {
        if (data[i].id == id) {
          data[i].status = status;
          if (status == 'en_route_factory' || status == 'completed') {
            data[i].checkoutReady = false;
          }
          if (status == 'in_progress' && data[i].checkedInAt.trim().isEmpty) {
            data[i].checkedInAt = DateTime.now().toIso8601String();
          }
          break;
        }
      }
    });
  }

  Future<void> getData({bool force = false}) async {
    if (!mounted) return;
    await _listLoader.load(context: context, force: force);
    if (!mounted) return;
    if (_filterNeedsListPrefetch(_activeStatsFilter)) {
      unawaited(_prefetchListForActiveFilter());
    }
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
