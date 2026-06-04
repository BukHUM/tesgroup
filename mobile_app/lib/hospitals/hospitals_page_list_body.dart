import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_hospital_card.dart';
import 'package:flutterapp/hospitals/hospitals_hub_list_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';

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
    required this.onOpenFilteredList,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
  });

  final ScrollController scrollController;
  final Widget? statsPanel;
  final Widget? updateBanner;
  final bool isCollectionHub;
  final HospitalStatsFilter hubListFilter;
  final bool hubShowListLoadingShell;
  final bool hubShowListLoadingWhileStatsReady;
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
  final void Function(HospitalStatsFilter filter) onOpenFilteredList;
  final HospitalCardAction onStartDeparture;
  final HospitalCardAction onCheckIn;
  final HospitalCardAction onCheckOut;
  final HospitalCardAction onOpenMap;
  final HospitalCardAction onUnload;
  final HospitalCardAction onCollect;

  Widget _card(HospitalsModel d) {
    return HospitalsHospitalCard(
      model: d,
      bypassProximity: bypassProximity,
      onStartDeparture: onStartDeparture,
      onCheckIn: onCheckIn,
      onCheckOut: onCheckOut,
      onOpenMap: onOpenMap,
      onUnload: onUnload,
      onCollect: onCollect,
    );
  }

  List<HospitalsModel> get _scheduledItems =>
      visibleData.where((d) => d.isScheduledGroup).toList();

  List<HospitalsModel> get _todayItems =>
      visibleData.where((d) => d.listGroup == 'today').toList();

  List<Widget> _hubFilteredListChildren() {
    return HospitalsHubListUi.hubFilteredListChildren(
      filter: hubListFilter,
      items: visibleData,
      cardBuilder: _card,
    );
  }

  List<Widget> _groupedListChildren() {
    return HospitalsHubListUi.groupedListChildren(
      scheduled: _scheduledItems,
      today: _todayItems,
      showTodaySection: !isPendingBacklogScreen && !isScheduledDueScreen,
      cardBuilder: _card,
    );
  }

  Widget _collectionGatePanel() {
    return HospitalsHubListUi.collectionGatePanel(
      scheduledDueCount: gateScheduledDueCount,
      pendingBacklogCount: gatePendingBacklogCount,
      scheduledDueGateActive: scheduledDueGateActive,
      backlogGateActive: backlogGateActive,
      onOpenFilter: onOpenFilteredList,
    );
  }

  void _appendBlock(List<Widget> list, Widget block) {
    if (list.isNotEmpty) {
      list.add(const SizedBox(height: HospitalsHubListUi.blockGap));
    }
    list.add(block);
  }

  void _appendBlocks(List<Widget> list, List<Widget> blocks) {
    for (final block in blocks) {
      _appendBlock(list, block);
    }
  }

  @override
  Widget build(BuildContext context) {
    final children = <Widget>[];
    if (statsPanel != null) {
      children.add(statsPanel!);
    }
    if (updateBanner != null) {
      _appendBlock(children, updateBanner!);
    }

    if (hubShowsScheduledReminder) {
      _appendBlock(
        children,
        HospitalsHubListUi.scheduledDueReminderBanner(
          scheduledCount: gateScheduledDueCount,
        ),
      );
    }
    if (hubShowsBacklogReminder) {
      _appendBlock(
        children,
        HospitalsHubListUi.backlogReminderBanner(
          pendingCount: gatePendingBacklogCount,
        ),
      );
    }

    if (hubShowListLoadingShell || hubShowListLoadingWhileStatsReady) {
      _appendBlocks(children, HospitalsHubListUi.hubListLoadingShell(hubListFilter));
    } else if (!isCollectionHub && data.isEmpty && isRefreshing) {
      children.addAll([
        const SizedBox(height: 48),
        Center(
          child: Text(
            'กำลังโหลดรายการ…',
            style: AppTheme.prompt(color: AppTheme.gray600),
          ),
        ),
      ]);
    } else if (visibleData.isEmpty) {
      if (todayListBlocked) {
        _appendBlock(children, _collectionGatePanel());
      } else if (isCollectionHub) {
        _appendBlocks(children, _hubFilteredListChildren());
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
      if (todayListBlocked) {
        _appendBlock(children, _collectionGatePanel());
      } else if (isCollectionHub) {
        if (hubShowsBacklogGateHint) {
          _appendBlock(
            children,
            HospitalsHubListUi.collectionGateHintBanner(
              scheduledDueBlocked: scheduledDueGateActive,
              backlogBlocked: false,
            ),
          );
        }
        _appendBlocks(children, _hubFilteredListChildren());
      } else {
        _appendBlocks(children, _groupedListChildren());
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

    final enableScroll = !(data.isEmpty && isRefreshing);
    return ListView(
      controller: enableScroll ? scrollController : null,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(
        top: HospitalsHubListUi.belowHeaderGap,
        bottom: AppTheme.gapXl,
      ),
      children: children,
    );
  }
}
