import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/home_collection_stats_display.dart';
import 'package:flutterapp/widgets/home_collection_stats_grid.dart';
import 'package:flutterapp/widgets/home_collection_stats_loader.dart';

/// การ์ดสถิติเก็บขน — แสดงบนหน้ารายการเก็บขน
class HomeCollectionStatsPanel extends StatefulWidget {
  const HomeCollectionStatsPanel({
    super.key,
    required this.userinfo,
    this.listItems = const [],
    this.serverToday = '',
    this.listReady = false,
    this.selectedFilter,
    this.onFilterSelected,
    this.todayStats,
    this.refreshToken = 0,
  });

  final dynamic userinfo;
  final List<HospitalsModel> listItems;
  final String serverToday;
  final bool listReady;
  final HospitalStatsFilter? selectedFilter;
  final ValueChanged<HospitalStatsFilter>? onFilterSelected;
  final HubTodayStats? todayStats;
  /// เพิ่มเมื่อ pull-to-refresh หน้า Home เพื่อบังคับดึงสถิติใหม่
  final int refreshToken;

  @override
  HomeCollectionStatsPanelState createState() =>
      HomeCollectionStatsPanelState();
}

class HomeCollectionStatsPanelState extends State<HomeCollectionStatsPanel> {
  final HomeCollectionStatsDisplay _display = HomeCollectionStatsDisplay();

  bool _initialLoading = true;
  bool _error = false;
  bool _refreshing = false;
  bool _statsApiRequested = false;

  bool get _showSpinner =>
      _initialLoading && !widget.listReady && widget.todayStats == null;

  /// หน้ารวมรายการ hub — ใช้ today_stats จาก hos เท่านั้น ไม่ดึง HomeStatsCache
  bool get _isEmbeddedHub => widget.onFilterSelected != null;

  void _syncDisplayFromWidget() {
    _display.applyFromListAndApi(
      listItems: widget.listItems,
      serverToday: widget.serverToday,
      todayStats: widget.todayStats,
      // หน้ารายการโหลดจบแล้วยังว่าง — อย่าโชว์เลขจากการ์ดที่ไม่มีแถวให้กด
      emptyListUsesApi: !(_isEmbeddedHub && widget.listReady),
    );
  }

  @override
  void initState() {
    super.initState();
    if (widget.listReady || widget.todayStats != null) {
      _syncDisplayFromWidget();
      _initialLoading = false;
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      if (_isEmbeddedHub) {
        return;
      }
      unawaited(_loadFromCache());
      if (widget.todayStats == null) {
        unawaited(refreshStats());
      }
    });
  }

  @override
  void didUpdateWidget(HomeCollectionStatsPanel oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.refreshToken != oldWidget.refreshToken &&
        widget.refreshToken > 0) {
      unawaited(refreshStats(forceRefresh: true));
    }
    final statsArrived = widget.todayStats != null &&
        widget.todayStats != oldWidget.todayStats;
    final listChanged = widget.listReady &&
        (widget.listItems != oldWidget.listItems ||
            widget.serverToday != oldWidget.serverToday ||
            !oldWidget.listReady);
    if (statsArrived || listChanged) {
      _syncDisplayFromWidget();
      if (mounted) {
        setState(() {
          _initialLoading = false;
          _error = false;
        });
      }
    }
    if (!_isEmbeddedHub &&
        widget.todayStats == null &&
        (statsArrived || listChanged)) {
      _scheduleStatsApiOnce();
    }
  }

  void _scheduleStatsApiOnce() {
    if (_isEmbeddedHub || _statsApiRequested) return;
    _statsApiRequested = true;
    unawaited(refreshStats());
  }

  Future<void> refreshStats({bool forceRefresh = false}) =>
      _fetchStats(forceRefresh: forceRefresh);

  Future<void> _loadFromCache() async {
    if (_isEmbeddedHub) return;
    try {
      final cached = await loadHomeCollectionStatsCache(widget.userinfo);
      if (cached == null || !mounted) return;
      setState(() {
        _display.applySnapshotThenList(
          snap: cached,
          listItems: widget.listItems,
          serverToday: widget.serverToday,
          todayStats: widget.todayStats,
        );
        _initialLoading = false;
        _error = false;
        _refreshing = false;
      });
    } catch (e) {
      debugPrint('HomeCollectionStatsPanel cache: $e');
    }
  }

  Future<void> _fetchStats({bool forceRefresh = false}) async {
    // หน้ารายการเก็บขน — สถิติมาจาก today_stats ของ hos เป็นหลัก
    // ถ้า force refresh ให้ดึง gethomecollectionstats เพิ่มเพื่อไม่ติด cache
    if (_isEmbeddedHub && !forceRefresh) {
      if (widget.todayStats != null || widget.listReady) {
        _syncDisplayFromWidget();
        if (mounted) {
          setState(() {
            _initialLoading = false;
            _error = false;
            _refreshing = false;
          });
        }
      }
      return;
    }

    final hadStats = !_showSpinner;
    if (mounted && hadStats) {
      setState(() => _refreshing = true);
    }

    HomeCollectionStatsSnapshot? cached;
    try {
      if (!forceRefresh) {
        cached = await loadHomeCollectionStatsCache(widget.userinfo);
        if (cached != null && mounted && !hadStats) {
          setState(() {
            _display.applySnapshotThenList(
              snap: cached!,
              listItems: widget.listItems,
              serverToday: widget.serverToday,
              todayStats: widget.todayStats,
            );
            _initialLoading = false;
            _error = false;
          });
        }
      }

      final snap = await fetchHomeCollectionStatsFromServer(
        context,
        widget.userinfo,
        persistCache: true,
        forceRefresh: forceRefresh,
      );
      if (!mounted) return;
      if (snap == null) {
        setState(() {
          _initialLoading = false;
          _error = !hadStats && cached == null;
          _refreshing = false;
        });
        return;
      }
      setState(() {
        _display.applySnapshotThenList(
          snap: snap,
          listItems: widget.listItems,
          serverToday: widget.serverToday,
          todayStats: forceRefresh ? null : widget.todayStats,
        );
        _initialLoading = false;
        _error = false;
        _refreshing = false;
      });
    } catch (e, st) {
      debugPrint('HomeCollectionStatsPanel fetch: $e\n$st');
      if (!mounted) return;
      setState(() {
        _initialLoading = false;
        _error = !hadStats && cached == null;
        _refreshing = false;
      });
    }
  }

  void _openFilter(HospitalStatsFilter filter) {
    if (widget.onFilterSelected != null) {
      widget.onFilterSelected!(filter);
      return;
    }
    Navigator.of(context)
        .push(
          MaterialPageRoute<void>(
            builder: (ctx) => Hospitals(
              userinfo: widget.userinfo,
              statsFilter: filter,
              homeScheduledDueCount: _display.scheduledDue,
              homePendingBacklogCount: _display.pendingBacklog,
              homeInProgressCount: _display.inProgress,
            ),
          ),
        )
        .then((_) {
          if (mounted) {
            unawaited(refreshStats());
          }
        });
  }

  @override
  Widget build(BuildContext context) {
    return Opacity(
      opacity: _refreshing ? 0.72 : 1,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          HomeCollectionStatsGrid(
            total: _display.total,
            completed: _display.completed,
            inProgress: _display.inProgress,
            remaining: _display.remaining,
            scheduledDue: _display.scheduledDue,
            pendingBacklog: _display.pendingBacklog,
            showSpinner: _showSpinner,
            selectedFilter: widget.selectedFilter,
            onFilterTap: _openFilter,
          ),
          if (_error && !_showSpinner && _display.total == 0)
            Padding(
              padding: const EdgeInsets.fromLTRB(
                AppTheme.screenPaddingH,
                AppTheme.gapSm,
                AppTheme.screenPaddingH,
                0,
              ),
              child: Text(
                'ไม่สามารถโหลดสถิติได้ — ดึงลงเพื่อลองใหม่',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 11,
                  color: AppTheme.error,
                ),
              ),
            ),
        ],
      ),
    );
  }
}
