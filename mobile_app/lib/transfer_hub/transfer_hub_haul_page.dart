import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_api.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_trip_page.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_actions.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_card.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_format.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// รายการส่งต่อโรงกำจัด — เที่ยวส่งต่อของคนขับ (ออกเดินทาง → ส่งมอบโรงกำจัดปลายทาง)
class TransferHubHaulPage extends StatefulWidget {
  const TransferHubHaulPage({super.key});

  @override
  State<TransferHubHaulPage> createState() => _TransferHubHaulPageState();
}

class _TransferHubHaulPageState extends State<TransferHubHaulPage> {
  final TransferHubApi _api = TransferHubApi();
  final TransferTripActions _actions = TransferTripActions();
  bool _loading = true;
  bool _busy = false;
  String _error = '';
  List<Map<String, dynamic>> _items = <Map<String, dynamic>>[];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = '';
    });
    try {
      final result = await _api.listShipments();
      if (!mounted) return;
      setState(() {
        _items = result.items;
        if (!result.ok) {
          _error = result.message;
        }
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'โหลดรายการส่งต่อไม่สำเร็จ');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _run(
    Map<String, dynamic> trip,
    TransferTripAction action,
  ) async {
    setState(() => _busy = true);
    try {
      final bool changed;
      if (action == TransferTripAction.depart) {
        changed = await _actions.depart(context, trip);
      } else {
        changed = await _actions.handover(context, trip);
      }
      if (changed && mounted) await _load();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _open(Map<String, dynamic> trip) async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => TransferHubTripPage(
          shipmentId: TransferTripActions.shipmentId(trip),
          initial: trip,
        ),
      ),
    );
    if (mounted) await _load();
  }

  @override
  Widget build(BuildContext context) {
    final active = _items.where(tripNeedsDriverAction).toList();
    final awaiting = _items.where(tripAwaitingFactoryApproval).toList();
    final finished = _items.where(tripIsFinished).toList();

    return TesScreenScaffold(
      title: 'รายการส่งต่อโรงกำจัด',
      onRefresh: _busy ? null : _load,
      body: _loading
          ? const TesScrollableForRefresh(
              child: InlineLoadingBanner(message: 'กำลังโหลด…'),
            )
          : _error.isNotEmpty && _items.isEmpty
          ? TesScrollableForRefresh(
              child: Center(
                child: Padding(
                  padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                  child: Text(
                    _error,
                    textAlign: TextAlign.center,
                    style: AppTheme.prompt(color: AppTheme.error),
                  ),
                ),
              ),
            )
          : _items.isEmpty
          ? TesScrollableForRefresh(
              child: Center(
                child: Padding(
                  padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                  child: Text(
                    'ยังไม่มีรายการส่งต่อโรงกำจัด',
                    style: AppTheme.prompt(
                      fontSize: 14,
                      color: AppHomeColors.ink500,
                    ),
                  ),
                ),
              ),
            )
          : ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(AppTheme.screenPaddingH),
              children: [
                _heading(
                  'ต้องดำเนินการ ${active.length} รายการ',
                  AppHomeColors.logoGreen,
                ),
                if (active.isEmpty)
                  Padding(
                    padding: const EdgeInsets.only(
                      left: 4,
                      bottom: AppTheme.gapLg,
                    ),
                    child: Text(
                      'ไม่มีรายการที่ต้องส่งมอบในตอนนี้',
                      style: AppTheme.prompt(
                        fontSize: 13,
                        color: AppHomeColors.ink500,
                      ),
                    ),
                  ),
                for (final trip in active) ...[
                  TransferTripCard(
                    trip: trip,
                    busy: _busy,
                    onOpen: () => _open(trip),
                    onAction: (action) => _run(trip, action),
                  ),
                  const SizedBox(height: AppTheme.gapLg),
                ],
                if (awaiting.isNotEmpty) ...[
                  const SizedBox(height: AppTheme.gapMd),
                  _heading(
                    'รอโรงกำจัดอนุมัติ ${awaiting.length} รายการ',
                    AppHomeColors.warningText,
                  ),
                  for (final trip in awaiting) ...[
                    TransferTripCard(
                      trip: trip,
                      onOpen: () => _open(trip),
                      onAction: (_) {},
                    ),
                    const SizedBox(height: AppTheme.gapLg),
                  ],
                ],
                if (finished.isNotEmpty) ...[
                  const SizedBox(height: AppTheme.gapMd),
                  _heading(
                    'ส่งมอบแล้ว ${finished.length} รายการ',
                    AppHomeColors.ink300,
                  ),
                  for (final trip in finished) ...[
                    TransferTripCard(
                      trip: trip,
                      onOpen: () => _open(trip),
                      onAction: (_) {},
                    ),
                    const SizedBox(height: AppTheme.gapLg),
                  ],
                ],
              ],
            ),
    );
  }

  Widget _heading(String text, Color accent) {
    return Padding(
      padding: const EdgeInsets.only(left: 4, bottom: AppTheme.gapLg),
      child: Row(
        children: [
          Container(
            width: 4,
            height: 16,
            decoration: BoxDecoration(
              color: accent,
              borderRadius: BorderRadius.circular(2),
            ),
          ),
          const SizedBox(width: AppTheme.gapMd),
          Text(
            text,
            style: AppTheme.prompt(
              fontSize: 15,
              fontWeight: FontWeight.w600,
              color: AppHomeColors.ink900,
            ),
          ),
        ],
      ),
    );
  }
}
