import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_hospital_card.dart';
import 'package:flutterapp/hospitals/hospitals_hub_list_ui.dart';
import 'package:flutterapp/hospitals/hospitals_location_header.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// One row in the virtualized hospital list (header widget or hospital card).
class _HosListSlot {
  const _HosListSlot.widget(this.widget) : model = null;
  const _HosListSlot.card(this.model) : widget = null;

  final Widget? widget;
  final HospitalsModel? model;

  bool get isCard => model != null;
}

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
      key: ValueKey(
        'hos-card-${d.id}-$backlogSelectionMode-${selectedBacklogIds.contains(d.id)}',
      ),
      model: d,
      bypassProximity: bypassProximity,
      readOnlyMonitor: collectionReadOnlyMonitor && !backlogSelectionMode,
      allowFinishedReview:
          MobileAppPolicy.allowFinishedCollectionReview(userinfo),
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

  HospitalStatsFilter get _listSectionFilter =>
      isCollectionHub ? hubListFilter : (statsFilter ?? hubListFilter);

  void _appendWidget(
    List<_HosListSlot> slots,
    Widget block, {
    double? gapBefore,
  }) {
    if (slots.isNotEmpty) {
      slots.add(
        _HosListSlot.widget(SizedBox(height: gapBefore ?? HospitalsHubListUi.blockGap)),
      );
    }
    slots.add(_HosListSlot.widget(block));
  }

  void _appendWidgets(
    List<_HosListSlot> slots,
    List<Widget> blocks, {
    double? firstGap,
  }) {
    for (var i = 0; i < blocks.length; i++) {
      _appendWidget(
        slots,
        blocks[i],
        gapBefore: i == 0 ? firstGap : null,
      );
    }
  }

  void _appendHubFilteredSlots(List<_HosListSlot> slots, {double? firstGap}) {
    final widgets = HospitalsHubListUi.hubFilteredListHeaderWidgets(
      filter: hubListFilter,
      statsExpectedCount:
          hubStatsExpectedCount > 0 ? hubStatsExpectedCount : null,
      statsLoadedCount: hubStatsLoadedCount,
      selectionMode: backlogSelectionMode,
      selectedCount: selectedBacklogCount,
      allSelected: allBacklogSelected,
      onSelectAll: onSelectAllBacklog,
    );
    _appendWidgets(slots, widgets, firstGap: firstGap);
    if (visibleData.isEmpty) {
      _appendWidget(
        slots,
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
        ),
      );
      return;
    }
    for (final item in visibleData) {
      slots.add(_HosListSlot.card(item));
    }
  }

  void _appendGroupedSlots(List<_HosListSlot> slots, {double? firstGap}) {
    final scheduled = _scheduledItems;
    final today = _todayItems;
    var first = true;

    void addSectionHeader(Widget header) {
      _appendWidget(
        slots,
        header,
        gapBefore: first ? firstGap : HospitalsHubListUi.blockGap,
      );
      first = false;
    }

    if (scheduled.isNotEmpty) {
      addSectionHeader(
        HospitalsHubListUi.sectionHeader(
          'งานค้างทั้งหมด',
          icon: Icons.schedule,
          trailing: HospitalsHubListUi.selectAllTrailing(
            selectionMode: backlogSelectionMode,
            onSelectAll: onSelectAllBacklog,
            allSelected: allBacklogSelected,
            selectedCount: selectedBacklogCount,
          ),
          subtitle: HospitalsHubListUi.selectionSubtitle(
            selectionMode: backlogSelectionMode,
            selectedCount: selectedBacklogCount,
          ),
        ),
      );
      for (final item in scheduled) {
        slots.add(_HosListSlot.card(item));
      }
    }
    if (today.isNotEmpty && !isPendingBacklogScreen && !isScheduledDueScreen) {
      addSectionHeader(
        HospitalsHubListUi.sectionHeader(
          'รายการวันนี้',
          icon: Icons.today_outlined,
        ),
      );
      for (final item in today) {
        slots.add(_HosListSlot.card(item));
      }
    }
  }

  List<_HosListSlot> _buildSlots(BuildContext context) {
    final slots = <_HosListSlot>[];
    var hasUpdateBanner = false;
    if (locationHeader != null) {
      slots.add(_HosListSlot.widget(locationHeader!));
    }
    if (statsPanel != null) {
      _appendWidget(slots, statsPanel!);
    }
    if (updateBanner != null) {
      if (statsPanel != null) {
        slots.add(
          const _HosListSlot.widget(
            SizedBox(height: HospitalsHubListUi.statsToUpdatedGap),
          ),
        );
        slots.add(_HosListSlot.widget(updateBanner!));
      } else {
        _appendWidget(slots, updateBanner!);
      }
      hasUpdateBanner = true;
    }

    if (hubShowsScheduledReminder) {
      _appendWidget(
        slots,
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
        _appendWidget(
          slots,
          HospitalsHubListUi.departurePrerequisitesBanner(
            missingLabels: missing,
          ),
        );
        hasUpdateBanner = false;
      }
    }
    if (hubShowsBacklogReminder) {
      _appendWidget(
        slots,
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
      _appendWidgets(
        slots,
        HospitalsHubListUi.hubListLoadingShell(_listSectionFilter),
        firstGap: listFirstGap,
      );
    } else if (!isCollectionHub &&
        (data.isEmpty && isRefreshing || hubPrefetchingFilteredList)) {
      slots.add(const _HosListSlot.widget(SizedBox(height: 48)));
      slots.add(
        _HosListSlot.widget(
          Center(
            child: Text(
              'กำลังโหลดรายการ…',
              style: AppTheme.prompt(color: AppTheme.gray600),
            ),
          ),
        ),
      );
    } else if (visibleData.isEmpty && !hubPrefetchingFilteredList) {
      if (isCollectionHub) {
        _appendHubFilteredSlots(slots, firstGap: listFirstGap);
      } else {
        final filteredEmpty = data.isNotEmpty && statsFilter != null;
        slots.add(const _HosListSlot.widget(SizedBox(height: 48)));
        slots.add(
          _HosListSlot.widget(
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
          ),
        );
      }
    } else {
      if (isCollectionHub) {
        var gap = listFirstGap;
        if (hubShowsBacklogGateHint) {
          _appendWidget(
            slots,
            HospitalsHubListUi.collectionGateHintBanner(
              scheduledDueBlocked: scheduledDueGateActive,
              backlogBlocked: false,
            ),
            gapBefore: listFirstGap,
          );
          gap = HospitalsHubListUi.blockGap;
        }
        _appendHubFilteredSlots(
          slots,
          firstGap: hasUpdateBanner && !hubShowsBacklogGateHint
              ? HospitalsHubListUi.updatedToListGap
              : gap,
        );
      } else {
        _appendGroupedSlots(slots, firstGap: listFirstGap);
      }
      if (loadingMore) {
        slots.add(
          const _HosListSlot.widget(
            Padding(
              padding: EdgeInsets.all(AppTheme.gapMd),
              child: Center(
                child: SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(strokeWidth: 2),
                ),
              ),
            ),
          ),
        );
      }
    }

    if (slots.isEmpty) {
      slots.add(
        _HosListSlot.widget(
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
        ),
      );
    }

    return slots;
  }

  @override
  Widget build(BuildContext context) {
    final slots = _buildSlots(context);
    return ListView.builder(
      controller: scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(
        top: HospitalsHubListUi.belowHeaderGap,
        bottom: AppTheme.gapXl,
      ).copyWith(
        bottom: backlogSelectionMode ? 88 : AppTheme.gapXl,
      ),
      itemCount: slots.length,
      itemBuilder: (context, index) {
        final slot = slots[index];
        final model = slot.model;
        if (model != null) {
          return _card(model);
        }
        return slot.widget ?? const SizedBox.shrink();
      },
    );
  }
}
