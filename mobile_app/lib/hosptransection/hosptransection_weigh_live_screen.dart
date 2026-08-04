import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_bluetooth.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

/// น้ำหนักนิ่งเมื่ออ่านค่าเดิมซ้ำต่อเนื่องครบ [minMatchingSamples] ครั้ง
bool scaleWeightReadingIsStable({
  required List<String> samples,
  required String displayWeight,
  required int minMatchingSamples,
  required double parsedWeightKg,
}) {
  return samples.length >= minMatchingSamples &&
      samples.every((s) => s == displayWeight) &&
      parsedWeightKg > 0;
}

/// ผลหลังปิดหน้าจอชั่ง — null = ยกเลิก
typedef WeighLiveOutcome = String?;

/// หน้าจอแสดงน้ำหนักจากเครื่องชั่งแบบ real-time หลังสแกน QR (หรือชั่งถุงโดยไม่สแกน)
Future<WeighLiveOutcome> showWeighLiveScreen(
  BuildContext context, {
  required String qrCode,
  required BluetoothServices btServices,
  required bool useLiveBluetooth,
  String? mockWeightKg,
  bool manualEntry = false,
  String title = 'ชั่งน้ำหนัก',
  String subjectLabel = 'ถังที่สแกน',
  IconData subjectIcon = Icons.qr_code_2_rounded,
  String? liveHint,
}) {
  return Navigator.of(context).push<WeighLiveOutcome>(
    MaterialPageRoute(
      fullscreenDialog: true,
      builder: (_) => HosptransectionWeighLiveScreen(
        qrCode: qrCode,
        btServices: btServices,
        useLiveBluetooth: useLiveBluetooth,
        mockWeightKg: mockWeightKg,
        manualEntry: manualEntry,
        title: title,
        subjectLabel: subjectLabel,
        subjectIcon: subjectIcon,
        liveHint: liveHint,
      ),
    ),
  ).then((v) => v);
}

class HosptransectionWeighLiveScreen extends StatefulWidget {
  const HosptransectionWeighLiveScreen({
    super.key,
    required this.qrCode,
    required this.btServices,
    required this.useLiveBluetooth,
    this.mockWeightKg,
    this.manualEntry = false,
    this.title = 'ชั่งน้ำหนัก',
    this.subjectLabel = 'ถังที่สแกน',
    this.subjectIcon = Icons.qr_code_2_rounded,
    this.liveHint,
  });

  final String qrCode;
  final BluetoothServices btServices;
  final bool useLiveBluetooth;
  final String? mockWeightKg;
  final bool manualEntry;
  final String title;
  final String subjectLabel;
  final IconData subjectIcon;
  final String? liveHint;

  @override
  State<HosptransectionWeighLiveScreen> createState() =>
      _HosptransectionWeighLiveScreenState();
}

class _HosptransectionWeighLiveScreenState
    extends State<HosptransectionWeighLiveScreen> {
  static const _pollInterval = Duration(milliseconds: 200);
  static const _stableSamples = 4;

  Timer? _timer;
  String _displayWeight = '0.00';
  double _parsedWeight = 0;
  bool _isStable = false;
  bool _btConnected = false;
  final List<String> _recentSamples = [];
  late final TextEditingController _manualCtrl;

  @override
  void initState() {
    super.initState();
    _btConnected = widget.btServices.isConnectedBluetooth;
    final initialManual = widget.mockWeightKg ?? '12.50';
    _manualCtrl = TextEditingController(text: initialManual);
    if (widget.manualEntry) {
      _applyReading(initialManual);
    } else if (widget.useLiveBluetooth) {
      _timer = Timer.periodic(_pollInterval, (_) => _pollScale());
      _pollScale();
    } else {
      final mock = widget.mockWeightKg ?? '111.11';
      _applyReading(mock);
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _manualCtrl.dispose();
    super.dispose();
  }

  void _pollScale() {
    if (!mounted) return;
    final connected = widget.btServices.isConnectedBluetooth;
    final raw = ScanQrBinBluetooth.readWeight(widget.btServices);
    setState(() {
      _btConnected = connected;
      _applyReading(raw);
    });
  }

  void _applyReading(String raw) {
    final parsed = double.tryParse(raw) ?? 0;
    final clamped = parsed < 0 ? 0.0 : parsed;
    _parsedWeight = clamped;
    _displayWeight = Services().fnnum(clamped.toString(), 2);

    _recentSamples.add(_displayWeight);
    while (_recentSamples.length > _stableSamples) {
      _recentSamples.removeAt(0);
    }
    _isStable = scaleWeightReadingIsStable(
      samples: _recentSamples,
      displayWeight: _displayWeight,
      minMatchingSamples: _stableSamples,
      parsedWeightKg: _parsedWeight,
    );
  }

  bool get _canConfirm {
    if (_parsedWeight <= 0) return false;
    if (widget.manualEntry) return true;
    if (widget.useLiveBluetooth) return _isStable;
    return true;
  }

  void _onManualChanged(String raw) {
    setState(() => _applyReading(raw.replaceAll(',', '').trim()));
  }

  void _confirm() {
    if (!_canConfirm) return;
    Navigator.pop(context, _displayWeight.replaceAll(',', ''));
  }

  @override
  Widget build(BuildContext context) {
    final live = widget.useLiveBluetooth;
    final manual = widget.manualEntry;

    return Scaffold(
      backgroundColor: AppTheme.gray50,
      appBar: AppBar(
        title: Text(
          manual ? 'กรอกน้ำหนัก' : widget.title,
          style: AppTheme.prompt(fontWeight: FontWeight.w700, color: Colors.white),
        ),
        backgroundColor: AppTheme.primary700,
        foregroundColor: Colors.white,
        leading: IconButton(
          icon: const Icon(Icons.close),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    _QrChip(
                      qrCode: widget.qrCode,
                      subjectLabel: widget.subjectLabel,
                      subjectIcon: widget.subjectIcon,
                    ),
                    const SizedBox(height: 20),
                    if (manual) ...[
                      TextField(
                        controller: _manualCtrl,
                        keyboardType: const TextInputType.numberWithOptions(
                          decimal: true,
                        ),
                        autofocus: true,
                        style: AppTheme.prompt(
                          fontSize: 36,
                          fontWeight: FontWeight.w700,
                        ),
                        textAlign: TextAlign.center,
                        decoration: InputDecoration(
                          labelText: 'น้ำหนัก (กก.)',
                          labelStyle: AppTheme.prompt(color: AppTheme.gray600),
                          filled: true,
                          fillColor: Colors.white,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                          ),
                          suffixText: 'กก.',
                        ),
                        onChanged: _onManualChanged,
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'โหมดฝึกอบรม — กรอกน้ำหนักเองแทนเครื่องชั่ง Bluetooth',
                        style: AppTheme.prompt(
                          fontSize: 13,
                          color: AppTheme.gray600,
                          height: 1.45,
                        ),
                        textAlign: TextAlign.center,
                      ),
                    ] else ...[
                      _WeightCard(
                        displayWeight: _displayWeight,
                        isStable: _isStable,
                        isLive: live,
                      ),
                      const SizedBox(height: 16),
                      _StatusRow(
                        btConnected: _btConnected,
                        isLive: live,
                        isStable: _isStable,
                      ),
                      const SizedBox(height: 20),
                      Text(
                        live
                            ? (widget.liveHint ??
                                'วางถังบนเครื่องชั่ง รอให้ตัวเลขนิ่งแล้วกด\n「ยืนยันน้ำหนัก」')
                            : 'โหมดทดสอบ — ตรวจสอบค่าแล้วกดยืนยัน',
                        style: AppTheme.prompt(
                          fontSize: 13,
                          color: AppTheme.gray600,
                          height: 1.45,
                        ),
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ],
                ),
              ),
            ),
            _BottomActions(
              canConfirm: _canConfirm,
              onCancel: () => Navigator.pop(context),
              onConfirm: _confirm,
            ),
          ],
        ),
      ),
    );
  }
}

class _QrChip extends StatelessWidget {
  const _QrChip({
    required this.qrCode,
    this.subjectLabel = 'ถังที่สแกน',
    this.subjectIcon = Icons.qr_code_2_rounded,
  });

  final String qrCode;
  final String subjectLabel;
  final IconData subjectIcon;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        boxShadow: AppTheme.cardShadow,
        border: Border.all(color: AppTheme.primary100),
      ),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: AppTheme.successContainer,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              subjectIcon,
              color: AppTheme.successDark,
              size: 26,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  subjectLabel,
                  style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
                ),
                const SizedBox(height: 2),
                Text(
                  qrCode,
                  style: AppTheme.prompt(
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
          const Icon(Icons.check_circle, color: AppTheme.success, size: 28),
        ],
      ),
    );
  }
}

class _WeightCard extends StatelessWidget {
  const _WeightCard({
    required this.displayWeight,
    required this.isStable,
    required this.isLive,
  });

  final String displayWeight;
  final bool isStable;
  final bool isLive;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 32, horizontal: 20),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            AppTheme.primary700,
            AppTheme.primary700.withValues(alpha: 0.88),
          ],
        ),
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primary700.withValues(alpha: 0.35),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                isLive ? Icons.bluetooth_connected : Icons.scale,
                color: Colors.white.withValues(alpha: 0.9),
                size: 20,
              ),
              const SizedBox(width: 8),
              Text(
                isLive ? 'น้ำหนักจากเครื่องชั่ง' : 'น้ำหนักทดสอบ',
                style: AppTheme.prompt(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                  color: Colors.white.withValues(alpha: 0.92),
                ),
              ),
              if (isLive) ...[
                const SizedBox(width: 8),
                _LiveDot(),
              ],
            ],
          ),
          const SizedBox(height: 20),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.baseline,
            textBaseline: TextBaseline.alphabetic,
            children: [
              Text(
                displayWeight,
                style: AppTheme.prompt(
                  fontSize: 56,
                  fontWeight: FontWeight.w800,
                  color: Colors.white,
                ),
              ),
              const SizedBox(width: 8),
              Text(
                'กก.',
                style: AppTheme.prompt(
                  fontSize: 22,
                  fontWeight: FontWeight.w600,
                  color: Colors.white.withValues(alpha: 0.85),
                ),
              ),
            ],
          ),
          if (isStable) ...[
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.18),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.done_all, color: Colors.white, size: 16),
                  const SizedBox(width: 6),
                  Text(
                    'น้ำหนักนิ่งแล้ว',
                    style: AppTheme.prompt(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: Colors.white,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _LiveDot extends StatefulWidget {
  @override
  State<_LiveDot> createState() => _LiveDotState();
}

class _LiveDotState extends State<_LiveDot> {
  bool _on = true;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(milliseconds: 800), (_) {
      if (mounted) setState(() => _on = !_on);
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 8,
      height: 8,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: _on ? const Color(0xFF69F0AE) : Colors.white38,
      ),
    );
  }
}

class _StatusRow extends StatelessWidget {
  const _StatusRow({
    required this.btConnected,
    required this.isLive,
    required this.isStable,
  });

  final bool btConnected;
  final bool isLive;
  final bool isStable;

  @override
  Widget build(BuildContext context) {
    return Wrap(
      alignment: WrapAlignment.center,
      spacing: 10,
      runSpacing: 8,
      children: [
        _StatusChip(
          icon: btConnected ? Icons.bluetooth_connected : Icons.bluetooth_disabled,
          label: btConnected ? 'Bluetooth เชื่อมต่อแล้ว' : 'Bluetooth ไม่เชื่อมต่อ',
          color: btConnected ? AppTheme.success : AppTheme.warning,
        ),
        if (isLive)
          _StatusChip(
            icon: Icons.sensors,
            label: 'อัปเดตแบบ real-time',
            color: AppTheme.primary700,
          ),
        if (isStable)
          _StatusChip(
            icon: Icons.pause_circle_outline,
            label: 'ค่านิ่ง',
            color: AppTheme.successDark,
          ),
      ],
    );
  }
}

class _StatusChip extends StatelessWidget {
  const _StatusChip({
    required this.icon,
    required this.label,
    required this.color,
  });

  final IconData icon;
  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 16, color: color),
          const SizedBox(width: 6),
          Text(
            label,
            style: AppTheme.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}

class _BottomActions extends StatelessWidget {
  const _BottomActions({
    required this.canConfirm,
    required this.onCancel,
    required this.onConfirm,
  });

  final bool canConfirm;
  final VoidCallback onCancel;
  final VoidCallback onConfirm;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 12,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: OutlinedButton(
              onPressed: onCancel,
              style: OutlinedButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 14),
                side: const BorderSide(color: AppTheme.gray300),
              ),
              child: Text(
                'ยกเลิก',
                style: AppTheme.prompt(fontWeight: FontWeight.w600),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            flex: 2,
            child: FilledButton(
              onPressed: canConfirm ? onConfirm : null,
              style: FilledButton.styleFrom(
                backgroundColor: AppTheme.success,
                disabledBackgroundColor: AppTheme.gray300,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: Text(
                'ยืนยันน้ำหนัก',
                style: AppTheme.prompt(
                  fontWeight: FontWeight.w700,
                  color: Colors.white,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
