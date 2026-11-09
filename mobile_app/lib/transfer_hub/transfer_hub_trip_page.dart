import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_api.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_actions.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_card.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_format.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// รายละเอียดเที่ยวส่งต่อ: ปลายทาง รถ ทีมงาน รายการที่ขนไป น้ำหนัก และความคืบหน้า
/// ปุ่มด้านบนเป็นขั้นตอนถัดไป (ออกเดินทาง / ส่งมอบโรงกำจัด)
class TransferHubTripPage extends StatefulWidget {
  const TransferHubTripPage({
    super.key,
    required this.shipmentId,
    this.initial,
  });

  final int shipmentId;

  /// ข้อมูลจากรายการ — แสดงทันทีระหว่างโหลดรายละเอียด
  final Map<String, dynamic>? initial;

  @override
  State<TransferHubTripPage> createState() => _TransferHubTripPageState();
}

class _TransferHubTripPageState extends State<TransferHubTripPage> {
  final TransferHubApi _api = TransferHubApi();
  final TransferTripActions _actions = TransferTripActions();
  Map<String, dynamic>? _trip;
  bool _loading = true;
  bool _busy = false;
  String _error = '';

  @override
  void initState() {
    super.initState();
    _trip = widget.initial;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _trip == null;
      _error = '';
    });
    try {
      final result = await _api.showShipment(widget.shipmentId);
      if (!mounted) return;
      setState(() {
        if (result.ok) {
          _trip = result.trip;
        } else if (_trip == null) {
          _error = result.message;
        }
      });
    } catch (_) {
      if (!mounted) return;
      if (_trip == null) setState(() => _error = 'โหลดรายละเอียดไม่สำเร็จ');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _run(TransferTripAction action) async {
    final trip = _trip;
    if (trip == null) return;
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

  @override
  Widget build(BuildContext context) {
    final trip = _trip;
    return TesScreenScaffold(
      title: 'รายละเอียดการส่งต่อ',
      onRefresh: _busy ? null : _load,
      body: trip == null
          ? TesScrollableForRefresh(
              child: _loading
                  ? const InlineLoadingBanner(message: 'กำลังโหลด…')
                  : Center(
                      child: Padding(
                        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                        child: Text(
                          _error.isNotEmpty ? _error : 'ไม่พบรายการส่งต่อ',
                          textAlign: TextAlign.center,
                          style: AppTheme.prompt(color: AppTheme.error),
                        ),
                      ),
                    ),
            )
          : ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(AppTheme.screenPaddingH),
              children: [
                _header(trip),
                const SizedBox(height: AppTheme.gapLg),
                _section('ปลายทางและรถ', _routeRows(trip)),
                const SizedBox(height: AppTheme.gapLg),
                _itemsSection(trip),
                const SizedBox(height: AppTheme.gapLg),
                _weightSection(trip),
                const SizedBox(height: AppTheme.gapLg),
                _progressSection(trip),
                const SizedBox(height: AppTheme.gapLg),
              ],
            ),
    );
  }

  Widget _header(Map<String, dynamic> trip) {
    final style = tripStatusStyle(trip);
    final action = TransferTripActions.primaryAction(trip);
    final visit = trip['factory_visit'];
    final visitOpen = visit is Map && visit['is_open'] == true;
    final awaiting = tripAwaitingFactoryApproval(trip);
    return _card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  '${trip['trip_label'] ?? '#${trip['shipment_id']}'}',
                  style: AppTheme.prompt(
                    fontSize: 20,
                    fontWeight: FontWeight.w700,
                    color: AppHomeColors.ink900,
                  ),
                ),
              ),
              TripStatusChip(style: style),
            ],
          ),
          if (awaiting) ...[
            const SizedBox(height: AppTheme.gapMd),
            Text(
              'ชั่งทั้งคันครบแล้ว — รอเจ้าหน้าที่โรงกำจัดอนุมัติรับมอบ',
              style: AppTheme.prompt(
                fontSize: 13,
                color: AppHomeColors.ink600,
                height: 1.5,
              ),
            ),
          ] else if (action != null) ...[
            if (action == TransferTripAction.handover) ...[
              const SizedBox(height: AppTheme.gapMd),
              Text(
                visitOpen
                    ? 'กำลังส่งมอบอยู่ — กดเพื่อกลับไปชั่งต่อ'
                    : 'ถึงโรงกำจัดปลายทางแล้ว กดส่งมอบเพื่อชั่งทั้งคัน แล้วรอเจ้าหน้าที่โรงอนุมัติ',
                style: AppTheme.prompt(
                  fontSize: 13,
                  color: AppHomeColors.ink600,
                  height: 1.5,
                ),
              ),
            ],
            const SizedBox(height: AppTheme.gapLg),
            TripActionButton(
              action: action,
              busy: _busy,
              onPressed: () => _run(action),
            ),
          ],
        ],
      ),
    );
  }

  List<Widget> _routeRows(Map<String, dynamic> trip) {
    final note = '${trip['note'] ?? ''}'.trim();
    return [
      _kv('ต้นทาง', _orDash(trip['transfer_hub'])),
      _kv('ปลายทาง', _orDash(trip['destination'])),
      _kv('รถ', tripCarsText(trip)),
      _kv('ทีมงาน', _orDash(trip['driver_name'])),
      if (note.isNotEmpty) _kv('หมายเหตุ', note),
    ];
  }

  Widget _itemsSection(Map<String, dynamic> trip) {
    final items = tripItems(trip);
    return _section('รายการที่ขนไป (${items.length})', [
      if (items.isEmpty)
        Text(
          'ไม่มีรายการในเที่ยวนี้',
          style: AppTheme.prompt(fontSize: 13, color: AppHomeColors.ink500),
        ),
      for (var i = 0; i < items.length; i++) ...[
        if (i > 0)
          const Divider(height: AppTheme.gapXl, color: AppHomeColors.ink200),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _orDash(items[i]['hospital_name']),
                    style: AppTheme.prompt(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: AppHomeColors.ink900,
                      height: 1.4,
                    ),
                  ),
                  Text(
                    _orDash(items[i]['ref_no']),
                    style: AppTheme.prompt(
                      fontSize: 13,
                      color: AppHomeColors.ink500,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: AppTheme.gapMd),
            Text(
              formatTripKg(items[i]['weight_kg']),
              style: AppTheme.prompt(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: AppHomeColors.ink900,
              ),
            ),
          ],
        ),
      ],
    ]);
  }

  Widget _weightSection(Map<String, dynamic> trip) {
    final visit = trip['factory_visit'];
    final v = visit is Map ? Map<String, dynamic>.from(visit) : null;
    final manifest = trip['manifest_total_kg'] ?? tripItemsKg(trip);
    final diff = trip['diff_kg'];
    return _section('น้ำหนัก', [
      _kv('Manifest รวม', formatTripKg(manifest)),
      if (v != null) ...[
        _kv('ชั่งรถมีของ', formatTripKg(v['gross_weight_kg'])),
        _kv('ชั่งรถเปล่า', formatTripKg(v['tare_weight_kg'])),
        _kv('สุทธิที่ชั่งได้', formatTripKg(v['net_weight_kg']), strong: true),
      ],
      if (diff != null)
        _kv('ส่วนต่างจาก Manifest', formatTripDiffKg(diff), strong: true),
      if (v == null)
        Padding(
          padding: const EdgeInsets.only(top: AppTheme.gapMd),
          child: Text(
            'น้ำหนักที่ชั่งได้จะแสดงหลังส่งมอบที่โรงกำจัดปลายทาง',
            style: AppTheme.prompt(fontSize: 12, color: AppHomeColors.ink500),
          ),
        ),
    ]);
  }

  Widget _progressSection(Map<String, dynamic> trip) {
    final status = '${trip['status'] ?? ''}';
    final weighDone = tripDriverWeighComplete(trip);
    final reached = switch (status) {
      'draft' => 0,
      'departed' => 1,
      'arrived' => weighDone ? 3 : 2,
      'completed' => 4,
      _ => 0,
    };
    final steps = <(String, Object?)>[
      ('ออกจากศูนย์พัก', trip['departed_at']),
      ('ถึงโรงกำจัดปลายทาง', trip['arrived_at']),
      ('ส่งมอบแล้ว', null),
      ('อนุมัติรับมอบ', trip['completed_at']),
    ];
    return _section('ความคืบหน้า', [
      for (var i = 0; i < steps.length; i++)
        Padding(
          padding: const EdgeInsets.only(bottom: AppTheme.gapMd),
          child: Row(
            children: [
              Icon(
                reached > i
                    ? Icons.check_circle_rounded
                    : Icons.radio_button_unchecked_rounded,
                size: 20,
                color: reached > i
                    ? AppHomeColors.logoGreenDeep
                    : AppHomeColors.ink300,
              ),
              const SizedBox(width: AppTheme.gapLg),
              Expanded(
                child: Text(
                  steps[i].$1,
                  style: AppTheme.prompt(
                    fontSize: 14,
                    fontWeight: reached > i ? FontWeight.w600 : FontWeight.w400,
                    color: reached > i
                        ? AppHomeColors.ink900
                        : AppHomeColors.ink500,
                  ),
                ),
              ),
              Text(
                formatTripDateTime(steps[i].$2) ?? '',
                style: AppTheme.prompt(
                  fontSize: 12,
                  color: AppHomeColors.ink500,
                ),
              ),
            ],
          ),
        ),
    ]);
  }

  String _orDash(Object? value) {
    final text = '${value ?? ''}'.trim();
    return text.isEmpty ? '—' : text;
  }

  Widget _kv(String label, String value, {bool strong = false}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 112,
            child: Text(
              label,
              style: AppTheme.prompt(fontSize: 14, color: AppHomeColors.ink500),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: AppTheme.prompt(
                fontSize: 14,
                fontWeight: strong ? FontWeight.w700 : FontWeight.w500,
                color: AppHomeColors.ink900,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _section(String title, List<Widget> children) {
    return _card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.only(bottom: AppTheme.gapLg),
            child: Row(
              children: [
                Container(
                  width: 4,
                  height: 14,
                  decoration: BoxDecoration(
                    color: AppHomeColors.logoBlue,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                const SizedBox(width: AppTheme.gapMd),
                Expanded(
                  child: Text(
                    title,
                    style: AppTheme.prompt(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: AppHomeColors.ink600,
                    ),
                  ),
                ),
              ],
            ),
          ),
          ...children,
        ],
      ),
    );
  }

  Widget _card({required Widget child}) {
    return Container(
      padding: const EdgeInsets.all(AppTheme.gapXl),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppHomeColors.ink200),
      ),
      child: child,
    );
  }
}
