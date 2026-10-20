import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_api.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

/// คิวตกค้างหน้าลาน + บันทึกถ่ายขึ้นทบ. + รวมเที่ยว
class TransferHubYardPage extends StatefulWidget {
  const TransferHubYardPage({super.key});

  @override
  State<TransferHubYardPage> createState() => _TransferHubYardPageState();
}

class _TransferHubYardPageState extends State<TransferHubYardPage> {
  final TransferHubApi _api = TransferHubApi();
  bool _loading = true;
  bool _busy = false;
  String _error = '';
  List<Map<String, dynamic>> _yard = <Map<String, dynamic>>[];
  List<Map<String, dynamic>> _loads = <Map<String, dynamic>>[];
  List<Map<String, dynamic>> _cars = <Map<String, dynamic>>[];
  final Set<int> _selectedLoadIds = <int>{};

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
      final result = await _api.yardQueue();
      if (!mounted) return;
      setState(() {
        _yard = result.yard;
        _loads = result.loads;
        _cars = result.cars;
        if (!result.ok) {
          _error = result.message;
        }
        _selectedLoadIds.removeWhere(
          (id) => !_loads.any((l) => _readInt(l, 'load_id') == id),
        );
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'โหลดคิวศูนย์พักไม่สำเร็จ');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  int _readInt(Map<String, dynamic> row, String key) =>
      int.tryParse('${row[key] ?? 0}') ?? 0;

  double _readDouble(Map<String, dynamic> row, String key) =>
      double.tryParse('${row[key] ?? 0}') ?? 0;

  String _fmtKg(double kg) {
    final s = kg.toStringAsFixed(kg == kg.roundToDouble() ? 0 : 1);
    return '$s กก.';
  }

  Future<void> _openLoadSheet(Map<String, dynamic> tx) async {
    final remaining = _readDouble(tx, 'remaining_kg');
    if (remaining <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Manifest ขึ้นทบ. ครบแล้ว')),
      );
      return;
    }
    int? carId = _cars.isNotEmpty ? _readInt(_cars.first, 'id') : null;
    final weightCtrl = TextEditingController(text: remaining.toStringAsFixed(1));
    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) {
        return Padding(
          padding: EdgeInsets.only(
            left: 16,
            right: 16,
            top: 16,
            bottom: MediaQuery.of(ctx).viewInsets.bottom + 16,
          ),
          child: StatefulBuilder(
            builder: (ctx, setModal) {
              return Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'ถ่ายขึ้นทบ. · ${tx['ref_no'] ?? tx['transaction_id']}',
                    style: AppTheme.prompt(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'เหลือ ${_fmtKg(remaining)}',
                    style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray500),
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<int>(
                    initialValue: carId,
                    decoration: const InputDecoration(
                      labelText: 'ทะเบียนรับของ (หัว/พ่วง)',
                      border: OutlineInputBorder(),
                    ),
                    items: _cars
                        .map(
                          (c) => DropdownMenuItem<int>(
                            value: _readInt(c, 'id'),
                            child: Text(
                              '${c['car_no'] ?? ''} (${c['vehicle_kind'] ?? ''})',
                            ),
                          ),
                        )
                        .toList(),
                    onChanged: (v) => setModal(() => carId = v),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: weightCtrl,
                    keyboardType:
                        const TextInputType.numberWithOptions(decimal: true),
                    decoration: const InputDecoration(
                      labelText: 'น้ำหนัก Manifest (กก.)',
                      border: OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 16),
                  FilledButton(
                    onPressed: carId == null
                        ? null
                        : () => Navigator.of(ctx).pop(true),
                    child: const Text('บันทึก'),
                  ),
                ],
              );
            },
          ),
        );
      },
    );
    if (ok != true || carId == null || !mounted) {
      weightCtrl.dispose();
      return;
    }
    final weight = double.tryParse(weightCtrl.text.trim()) ?? 0;
    weightCtrl.dispose();
    if (weight <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('น้ำหนักต้องมากกว่า 0')),
      );
      return;
    }
    setState(() => _busy = true);
    try {
      final env = await _api.storeLoad(
        transactionId: _readInt(tx, 'transaction_id'),
        loadedOntoCarId: carId!,
        weightKg: weight,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            env.success
                ? (env.userMessage.isNotEmpty
                    ? env.userMessage
                    : 'บันทึกถ่ายขึ้นทบ. แล้ว')
                : (env.userMessage.isNotEmpty
                    ? env.userMessage
                    : 'บันทึกไม่สำเร็จ'),
          ),
        ),
      );
      if (env.success) await _load();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _createShipment() async {
    if (_selectedLoadIds.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('เลือกรายการขึ้นทบ. อย่างน้อย 1 รายการ')),
      );
      return;
    }
    final hubId = _loads
        .where((l) => _selectedLoadIds.contains(_readInt(l, 'load_id')))
        .map((l) => _readInt(l, 'transfer_factory_id'))
        .firstWhere((id) => id > 0, orElse: () => 0);
    // yard queue loads may not include transfer_factory_id — fall back from yard row
    var resolvedHub = hubId;
    if (resolvedHub < 1 && _yard.isNotEmpty) {
      resolvedHub = _readInt(_yard.first, 'transfer_factory_id');
    }
    if (resolvedHub < 1) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('ไม่พบศูนย์พักของรายการที่เลือก')),
      );
      return;
    }
    setState(() => _busy = true);
    try {
      final env = await _api.storeShipment(
        transferFactoryId: resolvedHub,
        loadIds: _selectedLoadIds.toList(),
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            env.userMessage.isNotEmpty
                ? env.userMessage
                : (env.success ? 'สร้างเที่ยวแล้ว' : 'สร้างเที่ยวไม่สำเร็จ'),
          ),
        ),
      );
      if (env.success) {
        _selectedLoadIds.clear();
        await _load();
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'คิวศูนย์พัก / ถ่ายขึ้นทบ.',
      onRefresh: _busy ? null : _load,
      body: _loading
          ? const TesScrollableForRefresh(
              child: InlineLoadingBanner(message: 'กำลังโหลด…'),
            )
          : _error.isNotEmpty && _yard.isEmpty && _loads.isEmpty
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
              : ListView(
                  padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                  children: [
                    Text(
                      'ตกค้างหน้าลาน',
                      style: AppTheme.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 8),
                    if (_yard.isEmpty)
                      Text(
                        'ไม่มีรายการรอขึ้นทบ.',
                        style: AppTheme.prompt(
                          fontSize: 13,
                          color: AppTheme.gray500,
                        ),
                      )
                    else
                      ..._yard.map(_yardCard),
                    const SizedBox(height: 20),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            'ขึ้นทบ. รอรวมเที่ยว',
                            style: AppTheme.prompt(
                              fontSize: 15,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        FilledButton.tonal(
                          onPressed: _busy || _selectedLoadIds.isEmpty
                              ? null
                              : _createShipment,
                          child: Text('สร้างเที่ยว (${_selectedLoadIds.length})'),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    if (_loads.isEmpty)
                      Text(
                        'ยังไม่มีรายการขึ้นทบ. ที่รอรวม',
                        style: AppTheme.prompt(
                          fontSize: 13,
                          color: AppTheme.gray500,
                        ),
                      )
                    else
                      ..._loads.map(_loadTile),
                  ],
                ),
    );
  }

  Widget _yardCard(Map<String, dynamic> tx) {
    final remaining = _readDouble(tx, 'remaining_kg');
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: ListTile(
        title: Text(
          '${tx['hospital_name'] ?? '—'}',
          style: AppTheme.prompt(fontWeight: FontWeight.w600),
        ),
        subtitle: Text(
          '${tx['ref_no'] ?? ''} · Manifest ${_fmtKg(_readDouble(tx, 'manifest_kg'))}'
          ' · เหลือ ${_fmtKg(remaining)}',
          style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
        ),
        trailing: IconButton(
          tooltip: 'ถ่ายขึ้นทบ.',
          onPressed: _busy || remaining <= 0 ? null : () => _openLoadSheet(tx),
          icon: Icon(FontAwesomeIcons.truckRampBox.data, size: 18),
        ),
      ),
    );
  }

  Widget _loadTile(Map<String, dynamic> load) {
    final id = _readInt(load, 'load_id');
    final selected = _selectedLoadIds.contains(id);
    return CheckboxListTile(
      value: selected,
      onChanged: _busy
          ? null
          : (v) {
              setState(() {
                if (v == true) {
                  _selectedLoadIds.add(id);
                } else {
                  _selectedLoadIds.remove(id);
                }
              });
            },
      title: Text(
        '${load['car_no'] ?? '—'} · ${_fmtKg(_readDouble(load, 'weight_kg'))}',
        style: AppTheme.prompt(fontWeight: FontWeight.w600),
      ),
      subtitle: Text(
        'TX ${load['ref_no'] ?? load['transaction_id'] ?? ''}',
        style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
      ),
    );
  }
}
