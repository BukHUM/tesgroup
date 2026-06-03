import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/hospitals/hospital_list_derived_stats.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';
import 'package:flutterapp/utils/services.dart';

/// การ์ดสถิติเก็บขน — แสดงบนหน้ารวมรายการเก็บขนมูลฝอย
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
  });

  final dynamic userinfo;
  final List<HospitalsModel> listItems;
  final String serverToday;
  /// รายการ hub โหลดแล้ว (แม้ว่าง) — แสดงตัวเลขจาก list ทันที ไม่รอ API สถิติ
  final bool listReady;
  final HospitalStatsFilter? selectedFilter;
  final ValueChanged<HospitalStatsFilter>? onFilterSelected;
  final HubTodayStats? todayStats;

  @override
  HomeCollectionStatsPanelState createState() =>
      HomeCollectionStatsPanelState();
}

class HomeCollectionStatsPanelState extends State<HomeCollectionStatsPanel> {
  static const double _gridGap = 6;
  static const double _cellHeight = 78;
  static const double _statusLineHeight = 20;

  int _total = 0;
  int _completed = 0;
  int _inProgress = 0;
  int _remaining = 0;
  int _scheduledDue = 0;
  int _pendingBacklog = 0;
  int _pinnedCompletedToday = 0;
  bool _initialLoading = true;
  bool _error = false;
  bool _refreshing = false;
  bool _statsApiRequested = false;

  bool get _showSpinner =>
      _initialLoading && !widget.listReady && widget.todayStats == null;

  /// หน้ารวมรายการ hub — ใช้ today_stats จาก hos เท่านั้น ไม่ดึง HomeStatsCache
  bool get _isEmbeddedHub => widget.onFilterSelected != null;

  @override
  void initState() {
    super.initState();
    if (widget.listReady || widget.todayStats != null) {
      _applyDerivedFromList();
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
    final statsArrived = widget.todayStats != null &&
        widget.todayStats != oldWidget.todayStats;
    final listChanged = widget.listReady &&
        (widget.listItems != oldWidget.listItems ||
            widget.serverToday != oldWidget.serverToday ||
            !oldWidget.listReady);
    if (statsArrived) {
      _applyDerivedFromList();
      if (mounted) {
        setState(() {
          _initialLoading = false;
          _error = false;
        });
      }
    } else if (listChanged) {
      _applyDerivedFromList();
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

  void _absorbApiTodayStats(HubTodayStats? stats) {
    if (stats == null) return;
    if (stats.completed > _pinnedCompletedToday) {
      _pinnedCompletedToday = stats.completed;
    }
  }

  /// ตัวเลขจาก API ทันที (ไม่รอ list) — ให้ทุกกล่องขึ้นพร้อมกัน
  void _applyTodayStatsFromApi(HubTodayStats stats) {
    _total = stats.total > 0
        ? stats.total
        : stats.completed + stats.inProgress + stats.remaining;
    _completed = stats.completed;
    _inProgress = stats.inProgress;
    _remaining = stats.remaining;
    _scheduledDue = stats.scheduledDue;
    _pendingBacklog = stats.pendingBacklog;
    _pinnedCompletedToday = stats.completed;
  }

  void _applyDerivedFromList() {
    final api = widget.todayStats;
    if (widget.listItems.isEmpty && api != null) {
      _applyTodayStatsFromApi(api);
      return;
    }

    _absorbApiTodayStats(api);
    final derived = deriveHospitalCollectionStats(
      widget.listItems,
      widget.serverToday,
    );
    final merged = mergeTodayHubStats(
      fromList: derived,
      apiCompletedToday: _pinnedCompletedToday,
    );
    _completed = merged.completed;
    _inProgress = merged.inProgress;
    _remaining = merged.remaining;
    _total = merged.total;
    _scheduledDue = merged.scheduledDue;
    _pendingBacklog = merged.pendingBacklog;

    if (api != null) {
      if (api.scheduledDue > _scheduledDue) {
        _scheduledDue = api.scheduledDue;
      }
      if (api.pendingBacklog > _pendingBacklog) {
        _pendingBacklog = api.pendingBacklog;
      }
    }
  }

  Future<void> refreshStats() => _fetchStats();

  String get _cacheUserKey {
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

  void _applySnapshot(HomeCollectionStatsSnapshot snap) {
    if (snap.completed > _pinnedCompletedToday) {
      _pinnedCompletedToday = snap.completed;
    }
    _applyDerivedFromList();
  }

  Future<void> _loadFromCache() async {
    if (_isEmbeddedHub) return;
    try {
      final cached = await HomeStatsCache.instance.load(
        userKey: _cacheUserKey,
        expectedUserId: _loggedInUserId,
      );
      if (cached == null || !mounted) return;
      setState(() {
        _applySnapshot(cached);
        _initialLoading = false;
        _error = false;
        _refreshing = false;
      });
    } catch (e) {
      debugPrint('HomeCollectionStatsPanel cache: $e');
    }
  }

  Future<void> _fetchStats() async {
    if (_isEmbeddedHub && widget.todayStats != null) {
      return;
    }
    final hadStats = !_showSpinner;
    if (mounted && hadStats) {
      setState(() => _refreshing = true);
    }

    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/gethomecollectionstats';
    HomeCollectionStatsSnapshot? cached;
    try {
      if (!_isEmbeddedHub) {
        cached = await HomeStatsCache.instance.load(
          userKey: _cacheUserKey,
          expectedUserId: _loggedInUserId,
        );
        if (cached != null && mounted && !hadStats) {
          setState(() {
            _applySnapshot(cached!);
            _initialLoading = false;
            _error = false;
          });
        }
      }

      final value = await sv.getData(null, context, null);
      if (!mounted) return;
      final sc = value['statusCode'];
      final ok = sc == 200 || sc == '200';
      if (!ok) {
        setState(() {
          _initialLoading = false;
          _error = !hadStats && cached == null;
          _refreshing = false;
        });
        return;
      }
      final res = MapHTTP.fromJson(value as Map<String, dynamic>);
      if (res.statusCode != '200' || res.body.fnsuccess != 'true') {
        setState(() {
          _initialLoading = false;
          _error = !hadStats && cached == null;
          _refreshing = false;
        });
        return;
      }
      final data = res.body.data;
      if (data is! List || data.isEmpty || data.first is! Map) {
        setState(() {
          _initialLoading = false;
          _error = !hadStats && cached == null;
          _refreshing = false;
        });
        return;
      }
      final m = Map<dynamic, dynamic>.from(data.first as Map);
      final inProg = _readInt(m, 'in_progress') ?? 0;
      final pending = _readInt(m, 'pending') ?? 0;
      final remain =
          _readInt(m, 'remaining') ?? (pending - inProg).clamp(0, pending);
      final apiUserId = _readInt(m, 'user_id') ?? 0;
      final scoped = m['scoped'] == true || m['scoped']?.toString() == 'true';
      final profileSuper = MobileSuperUser.isActive(widget.userinfo);
      final superStats = profileSuper ||
          m['mobile_super_user'] == true ||
          m['mobile_super_user']?.toString() == '1';
      final loginId = _loggedInUserId;
      final snap = HomeCollectionStatsSnapshot(
        statDate: m['stat_date']?.toString() ?? '',
        userId: apiUserId > 0 ? apiUserId : loginId,
        isMobileSuperUser: superStats,
        isEmployeeScoped: !superStats && (scoped || apiUserId > 0),
        total: _readInt(m, 'total') ?? 0,
        completed: _readInt(m, 'completed') ?? 0,
        inProgress: inProg,
        remaining: remain,
        overdue: _readInt(m, 'overdue') ?? 0,
        scheduledDue: _readInt(m, 'scheduled_due') ?? 0,
        pendingBacklog: _readInt(m, 'pending_backlog') ?? 0,
        updatedAt: DateTime.now(),
      );
      if (!_isEmbeddedHub) {
        await HomeStatsCache.instance.save(snap, userKey: _cacheUserKey);
      }
      if (!mounted) return;
      setState(() {
        _applySnapshot(snap);
        _applyDerivedFromList();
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

  int? _readInt(Map<dynamic, dynamic> m, String key) {
    return int.tryParse(m[key]?.toString() ?? '');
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
              homeScheduledDueCount: _scheduledDue,
              homePendingBacklogCount: _pendingBacklog,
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
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: Opacity(
        opacity: _refreshing ? 0.72 : 1,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Material(
              color: Colors.white,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              child: Container(
                padding: const EdgeInsets.fromLTRB(8, 10, 8, 10),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                  border: Border.all(color: AppTheme.gray200),
                  boxShadow: AppTheme.cardShadow,
                ),
                child: LayoutBuilder(
                  builder: (context, constraints) {
                    final innerW = constraints.maxWidth;
                    final cellW = (innerW - _gridGap * 2) / 3;
                    final aspectRatio = cellW / _cellHeight;
                    return GridView.count(
                      crossAxisCount: 3,
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      padding: EdgeInsets.zero,
                      mainAxisSpacing: _gridGap,
                      crossAxisSpacing: _gridGap,
                      childAspectRatio: aspectRatio,
                      children: [
                        _statCell(
                          label: 'ทั้งหมด',
                          subtitle: 'วันนี้',
                          value: _total,
                          filter: HospitalStatsFilter.allToday,
                          style: _StatCellStyle(
                            background: AppTheme.primary200,
                            border: AppTheme.primary700,
                            valueColor: AppTheme.primary800,
                          ),
                          onTap: () =>
                              _openFilter(HospitalStatsFilter.allToday),
                        ),
                        _statCell(
                          label: 'เสร็จสิ้น',
                          value: _completed,
                          filter: HospitalStatsFilter.completed,
                          style: _StatCellStyle(
                            background: const Color(0xFFC5E1A5),
                            border: AppTheme.successDark,
                            valueColor: AppTheme.successDark,
                          ),
                          onTap: () =>
                              _openFilter(HospitalStatsFilter.completed),
                        ),
                        _statCell(
                          label: 'กำลังดำเนินการ',
                          value: _inProgress,
                          filter: HospitalStatsFilter.inProgress,
                          style: _StatCellStyle(
                            background: const Color(0xFFFFCC80),
                            border: AppTheme.warningDark,
                            valueColor: AppTheme.warningDark,
                          ),
                          onTap: () =>
                              _openFilter(HospitalStatsFilter.inProgress),
                        ),
                        _statCell(
                          label: 'คงเหลือ',
                          value: _remaining,
                          filter: HospitalStatsFilter.remaining,
                          style: _StatCellStyle(
                            background: const Color(0xFF90CAF9),
                            border: AppTheme.primary800,
                            valueColor: AppTheme.primary800,
                          ),
                          onTap: () =>
                              _openFilter(HospitalStatsFilter.remaining),
                        ),
                        _statCell(
                          label: 'ต้องเข้าตามกำหนด',
                          value: _scheduledDue,
                          filter: HospitalStatsFilter.scheduledDue,
                          style: _StatCellStyle(
                            background: const Color(0xFFEF9A9A),
                            border: const Color(0xFFC62828),
                            valueColor: const Color(0xFFB71C1C),
                          ),
                          onTap: () =>
                              _openFilter(HospitalStatsFilter.scheduledDue),
                        ),
                        _statCell(
                          label: 'เก็บขนค้าง',
                          subtitle: 'ย้อนหลัง',
                          value: _pendingBacklog,
                          filter: HospitalStatsFilter.pendingBacklog,
                          style: _StatCellStyle(
                            background: const Color(0xFF9FA8DA),
                            border: const Color(0xFF3949AB),
                            valueColor: const Color(0xFF283593),
                          ),
                          onTap: () => _openFilter(
                            HospitalStatsFilter.pendingBacklog,
                          ),
                        ),
                      ],
                    );
                  },
                ),
              ),
            ),
            SizedBox(
              height: _statusLineHeight,
              child: Align(
                alignment: Alignment.centerLeft,
                child: _error && !_showSpinner && _total == 0
                    ? Text(
                        'ไม่สามารถโหลดสถิติได้ — ดึงลงเพื่อลองใหม่',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.prompt(
                          fontSize: 11,
                          color: AppTheme.error,
                        ),
                      )
                    : const SizedBox.shrink(),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _statCell({
    required String label,
    String subtitle = '',
    required int value,
    required HospitalStatsFilter filter,
    required _StatCellStyle style,
    required VoidCallback onTap,
  }) {
    final selected = widget.selectedFilter == filter;
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        child: Ink(
          width: double.infinity,
          height: double.infinity,
          decoration: BoxDecoration(
            color: style.background,
            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
            border: Border.all(
              color: style.border,
              width: selected ? 3 : 1.5,
            ),
            boxShadow: [
              BoxShadow(
                color: style.border.withValues(alpha: 0.12),
                blurRadius: 2,
                offset: const Offset(0, 1),
              ),
            ],
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 6),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                SizedBox(
                  height: 24,
                  child: Center(
                    child: _showSpinner
                        ? SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: style.valueColor,
                            ),
                          )
                        : Text(
                            '$value',
                            style: AppTheme.prompt(
                              fontSize: 20,
                              fontWeight: FontWeight.w800,
                              color: style.valueColor,
                              height: 1,
                            ),
                          ),
                  ),
                ),
                SizedBox(
                  height: 12,
                  child: Center(
                    child: Text(
                      subtitle.isEmpty ? '\u00A0' : subtitle,
                      textAlign: TextAlign.center,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 9,
                        fontWeight: FontWeight.w600,
                        color: style.valueColor.withValues(alpha: 0.85),
                        height: 1.1,
                      ),
                    ),
                  ),
                ),
                Expanded(
                  child: Center(
                    child: Text(
                      label,
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray800,
                        height: 1.15,
                      ),
                    ),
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

class _StatCellStyle {
  const _StatCellStyle({
    required this.background,
    required this.border,
    required this.valueColor,
  });

  final Color background;
  final Color border;
  final Color valueColor;
}
