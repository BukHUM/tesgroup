import 'package:flutter/material.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/collection/collection_cancel_ops_list_page.dart';
import 'package:flutterapp/factory_visit/factory_visit_list_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/home_collection_stats_grid.dart';
import 'package:flutterapp/widgets/home_collection_stats_loader.dart';

/// Home KPI for factory operations — pending approvals queue.
class HomeFactoryOpsStatsPanel extends StatefulWidget {
  const HomeFactoryOpsStatsPanel({
    super.key,
    this.userinfo,
    this.refreshToken = 0,
  });

  final dynamic userinfo;
  final int refreshToken;

  @override
  State<HomeFactoryOpsStatsPanel> createState() =>
      _HomeFactoryOpsStatsPanelState();
}

class _HomeFactoryOpsStatsPanelState extends State<HomeFactoryOpsStatsPanel> {
  HomeCollectionStatsSnapshot? _snap;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(HomeFactoryOpsStatsPanel oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.refreshToken != oldWidget.refreshToken &&
        widget.refreshToken > 0) {
      _load(forceRefresh: true);
    }
  }

  Future<void> _load({bool forceRefresh = false}) async {
    if (!forceRefresh) {
      final cached = await loadHomeCollectionStatsCache(widget.userinfo);
      if (mounted && cached != null) {
        setState(() {
          _snap = cached;
          _loading = false;
        });
      }
    }
    if (!mounted) return;
    final fresh = await fetchHomeCollectionStatsFromServer(
      context,
      widget.userinfo,
      forceRefresh: forceRefresh,
    );
    if (!mounted) return;
    setState(() {
      if (fresh != null) {
        _snap = fresh;
      }
      _loading = false;
    });
  }

  void _openFactoryVisitList() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => const FactoryVisitListPage(),
      ),
    );
  }

  void _openCancelQueue() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => const CollectionCancelOpsListPage(),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final snap = _snap;
    final visits = snap?.pendingFactoryApprovalVisits ?? 0;
    final txs = snap?.pendingFactoryApprovalTransactions ?? 0;
    final approved = snap?.factoryApprovedVisitsToday ?? 0;
    final cancels = snap?.pendingCollectionCancelRequests ?? 0;

    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Material(
        color: Colors.white,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Container(
          padding: const EdgeInsets.fromLTRB(8, 10, 8, 10),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: AppTheme.gray200),
            boxShadow: AppTheme.cardShadow,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(4, 0, 4, 8),
                child: Text(
                  'ฝ่ายปฏิบัติการโรง — คิวอนุมัติ',
                  style: AppTheme.prompt(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.gray800,
                  ),
                ),
              ),
              LayoutBuilder(
                builder: (context, constraints) {
                  final cellW =
                      (constraints.maxWidth - HomeCollectionStatsGrid.gridGap) /
                          2;
                  final aspectRatio = cellW / HomeCollectionStatsGrid.cellHeight;
                  return GridView.count(
                    crossAxisCount: 2,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    padding: EdgeInsets.zero,
                    mainAxisSpacing: HomeCollectionStatsGrid.gridGap,
                    crossAxisSpacing: HomeCollectionStatsGrid.gridGap,
                    childAspectRatio: aspectRatio,
                    children: [
                      _cell(
                        label: 'รอบรออนุมัติ',
                        value: visits,
                        onTap: _openFactoryVisitList,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFFFFCC80),
                          border: AppTheme.warningDark,
                          valueColor: AppTheme.warningDark,
                        ),
                      ),
                      _cell(
                        label: 'รายการรออนุมัติ',
                        value: txs,
                        onTap: _openFactoryVisitList,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFFEF9A9A),
                          border: Color(0xFFC62828),
                          valueColor: Color(0xFFB71C1C),
                        ),
                      ),
                      _cell(
                        label: 'ขอยกเลิกเก็บขน',
                        value: cancels,
                        onTap: _openCancelQueue,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFFFFCCBC),
                          border: Color(0xFFE64A19),
                          valueColor: Color(0xFFBF360C),
                        ),
                      ),
                      _cell(
                        label: 'อนุมัติแล้ว',
                        subtitle: 'วันนี้',
                        value: approved,
                        onTap: _openFactoryVisitList,
                        style: const HomeCollectionStatCellStyle(
                          background: Color(0xFFC5E1A5),
                          border: AppTheme.successDark,
                          valueColor: AppTheme.successDark,
                        ),
                      ),
                    ],
                  );
                },
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _cell({
    required String label,
    String subtitle = '',
    required int value,
    required HomeCollectionStatCellStyle style,
    required VoidCallback onTap,
  }) {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        child: Ink(
          decoration: BoxDecoration(
            color: style.background,
            borderRadius: BorderRadius.circular(AppTheme.radiusSm),
            border: Border.all(color: style.border, width: 1.5),
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 6),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                SizedBox(
                  height: 24,
                  child: Center(
                    child: _loading && _snap == null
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
