import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_hospital_card.dart';
import 'package:flutterapp/hospitals/hospitals_hub_list_ui.dart';
import 'package:flutterapp/hospitals/hospitals_location_header.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Scrollable list body for [Hospitals] (stats panel + filtered rows).
class HospitalsPageListBody extends StatelessWidget {
  const HospitalsPageListBody({
    super.key,
    required this.scrollController,
    required this.statsPanel,
    required this.updateBanner,
    required this.isCollectionHub,
    required this.hubListFilter,
    required this.hubShowListLoadingShell,
    required this.hubShowListLoadingWhileStatsReady,
    required this.hubPrefetchingFilteredList,
    required this.hubStatsExpectedCount,
    required this.hubStatsLoadedCount,
    required this.data,
    required this.isRefreshing,
    required this.visibleData,
    required this.todayListBlocked,
    required this.networkFailed,
    required this.statsFilter,
    required this.gateScheduledDueCount,
    required this.gatePendingBacklogCount,
    required this.hubShowsBacklogGateHint,
    required this.hubShowsBacklogReminder,
    required this.hubShowsScheduledReminder,
    required this.backlogGateActive,
    required this.scheduledDueGateActive,
    required this.isPendingBacklogScreen,
    required this.isScheduledDueScreen,
    required this.loadingMore,
    required this.bypassProximity,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
    required this.onReprint,
    required this.activeDepartureTransactionId,
    this.backlogSelectionMode = false,
    this.selectedBacklogIds = const {},
    this.onBacklogSelectionChanged,
    this.onSelectAllBacklog,
    this.allBacklogSelected = false,
    this.selectedBacklogCount = 0,
    this.locationHeader,
    this.userLat,
    this.userLng,
    this.userinfo,
    this.collectionReadOnlyMonitor = false,
    this.onCancelStateChanged,
  });

  final ScrollController scrollController;
  final Widget? statsPanel;
  final Widget? updateBanner;
  final bool isCollectionHub;
  final HospitalStatsFilter hubListFilter;
  final bool hubShowListLoadingShell;
  final bool hubShowListLoadingWhileStatsReady;
  final bool hubPrefetchingFilteredList;
  final int hubStatsExpectedCount;
  final int hubStatsLoadedCount;
  final List<HospitalsModel> data;
  final bool isRefreshing;
  final List<HospitalsModel> visibleData;
  final bool todayListBlocked;
  final bool networkFailed;
  final HospitalStatsFilter? statsFilter;
  final int gateScheduledDueCount;
  final int gatePendingBacklogCount;
  final bool hubShowsBacklogGateHint;
  final bool hubShowsBacklogReminder;
  final bool hubShowsScheduledReminder;
  final bool backlogGateActive;
  final bool scheduledDueGateActive;
  final bool isPendingBacklogScreen;
  final bool isScheduledDueScreen;
  final bool loadingMore;
  final bool bypassProximity;
  final HospitalCardAction onStartDeparture;
  final HospitalCardAction onCheckIn;
  final HospitalCardAction onCheckOut;
  final HospitalCardAction onOpenMap;
  final HospitalCardAction onUnload;
  final HospitalCardAction onCollect;
  final HospitalCardAction onReprint;
  final String? activeDepartureTransactionId;
  final bool backlogSelectionMode;
  final Set<String> selectedBacklogIds;
  final void Function(HospitalsModel item, bool selected)? onBacklogSelectionChanged;
  final VoidCallback? onSelectAllBacklog;
  final bool allBacklogSelected;
  final int selectedBacklogCount;
  final HospitalsLocationHeader? locationHeader;
  final double? userLat;
  final double? userLng;
  final dynamic userinfo;
  final bool collectionReadOnlyMonitor;
  final VoidCallback? onCancelStateChanged;

  double? _distanceFor(HospitalsModel d) {
    final lat = userLat;
    final lng = userLng;
    if (lat == null || lng == null) {
      return null;
    }
    return hospitalDistanceKm(lat, lng, d);
  }

  Widget _card(HospitalsModel d) {
    return HospitalsHospitalCard(
      key: ValueKey('hos-card-${d.id}-$backlogSelectionMode-${selectedBacklogIds.contains(d.id)}'),
      model: d,
      bypassProximity: bypassProximity,
      readOnlyMonitor: collectionReadOnlyMonitor && !backlogSelectionMode,
      activeDepartureTransactionId: activeDepartureTransactionId,
      selectionMode: backlogSelectionMode,
      selected: selectedBacklogIds.contains(d.id),
      onSelectionChanged: onBacklogSelectionChanged == null
          ? null
          : (v) => onBacklogSelectionChanged!(d, v),
      onStartDeparture: onStartDeparture,
      onCheckIn: onCheckIn,
      onCheckOut: onCheckOut,
      onOpenMap: onOpenMap,
      onUnload: onUnload,
      onCollect: onCollect,
      onReprint: onReprint,
      onCancelStateChanged: onCancelStateChanged,
      distanceKm: _distanceFor(d),
    );
  }

  List<HospitalsModel> get _scheduledItems =>
      visibleData.where((d) => d.isScheduledGroup).toList();

  List<HospitalsModel> get _todayItems =>
      visibleData.where((d) => d.listGroup == 'today').toList();

  List<Widget> get _hubFilteredListChildren =>
      HospitalsHubListUi.hubFilteredListChildren(
        filter: hubListFilter,
        items: visibleData,
        cardBuilder: _card,
        statsExpectedCount: hubStatsExpectedCount > 0 ? hubStatsExpectedCount : null,
        statsLoadedCount: hubStatsLoadedCount,
        selectionMode: backlogSelectionMode,
        selectedCount: selectedBacklogCount,
        allSelected: allBacklogSelected,
        onSelectAll: onSelectAllBacklog,
      );

  List<Widget> get _groupedListChildren =>
      HospitalsHubListUi.groupedListChildren(
        scheduled: _scheduledItems,
        today: _todayItems,
        showTodaySection: !isPendingBacklogScreen && !isScheduledDueScreen,
        cardBuilder: _card,
        selectionMode: backlogSelectionMode,
        selectedCount: selectedBacklogCount,
        allSelected: allBacklogSelected,
        onSelectAll: onSelectAllBacklog,
      );

  void _appendBlock(List<Widget> list, Widget block, {double? gapBefore}) {
    if (list.isNotEmpty) {
      list.add(SizedBox(height: gapBefore ?? HospitalsHubListUi.blockGap));
    }
    list.add(block);
  }

  void _appendBlocks(
    List<Widget> list,
    List<Widget> blocks, {
    double? firstGap,
  }) {
    for (var i = 0; i < blocks.length; i++) {
      _appendBlock(
        list,
        blocks[i],
        gapBefore: i == 0 ? firstGap : null,
      );
    }
  }

  HospitalStatsFilter get _listSectionFilter =>
      isCollectionHub ? hubListFilter : (statsFilter ?? hubListFilter);

  @override
  Widget build(BuildContext context) {
    final children = <Widget>[];
    var hasUpdateBanner = false;
    if (locationHeader != null) {
      children.add(locationHeader!);
    }
    if (statsPanel != null) {
      _appendBlock(children, statsPanel!);
    }
    if (updateBanner != null) {
      if (statsPanel != null) {
        children.add(
          const SizedBox(height: HospitalsHubListUi.statsToUpdatedGap),
        );
        children.add(updateBanner!);
      } else {
        _appendBlock(children, updateBanner!);
      }
      hasUpdateBanner = true;
    }

    if (hubShowsScheduledReminder) {
      _appendBlock(
        children,
        HospitalsHubListUi.scheduledDueReminderBanner(
          scheduledCount: gateScheduledDueCount,
        ),
      );
      hasUpdateBanner = false;
    }
    if (!MobileAppPolicy.canStartDeparture(userinfo)) {
      final missing = MobileAppPolicy.departureMissingItems()
          .map((item) => item.label)
          .toList();
      if (missing.isNotEmpty) {
        _appendBlock(
          children,
          HospitalsHubListUi.departurePrerequisitesBanner(
            missingLabels: missing,
          ),
        );
        hasUpdateBanner = false;
      }
    }
    if (hubShowsBacklogReminder) {
      _appendBlock(
        children,
        HospitalsHubListUi.backlogReminderBanner(
          pendingCount: gatePendingBacklogCount,
        ),
      );
      hasUpdateBanner = false;
    }

    final listFirstGap = hasUpdateBanner
        ? HospitalsHubListUi.updatedToListGap
        : HospitalsHubListUi.blockGap;

    if (hubShowListLoadingShell ||
        hubShowListLoadingWhileStatsReady ||
        (isCollectionHub && hubPrefetchingFilteredList)) {
      _appendBlocks(
        children,
        HospitalsHubListUi.hubListLoadingShell(_listSectionFilter),
        firstGap: listFirstGap,
      );
    } else if (!isCollectionHub &&
        (data.isEmpty && isRefreshing || hubPrefetchingFilteredList)) {
      children.addAll([
        const SizedBox(height: 48),
        Center(
          child: Text(
            'กำลังโหลดรายการ…',
            style: AppTheme.prompt(color: AppTheme.gray600),
          ),
        ),
      ]);
    } else if (visibleData.isEmpty && !hubPrefetchingFilteredList) {
      if (isCollectionHub) {
        _appendBlocks(
          children,
          _hubFilteredListChildren,
          firstGap: listFirstGap,
        );
      } else {
        final filteredEmpty = data.isNotEmpty && statsFilter != null;
        children.addAll([
          const SizedBox(height: 48),
          Center(
            child: Text(
              networkFailed
                  ? 'ไม่สามารถโหลดรายการได้ — ลองออกเข้าระบบใหม่ หรืออัปเดต API ฝั่งเซิร์ฟเวอร์'
                  : filteredEmpty
                      ? 'ไม่มีรายการตามตัวกรองนี้'
                      : 'ไม่มีรายการ',
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 15,
                color: networkFailed ? AppTheme.error : AppTheme.gray600,
              ),
            ),
          ),
        ]);
      }
    } else {
      if (isCollectionHub) {
        if (hubShowsBacklogGateHint) {
          _appendBlock(
            children,
            HospitalsHubListUi.collectionGateHintBanner(
              scheduledDueBlocked: scheduledDueGateActive,
              backlogBlocked: false,
            ),
            gapBefore: listFirstGap,
          );
          hasUpdateBanner = false;
        }
        _appendBlocks(
          children,
          _hubFilteredListChildren,
          firstGap: hasUpdateBanner
              ? HospitalsHubListUi.updatedToListGap
              : HospitalsHubListUi.blockGap,
        );
      } else {
        _appendBlocks(
          children,
          _groupedListChildren,
          firstGap: listFirstGap,
        );
      }
      if (loadingMore) {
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

    if (children.isEmpty) {
      children.add(
        SizedBox(
          height: MediaQuery.sizeOf(context).height * 0.5,
          child: Center(
            child: isRefreshing
                ? const SizedBox(
                    width: 22,
                    height: 22,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : Text(
                    'ไม่มีรายการ',
                    style: AppTheme.prompt(color: AppTheme.gray600),
                  ),
          ),
        ),
      );
    }

    return ListView(
      controller: scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(
        top: HospitalsHubListUi.belowHeaderGap,
        bottom: AppTheme.gapXl,
      ).copyWith(
        bottom: backlogSelectionMode ? 88 : AppTheme.gapXl,
      ),
      children: children,
    );
  }
}
