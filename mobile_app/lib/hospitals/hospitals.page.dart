import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/collection_status_service.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/hospital_proximity.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:flutterapp/cache/hospital_list_cache.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/widgets/home_collection_stats_panel.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';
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

  Future<void> _purgeStaleHospitalCache() async {
    final key = _cacheUserKey;
    await HospitalListCache.dropLegacySharedCaches(userKey: key);
    if (key.isNotEmpty) {
      await HospitalListCache.instance.clear(userKey: key);
    }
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
      children.addAll(_buildHubListLoadingShell());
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
        children.addAll(_buildHubFilteredListChildren());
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
          children.add(_overdueGateHintBanner());
        }
        if (_isCollectionHub) {
          children.addAll(_buildHubFilteredListChildren());
        } else {
          children.addAll(_buildGroupedListChildren());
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
    if (_isRefreshing && data.isEmpty) {
      if (_isCollectionHub && _hubTodayStats != null) {
        return null;
      }
      return Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppTheme.screenPaddingH,
          vertical: AppTheme.gapSm,
        ),
        child: Row(
          children: [
            const SizedBox(
              width: 14,
              height: 14,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            const SizedBox(width: 8),
            Text(
              'กำลังอัปเดต…',
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
            ),
          ],
        ),
      );
    }
    if (_networkFailed) {
      return Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppTheme.screenPaddingH,
          vertical: AppTheme.gapSm,
        ),
        child: Text(
          'อัปเดตไม่สำเร็จ — แสดงข้อมูลล่าสุดในเครื่อง',
          style: AppTheme.prompt(fontSize: 12, color: AppTheme.warning),
        ),
      );
    }
    if (_listUpdatedAt != null) {
      final t = ThaiDateFormat.formatLastUpdated(_listUpdatedAt!);
      return Padding(
        padding: const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          0,
          AppTheme.screenPaddingH,
          AppTheme.gapSm,
        ),
        child: Text(
          'อัปเดตล่าสุด: $t',
          style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
        ),
      );
    }
    return null;
  }

  Widget _collectionGatePanel() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: _gateStatCard(
                  label: 'ต้องเข้าตามกำหนด',
                  value: _gateScheduledDueCount,
                  accent: AppTheme.error,
                  icon: Icons.calendar_today_outlined,
                  onTap: () =>
                      _openFilteredList(HospitalStatsFilter.scheduledDue),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _gateStatCard(
                  label: 'รายการเก็บขนค้าง',
                  value: _gatePendingBacklogCount,
                  accent: AppTheme.primary700,
                  icon: Icons.schedule,
                  onTap: () =>
                      _openFilteredList(HospitalStatsFilter.pendingBacklog),
                ),
              ),
            ],
          ),
          const SizedBox(height: AppTheme.gapSm),
          _overdueGateHintBanner(),
        ],
      ),
    );
  }

  Widget _gateStatCard({
    required String label,
    required int value,
    required Color accent,
    required IconData icon,
    required VoidCallback onTap,
  }) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: AppTheme.gray200),
            boxShadow: AppTheme.cardShadow,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(icon, size: 16, color: accent),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      label,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray600,
                        height: 1.2,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                '$value',
                style: AppTheme.prompt(
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  color: accent,
                  height: 1,
                ),
              ),
            ],
          ),
        ),
      ),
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

  Widget _overdueGateHintBanner() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: AppTheme.warningContainer,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.warning.withValues(alpha: 0.45)),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(
              Icons.info_outline_rounded,
              size: 20,
              color: AppTheme.warningDark,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'ต้องดำเนินการรายการที่「ต้องเข้าตามกำหนด」ให้เสร็จทั้งหมดก่อน '
                'ถึงจะเห็นรายการเก็บขนวันปัจจุบัน',
                style: AppTheme.prompt(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: AppTheme.warningDark,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  List<HospitalsModel> get _scheduledItems =>
      _visibleData.where((d) => d.isScheduledGroup).toList();

  List<HospitalsModel> get _todayItems =>
      _visibleData.where((d) => d.listGroup == 'today').toList();

  List<Widget> _buildHubListLoadingShell() {
    final filter = _hubListFilter;
    return <Widget>[
      _sectionHeader(
        filter.listTitle,
        icon: filter.hubSectionIcon,
      ),
      Padding(
        padding: const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          AppTheme.gapMd,
          AppTheme.screenPaddingH,
          AppTheme.gapXl,
        ),
        child: Row(
          children: [
            const SizedBox(
              width: 18,
              height: 18,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            const SizedBox(width: 10),
            Text(
              'กำลังโหลดรายการ…',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
            ),
          ],
        ),
      ),
    ];
  }

  List<Widget> _buildHubFilteredListChildren() {
    final filter = _hubListFilter;
    final items = _visibleData;
    return <Widget>[
      _sectionHeader(
        filter.listTitle,
        icon: filter.hubSectionIcon,
      ),
      if (items.isEmpty)
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
            AppTheme.screenPaddingH,
            AppTheme.gapXl,
          ),
          child: Text(
            'ไม่มีรายการตามตัวกรองนี้',
            textAlign: TextAlign.center,
            style: AppTheme.prompt(
              fontSize: 15,
              color: AppTheme.gray600,
            ),
          ),
        )
      else
        ...items.map(_hospitalCard),
    ];
  }

  List<Widget> _buildGroupedListChildren() {
    final scheduled = _scheduledItems;
    final today = _todayItems;
    return <Widget>[
      if (scheduled.isNotEmpty) ...[
        _sectionHeader(
          'งานค้างทั้งหมด',
          icon: Icons.schedule,
        ),
        ...scheduled.map(_hospitalCard),
      ],
      if (today.isNotEmpty && !_isPendingBacklogScreen && !_isScheduledDueScreen) ...[
        _sectionHeader('รายการวันนี้', icon: Icons.today_outlined),
        ...today.map(_hospitalCard),
      ],
    ];
  }

  Widget _sectionHeader(
    String title, {
    required IconData icon,
    String? subtitle,
  }) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: AppTheme.primary700),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  title,
                  style: GoogleFonts.prompt(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.primary700,
                  ),
                ),
              ),
            ],
          ),
          if (subtitle != null && subtitle.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              subtitle,
              style: GoogleFonts.prompt(
                fontSize: 11,
                color: AppTheme.gray500,
                height: 1.35,
              ),
            ),
          ],
        ],
      ),
    );
  }

  String _transactionSubtitle(HospitalsModel d) {
    final scheduleLine = d.scheduleTimeLabel.trim().isNotEmpty
        ? 'เวลานัด: ${d.scheduleTimeLabel}\n'
        : '';
    final dateTh = ThaiDateFormat.formatDocDate(d.docdate);
    if (d.isScheduledGroup) {
      return '$scheduleLineวันที่ในเอกสาร: $dateTh   ${d.orderno}';
    }
    return '$scheduleLineวันที่เอกสาร: $dateTh   ${d.orderno}';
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
              _transactionSubtitle(d),
              style: GoogleFonts.prompt(
                fontSize: 12,
                color: AppTheme.gray600,
              ),
            ),
          ),
          children: <Widget>[
            _HospitalCollectionDetailActions(
              d: d,
              bypassProximity: MobileSuperUser.isActive(widget.userinfo),
              onStartDeparture: () => _onStartDeparture(d),
              onCheckIn: () => _onCheckIn(d),
              onCheckOut: () => _onCheckOut(d),
              onOpenMap: () {
                HospitalService().openMapsSheet(
                  context,
                  d.hospitalname,
                  d.hospitalname,
                  d.hosptlat,
                  d.hostlong,
                );
              },
              onUnload: () => gotoChangePage(d),
              onCollect: () => gotoEmpScanPage(d),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _onStartDeparture(HospitalsModel d) async {
    if (d.hasDeparted ||
        DriverLocationTrackService.instance.isTrackingTransaction(d.id)) {
      await Services().alertOK(
        context,
        'แจ้งการเดินไปยัง ${d.hospitalname}',
        'ระบบกำลังติดตามตำแหน่งสำหรับรายการนี้อยู่แล้ว',
      );
      return;
    }
    final track = DriverLocationTrackService.instance;
    final result = await track.startDepartureToHospital(
      context: context,
      transactionId: d.id,
      hospitalId: d.hospitalid,
      hospitalName: d.hospitalname,
      userinfo: widget.userinfo,
    );
    if (!mounted) return;

    if (!result.ok) {
      await Services().alertOK(
        context,
        'ไม่สามารถแจ้งการเดินทาง',
        result.errorMessage ?? 'เกิดข้อผิดพลาด',
      );
      return;
    }

    setState(() {});

    var detail = result.serverMessage;
    if (!result.lineSent) {
      detail += '\n\n(ลูกค้าอาจยังไม่ได้ผูก LINE หรือปิดการแจ้งเตือน)';
    } else if (result.trackUrl != null && result.trackUrl!.isNotEmpty) {
      detail += '\n\nลิงก์ติดตามถูกส่งใน LINE แล้ว';
    }

    final name = result.hospitalName.trim().isNotEmpty
        ? result.hospitalName
        : d.hospitalname;
    await Services().alertOK(
      context,
      'แจ้งการเดินไปยัง $name',
      detail.trim().isEmpty ? 'บันทึกการเดินทางแล้ว' : detail,
    );

    _refreshItemStatus(d.id, 'departing');
  }

  Future<void> _onCheckIn(HospitalsModel d) async {
    final result = await CollectionStatusService.instance.checkInAtHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
      hospitalLat: d.hosptlat,
      hospitalLng: d.hostlong,
      userinfo: widget.userinfo,
    );
    if (!mounted) return;
    if (!result.ok) {
      await Services().alertOK(context, 'เช็คอินไม่สำเร็จ', result.errorMessage ?? '');
      return;
    }
    await Services().alertOK(context, result.title ?? 'สำเร็จ', result.message ?? '');
    _refreshItemStatus(d.id, 'in_progress');
  }

  Future<void> _onCheckOut(HospitalsModel d) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('ยืนยันเช็คเอาท์', style: AppTheme.prompt(fontWeight: FontWeight.w700)),
        content: Text(
          'จบงานที่ ${d.hospitalname} และส่ง LINE ประเมินให้ลูกค้า?',
          style: AppTheme.prompt(),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('ยกเลิก')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('ยืนยัน')),
        ],
      ),
    );
    if (confirm != true || !mounted) return;

    final result = await CollectionStatusService.instance.checkOutFromHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
    );
    if (!mounted) return;
    if (!result.ok) {
      await Services().alertOK(context, 'เช็คเอาท์ไม่สำเร็จ', result.errorMessage ?? '');
      return;
    }
    await Services().alertOK(context, result.title ?? 'สำเร็จ', result.message ?? '');
    _refreshItemStatus(d.id, 'en_route_factory');
    unawaited(getData());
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

  void gotoChangePage(HospitalsModel parameters) {
    final materialPageRoute = MaterialPageRoute<void>(
      builder: (BuildContext context) => Change(parameters: parameters),
    );
    Navigator.of(context).push(materialPageRoute).then((value) {
      getData();
    });
  }

  void gotoEmpScanPage(HospitalsModel parameters) {
    if (int.parse(parameters.tankhos) < int.parse(parameters.qty)) {
      Services().alertOK(
        context,
        'ลงถังไม่ครบ!!!',
        'โปรดลงถังให้ครบก่อนเก็บขน (${parameters.tankhos}/${parameters.qty} ถัง)',
      );
      return;
    }
    final materialPageRoute = MaterialPageRoute<void>(
      builder: (BuildContext context) => EmpScan(parameters: parameters),
    );
    Navigator.of(context).push(materialPageRoute).then((value) {
      if (!mounted) return;
      final HospitalsModel res = value as HospitalsModel;
      final String id = res.id;
      for (var i = 0; i < data.length; i++) {
        if (id == data[i].id) {
          setState(() {
            data[i].sumwg = res.sumwg;
          });
          break;
        }
      }
    });
  }

  Future<void> getData({bool force = false}) async {
    if (force) {
      await _purgeStaleHospitalCache();
    }
    if (!mounted) return;
    await _hosServ.loadTransactions(
      context,
      forceRefresh: force,
      userCacheKey: _cacheUserKey,
      expectedUserId: _loggedInUserId,
      userinfo: widget.userinfo,
      onUpdate: (snap) {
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
        if (_isCollectionHub &&
            !snap.fromCache &&
            !snap.isRefreshing &&
            snap.todayStats == null) {
          unawaited(_statsPanelKey.currentState?.refreshStats());
        }
      },
    );
  }

  void scanQRCODE() {
    HospitalService().scanQrCODE(context).then((qr) {
      if (!mounted) return;
      if (qr == '') return;
      if (hosCode is! List || (hosCode as List).isEmpty) return;
      for (var d in hosCode as List) {
            final String hospitalcode = d['hospital_code'];
            if (qr == hospitalcode) {
              final String hosid = d['id'];
              var foundHos = 0;
              HospitalsModel? hos;
              for (final HospitalsModel dt in data) {
                final String dtHosid = dt.hospitalid;
                if (dtHosid == hosid) {
                  foundHos++;
                  hos = dt;
                }
              }
              if (foundHos == 1 && hos != null) {
                if (int.parse(hos.tankhos) < int.parse(hos.qty)) {
                  gotoChangePage(hos);
                } else {
                  gotoEmpScanPage(hos);
                }
              } else {
                if (foundHos == 0) {
                  Services().alertOK(context, qr, 'ไม่พบรายการสำหรับโรงพยาบาลนี้!!!');
                } else {
                  Services().alertOK(
                    context,
                    qr,
                    'พบโรงพยาบาลนี้มากกว่า 1 รายการ โปรดเลือกทำรายการด้วยตัวเอง',
                  );
                }
              }
              break;
            }
      }
    });
  }
}

/// Expanded actions: travel / check-in / map on one row; proximity for check-in.
class _HospitalCollectionDetailActions extends StatefulWidget {
  const _HospitalCollectionDetailActions({
    required this.d,
    this.bypassProximity = false,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
  });

  final HospitalsModel d;
  final bool bypassProximity;
  final Future<void> Function() onStartDeparture;
  final Future<void> Function() onCheckIn;
  final Future<void> Function() onCheckOut;
  final VoidCallback onOpenMap;
  final VoidCallback onUnload;
  final VoidCallback onCollect;

  @override
  State<_HospitalCollectionDetailActions> createState() =>
      _HospitalCollectionDetailActionsState();
}

class _HospitalCollectionDetailActionsState
    extends State<_HospitalCollectionDetailActions> {
  Timer? _proximityTimer;
  bool _checkingProximity = true;
  bool _withinCheckInRadius = false;
  double? _distanceKm;

  @override
  void initState() {
    super.initState();
    _refreshProximity();
    _proximityTimer = Timer.periodic(
      const Duration(seconds: 15),
      (_) => _refreshProximity(),
    );
  }

  @override
  void dispose() {
    _proximityTimer?.cancel();
    super.dispose();
  }

  Future<void> _refreshProximity() async {
    if (widget.bypassProximity) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = true;
        });
      }
      return;
    }
    if (widget.d.hasCheckedIn) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = false;
        });
      }
      return;
    }
    final result = await HospitalProximity.checkWithinKm(
      hosLat: widget.d.hosptlat,
      hosLng: widget.d.hostlong,
    );
    if (!mounted) return;
    setState(() {
      _checkingProximity = false;
      _withinCheckInRadius = result.within;
      _distanceKm = result.distanceKm;
    });
  }

  void _onDepartPressed() {
    final tracking =
        DriverLocationTrackService.instance.isTrackingTransaction(widget.d.id);
    if (tracking || widget.d.hasDeparted) {
      unawaited(
        Services().alertOK(
          context,
          tracking
              ? 'ติดตามอยู่'
              : 'แจ้งการเดินไปยัง ${widget.d.hospitalname}',
          tracking
              ? 'กำลังส่งตำแหน่งสำหรับรายการนี้อยู่แล้ว'
              : 'แจ้งการเดินทางไปยังสถานที่นี้แล้ว',
        ),
      );
      return;
    }
    unawaited(widget.onStartDeparture());
  }

  void _onCheckInPressed() {
    if (!widget.bypassProximity && !_withinCheckInRadius) {
      final msg = HospitalProximityResult(
        within: false,
        distanceKm: _distanceKm,
        errorMessage: _checkingProximity
            ? 'กำลังตรวจสอบตำแหน่ง…'
            : null,
      ).userMessage;
      unawaited(Services().alertOK(context, 'ไม่สามารถเช็คอินได้', msg));
      if (!_checkingProximity) {
        unawaited(_refreshProximity());
      }
      return;
    }
    unawaited(widget.onCheckIn());
  }

  @override
  Widget build(BuildContext context) {
    final d = widget.d;
    final tracking =
        DriverLocationTrackService.instance.isTrackingTransaction(d.id);
    final canDepart = !d.hasCheckedIn;
    final canCheckIn = !d.hasCheckedIn;
    final canCheckOut = d.hasCheckedIn && !d.isCompleted;
    final departDone = d.hasDeparted || tracking;
    const rowHeight = 52.0;
    const rowFont = 12.0;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (canDepart || canCheckIn) ...[
          Row(
            children: [
              if (canDepart)
                Expanded(
                  child: TesGradientActionButton(
                    label: tracking
                        ? 'ส่งตำแหน่ง…'
                        : 'กำลังเดินทาง',
                    gradientColors: AppGradients.departure,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    enabled: !departDone,
                    onPressed: _onDepartPressed,
                  ),
                ),
              if (canDepart && canCheckIn) const SizedBox(width: AppTheme.gapSm),
              if (canCheckIn)
                Expanded(
                  child: TesGradientActionButton(
                    label: 'ถึงแล้ว',
                    gradientColors: AppGradients.arrived,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    enabled: _withinCheckInRadius && !_checkingProximity,
                    onPressed: _onCheckInPressed,
                  ),
                ),
              if (canCheckIn) const SizedBox(width: AppTheme.gapSm),
              if (canCheckIn)
                Expanded(
                  child: TesGradientActionButton(
                    label: 'แผนที่',
                    gradientColors: AppGradients.mapNav,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    onPressed: widget.onOpenMap,
                  ),
                ),
            ],
          ),
          const SizedBox(height: AppTheme.gapSm),
        ],
        if (canCheckOut) ...[
          TesGradientActionButton(
            label: 'เสร็จสิ้น — เช็คเอาท์',
            subtitle: 'แจ้ง LINE ประเมิน',
            gradientColors: AppGradients.checkout,
            onPressed: () => unawaited(widget.onCheckOut()),
          ),
          const SizedBox(height: AppTheme.gapSm),
        ],
        Row(
          children: [
            if (!canCheckIn)
              Expanded(
                child: TesGradientActionButton(
                  label: 'แผนที่',
                  gradientColors: AppGradients.mapNav,
                  height: rowHeight,
                  labelFontSize: rowFont,
                  onPressed: widget.onOpenMap,
                ),
              ),
            if (!canCheckIn) const SizedBox(width: AppTheme.gapSm),
            Expanded(
              child: TesGradientActionButton(
                label: 'นำถังลง',
                subtitle: '${d.tankhos}/${d.qty} ถัง',
                gradientColors: AppGradients.unload,
                height: rowHeight,
                labelFontSize: rowFont,
                onPressed: widget.onUnload,
              ),
            ),
            const SizedBox(width: AppTheme.gapSm),
            Expanded(
              child: TesGradientActionButton(
                label: 'เก็บขน',
                subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
                gradientColors: AppGradients.factory,
                height: rowHeight,
                labelFontSize: rowFont,
                onPressed: widget.onCollect,
              ),
            ),
          ],
        ),
      ],
    );
  }
}
