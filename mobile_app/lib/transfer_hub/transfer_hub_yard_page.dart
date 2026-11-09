import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_api.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

/// ชื่อทะเบียนใน dropdown ถ่ายขึ้นรถ: `ทะเบียน · ประเภท` โดยใช้ป้ายภาษาไทยที่ API ส่งมา
/// (ไม่มีประเภทแสดงแค่ทะเบียน — ไม่แสดงค่าดิบเช่น head_10w)
String transferCarOptionLabel(Map<String, dynamic> car) {
  final carNo = '${car['car_no'] ?? ''}'.trim();
  final kind = '${car['vehicle_kind_label'] ?? ''}'.trim();
  return kind.isEmpty ? carNo : '$carNo · $kind';
}

/// รายการหน้าลาน — รายการที่รับเข้าศูนย์พักแล้วแต่ยังไม่ขึ้นรถ (จัดเที่ยวทำที่เว็บแอป)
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
  List<Map<String, dynamic>> _cars = <Map<String, dynamic>>[];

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
        _cars = result.cars;
        if (!result.ok) {
          _error = result.message;
        }
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'โหลดรายการหน้าลานไม่สำเร็จ');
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
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Manifest ขึ้นทบ. ครบแล้ว')));
      return;
    }
    int? carId = _cars.isNotEmpty ? _readInt(_cars.first, 'id') : null;
    final weightCtrl = TextEditingController(
      text: remaining.toStringAsFixed(1),
    );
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
                    style: AppTheme.prompt(
                      fontSize: 13,
                      color: AppTheme.gray500,
                    ),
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
                            child: Text(transferCarOptionLabel(c)),
                          ),
                        )
                        .toList(),
                    onChanged: (v) => setModal(() => carId = v),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: weightCtrl,
                    keyboardType: const TextInputType.numberWithOptions(
                      decimal: true,
                    ),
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
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('น้ำหนักต้องมากกว่า 0')));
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

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการหน้าลาน',
      onRefresh: _busy ? null : _load,
      body: _loading
          ? const TesScrollableForRefresh(
              child: InlineLoadingBanner(message: 'กำลังโหลด…'),
            )
          : _error.isNotEmpty && _yard.isEmpty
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
          : _yard.isEmpty
          ? TesScrollableForRefresh(
              child: Center(
                child: Padding(
                  padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                  child: Text(
                    'ไม่มีรายการตกค้างหน้าลาน',
                    style: AppTheme.prompt(
                      fontSize: 14,
                      color: AppHomeColors.ink500,
                    ),
                  ),
                ),
              ),
            )
          : ListView.separated(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(AppTheme.screenPaddingH),
              itemCount: _yard.length + 1,
              separatorBuilder: (_, __) =>
                  const SizedBox(height: AppTheme.gapLg),
              itemBuilder: (context, index) =>
                  index == 0 ? _summary() : _yardCard(_yard[index - 1]),
            ),
    );
  }

  /// สรุปบนสุด: จำนวนรายการและน้ำหนักที่ยังไม่ขึ้นรถ
  Widget _summary() {
    final remaining = _yard.fold<double>(
      0,
      (sum, tx) => sum + _readDouble(tx, 'remaining_kg'),
    );
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 4),
      child: Row(
        children: [
          Container(
            width: 4,
            height: 16,
            decoration: BoxDecoration(
              color: AppHomeColors.logoGreen,
              borderRadius: BorderRadius.circular(2),
            ),
          ),
          const SizedBox(width: AppTheme.gapMd),
          Expanded(
            child: Text(
              'ตกค้างหน้าลาน ${_yard.length} รายการ',
              style: AppTheme.prompt(
                fontSize: 15,
                fontWeight: FontWeight.w600,
                color: AppHomeColors.ink900,
              ),
            ),
          ),
          Flexible(
            child: Text(
              'ยังไม่ขึ้นรถ ${_fmtKg(remaining)}',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.prompt(fontSize: 13, color: AppHomeColors.ink500),
            ),
          ),
        ],
      ),
    );
  }

  Widget _yardCard(Map<String, dynamic> tx) {
    final manifest = _readDouble(tx, 'manifest_kg');
    final loaded = _readDouble(tx, 'loaded_kg');
    final remaining = _readDouble(tx, 'remaining_kg');
    final ratio = manifest > 0 ? (loaded / manifest).clamp(0.0, 1.0) : 0.0;
    final received = DateTime.tryParse('${tx['hub_received_at'] ?? ''}');
    final carNo = '${tx['car_no'] ?? ''}'.trim();

    final (String chipText, Color chipBg, Color chipFg) = remaining <= 0
        ? ('ขึ้นรถครบแล้ว', AppHomeColors.greenSoft, AppHomeColors.greenText)
        : loaded > 0
        ? ('ขึ้นรถบางส่วน', AppHomeColors.primarySoft, AppHomeColors.primary)
        : ('รอขึ้นรถ', AppHomeColors.warningSoft, AppHomeColors.warningText);

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppHomeColors.ink200),
      ),
      padding: const EdgeInsets.all(AppTheme.gapXl),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Text(
                  '${tx['hospital_name'] ?? '—'}',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.prompt(
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                    color: AppHomeColors.ink900,
                    height: 1.35,
                  ),
                ),
              ),
              const SizedBox(width: AppTheme.gapMd),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 2,
                ),
                decoration: BoxDecoration(
                  color: chipBg,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  chipText,
                  style: AppTheme.prompt(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: chipFg,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 2),
          Text(
            [
              '${tx['ref_no'] ?? ''}',
              if (carNo.isNotEmpty) 'รถเก็บ $carNo',
              if (received != null)
                'รับเข้า ${ThaiDateFormat.formatShort(received.toLocal())}',
            ].where((t) => t.isNotEmpty).join(' · '),
            style: AppTheme.prompt(fontSize: 13, color: AppHomeColors.ink500),
          ),
          const SizedBox(height: AppTheme.gapLg),
          Row(
            children: [
              Expanded(child: _weightCell('Manifest', manifest)),
              Expanded(child: _weightCell('ขึ้นรถแล้ว', loaded)),
              Expanded(
                child: _weightCell(
                  'เหลือ',
                  remaining,
                  emphasize: remaining > 0,
                ),
              ),
            ],
          ),
          const SizedBox(height: AppTheme.gapMd),
          ClipRRect(
            borderRadius: BorderRadius.circular(4),
            child: Container(
              height: 8,
              decoration: BoxDecoration(
                color: AppHomeColors.ink50,
                border: Border.all(color: AppHomeColors.ink200),
                borderRadius: BorderRadius.circular(4),
              ),
              child: FractionallySizedBox(
                alignment: Alignment.centerLeft,
                widthFactor: ratio,
                child: const ColoredBox(color: AppHomeColors.logoGreenDeep),
              ),
            ),
          ),
          if (remaining > 0) ...[
            const SizedBox(height: AppTheme.gapLg),
            OutlinedButton.icon(
              onPressed: _busy ? null : () => _openLoadSheet(tx),
              icon: Icon(FontAwesomeIcons.truckRampBox.data, size: 16),
              label: const Text('ถ่ายขึ้นรถ'),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppHomeColors.primary,
                minimumSize: const Size(double.infinity, 48),
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 12,
                ),
                side: const BorderSide(color: AppHomeColors.primaryLine),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                ),
                textStyle: AppTheme.prompt(
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _weightCell(String label, double kg, {bool emphasize = false}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: AppTheme.prompt(fontSize: 12, color: AppHomeColors.ink500),
        ),
        Text(
          _fmtKg(kg),
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: AppTheme.prompt(
            fontSize: 15,
            fontWeight: FontWeight.w600,
            color: emphasize ? AppHomeColors.warningText : AppHomeColors.ink900,
          ),
        ),
      ],
    );
  }
}
