import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_api.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// เที่ยวส่งต่อสำหรับทีมลาก — ออกเดินทาง / ถึงปลายทาง / ชั่ง NON
class TransferHubHaulPage extends StatefulWidget {
  const TransferHubHaulPage({super.key});

  @override
  State<TransferHubHaulPage> createState() => _TransferHubHaulPageState();
}

class _TransferHubHaulPageState extends State<TransferHubHaulPage> {
  final TransferHubApi _api = TransferHubApi();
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
        _items = result.items
            .where((s) {
              final st = '${s['status'] ?? ''}';
              return st != 'completed' && st != 'cancelled';
            })
            .toList();
        if (!result.ok) {
          _error = result.message;
        }
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'โหลดเที่ยวส่งต่อไม่สำเร็จ');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  int _readInt(Map<String, dynamic> row, String key) =>
      int.tryParse('${row[key] ?? 0}') ?? 0;

  Future<void> _runAction(Map<String, dynamic> row, String action) async {
    final id = _readInt(row, 'shipment_id');
    if (id < 1) return;

    double? nonHead;
    double? nonTrailer;
    if (action == 'complete') {
      final headCtrl = TextEditingController();
      final trailerCtrl = TextEditingController();
      final ok = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('ชั่ง NON ปลายทาง'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: headCtrl,
                keyboardType:
                    const TextInputType.numberWithOptions(decimal: true),
                decoration: const InputDecoration(labelText: 'NON หัว (กก.)'),
              ),
              TextField(
                controller: trailerCtrl,
                keyboardType:
                    const TextInputType.numberWithOptions(decimal: true),
                decoration: const InputDecoration(labelText: 'NON พ่วง (กก.)'),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text('ยกเลิก'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: const Text('ปิดเที่ยว'),
            ),
          ],
        ),
      );
      if (ok != true) {
        headCtrl.dispose();
        trailerCtrl.dispose();
        return;
      }
      nonHead = double.tryParse(headCtrl.text.trim()) ?? 0;
      nonTrailer = double.tryParse(trailerCtrl.text.trim()) ?? 0;
      headCtrl.dispose();
      trailerCtrl.dispose();
    }

    setState(() => _busy = true);
    try {
      final env = await _api.updateShipment(
        shipmentId: id,
        action: action,
        nonHeadKg: nonHead,
        nonTrailerKg: nonTrailer,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            env.userMessage.isNotEmpty
                ? env.userMessage
                : (env.success ? 'บันทึกแล้ว' : 'ไม่สำเร็จ'),
          ),
        ),
      );
      if (env.success) await _load();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  List<Widget> _actionsFor(Map<String, dynamic> row) {
    final status = '${row['status'] ?? ''}';
    final buttons = <Widget>[];
    if (status == 'draft') {
      buttons.add(
        TextButton(
          onPressed: _busy ? null : () => _runAction(row, 'depart'),
          child: const Text('ออกเดินทาง'),
        ),
      );
    }
    if (status == 'departed') {
      buttons.add(
        TextButton(
          onPressed: _busy ? null : () => _runAction(row, 'arrive'),
          child: const Text('ถึงปลายทาง'),
        ),
      );
      buttons.add(
        TextButton(
          onPressed: _busy ? null : () => _runAction(row, 'complete'),
          child: const Text('ชั่ง NON'),
        ),
      );
    }
    if (status == 'arrived') {
      buttons.add(
        FilledButton.tonal(
          onPressed: _busy ? null : () => _runAction(row, 'complete'),
          child: const Text('ชั่ง NON / ปิดเที่ยว'),
        ),
      );
    }
    return buttons;
  }

  /// รายการเก็บขนที่บรรทุกในเที่ยวนี้ (เลขที่ · โรงพยาบาล · น้ำหนัก)
  List<Widget> _itemLines(Map<String, dynamic> row) {
    final raw = row['items'];
    if (raw is! List || raw.isEmpty) return const <Widget>[];
    return <Widget>[
      const SizedBox(height: 8),
      Text(
        'รายการในเที่ยว ${raw.length} รายการ',
        style: AppTheme.prompt(fontSize: 13, fontWeight: FontWeight.w600),
      ),
      for (final item in raw.whereType<Map>())
        Padding(
          padding: const EdgeInsets.only(top: 2),
          child: Text(
            '${item['ref_no'] ?? '—'} · ${item['hospital_name'] ?? '—'} · '
            '${_formatKg(item['weight_kg'])} กก.',
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray500),
          ),
        ),
    ];
  }

  String _formatKg(Object? value) {
    final kg = double.tryParse('${value ?? 0}') ?? 0;
    return kg.toStringAsFixed(2);
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'เที่ยวส่งต่อ (ทีมลาก)',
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
                        child: Text(
                          'ไม่มีเที่ยวที่ต้องลาก',
                          style: AppTheme.prompt(color: AppTheme.gray500),
                        ),
                      ),
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                      itemCount: _items.length,
                      separatorBuilder: (_, __) => const SizedBox(height: 8),
                      itemBuilder: (context, index) {
                        final row = _items[index];
                        return Card(
                          child: Padding(
                            padding: const EdgeInsets.all(12),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Text(
                                  'เที่ยว ${row['trip_label'] ?? '#${row['shipment_id']}'}',
                                  style: AppTheme.prompt(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '${row['status_label'] ?? row['status'] ?? ''} · '
                                  'หัว ${row['head_car_no'] ?? '—'} / พ่วง ${row['trailer_car_no'] ?? '—'}',
                                  style: AppTheme.prompt(
                                    fontSize: 13,
                                    color: AppTheme.gray500,
                                  ),
                                ),
                                if (row['driver_name'] != null)
                                  Text(
                                    'ทีมลาก ${row['driver_name']}',
                                    style: AppTheme.prompt(fontSize: 13),
                                  ),
                                if (row['destination'] != null)
                                  Text(
                                    'ปลายทาง ${row['destination']}',
                                    style: AppTheme.prompt(fontSize: 13),
                                  ),
                                ..._itemLines(row),
                                const SizedBox(height: 8),
                                Wrap(
                                  spacing: 8,
                                  children: _actionsFor(row),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
    );
  }
}
