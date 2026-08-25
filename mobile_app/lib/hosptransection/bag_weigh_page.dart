import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bag_collection_lines_table.dart';
import 'package:flutterapp/hosptransection/bluetooth_services.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_actions.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_live_screen.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class BagWeighRound {
  const BagWeighRound({
    required this.label,
    required this.bagCount,
    required this.weightKg,
    required this.line,
  });

  final String label;
  final int bagCount;
  final double weightKg;
  final HospTransectionModel line;
}

class BagWeighRoundSummary {
  const BagWeighRoundSummary({
    required this.rounds,
    required this.totalBags,
    required this.totalWeightKg,
  });

  final List<BagWeighRound> rounds;
  final int totalBags;
  final double totalWeightKg;

  int get totalRounds => rounds.length;

  factory BagWeighRoundSummary.fromLines(List<HospTransectionModel> lines) {
    final rounds = <BagWeighRound>[];
    var bags = 0;
    var kg = 0.0;
    for (final line in lines) {
      final fromLabel = TransactionCollectionMode.bagCountFromLabel(line.qrcode);
      final bagCount = fromLabel > 0 ? fromLabel : 1;
      final weight = double.tryParse(line.wasteweight.replaceAll(',', '')) ??
          double.tryParse(line.tankwasteweight.replaceAll(',', '')) ??
          0;
      rounds.add(
        BagWeighRound(
          label: TransactionCollectionMode.bagRoundDisplayLabel(line.qrcode),
          bagCount: bagCount,
          weightKg: weight,
          line: line,
        ),
      );
      bags += bagCount;
      kg += weight;
    }
    return BagWeighRoundSummary(
      rounds: rounds,
      totalBags: bags,
      totalWeightKg: double.parse(kg.toStringAsFixed(2)),
    );
  }
}

/// รายการรอบชั่งที่บันทึกแล้ว + น้ำหนักรวม
class BagWeighRoundsCard extends StatelessWidget {
  const BagWeighRoundsCard({
    super.key,
    required this.summary,
    this.onDeleteRound,
    this.deleting = false,
  });

  final BagWeighRoundSummary summary;
  final Future<void> Function(BagWeighRound round)? onDeleteRound;
  final bool deleting;

  @override
  Widget build(BuildContext context) {
    if (summary.rounds.isEmpty) {
      return const SizedBox.shrink();
    }
    final lines = summary.rounds.map((r) => r.line).toList(growable: false);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(8, 12, 4, 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppTheme.gray200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4),
            child: Text(
              'รายการที่บันทึกแล้ว ${summary.totalRounds} รายการ',
              style: AppTheme.prompt(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppTheme.primary700,
              ),
            ),
          ),
          const SizedBox(height: 4),
          BagCollectionLinesTable(
            lines: lines,
            deleting: deleting,
            showTotalFooter: true,
            onDelete: onDeleteRound == null
                ? null
                : (line) {
                    final i = lines.indexWhere((l) => identical(l, line));
                    if (i < 0) return;
                    unawaited(onDeleteRound!(summary.rounds[i]));
                  },
          ),
        ],
      ),
    );
  }
}

/// Bag-only weigh — กดยืนยันน้ำหนักแล้วบันทึกลงตารางทันที
class BagWeighPage extends StatefulWidget {
  const BagWeighPage({
    super.key,
    required this.parameters,
    required this.btServices,
    required this.scaleSession,
    this.existingLines = const [],
  });

  final HospitalsModel parameters;
  final BluetoothServices btServices;
  final ScaleWeighSession scaleSession;
  final List<HospTransectionModel> existingLines;

  @override
  State<BagWeighPage> createState() => _BagWeighPageState();
}

class _BagWeighPageState extends State<BagWeighPage> {
  final _flowApi = CollectionFlowApi();
  bool _busy = false;
  String? _lastRoundWeightKg;
  late List<HospTransectionModel> _savedLines;

  /// หนึ่งรอบชั่ง = 1 ถุง (ไม่ให้กรอกจำนวน)
  static const int _bagsPerRound = 1;

  @override
  void initState() {
    super.initState();
    _savedLines = List<HospTransectionModel>.from(widget.existingLines);
    if (_savedLines.isNotEmpty) {
      final last = _savedLines.last;
      final w = last.wasteweight.trim().isNotEmpty
          ? last.wasteweight
          : last.tankwasteweight;
      if (w.trim().isNotEmpty) {
        _lastRoundWeightKg = w.trim();
      }
    }
  }

  void _popWithLines() {
    Navigator.of(context).pop(_savedLines);
  }

  Future<void> _openScaleWeigh() async {
    if (_busy) return;
    final session = widget.scaleSession;
    final weight = await showWeighLiveScreen(
      context,
      qrCode: TransactionCollectionMode.bagUiLabel,
      btServices: widget.btServices,
      useLiveBluetooth: session.useLiveBluetooth,
      mockWeightKg: session.mockWeightKg,
      manualEntry: session.manualEntry,
      title: 'กรอกน้ำหนัก',
      subjectLabel: '${TransactionCollectionMode.bagUiLabel} (ไม่สแกน QR)',
      subjectIcon: Icons.shopping_bag_outlined,
      liveHint:
          'วางถุงบนเครื่องชั่ง รอให้ตัวเลขนิ่งแล้วกด\n「ยืนยันน้ำหนัก」— บันทึกลงตารางทันที',
    );
    if (!mounted || weight == null || weight.trim().isEmpty) return;
    await _saveRound(weight.trim());
  }

  Future<void> _saveRound(String weightRaw) async {
    final weight = double.tryParse(weightRaw.replaceAll(',', '')) ?? 0;
    if (weight <= 0) {
      await Services().alertOK(
        context,
        'น้ำหนัก',
        'กรุณาระบุน้ำหนักมากกว่า 0',
      );
      return;
    }

    final txnId = int.tryParse(widget.parameters.id) ?? 0;
    if (txnId <= 0) {
      await Services().alertOK(context, 'ผิดพลาด', 'ไม่พบรหัสรายการ');
      return;
    }

    setState(() => _busy = true);
    try {
      double? lat;
      double? lng;
      try {
        final gps = await GeoLocateServices().resolveUserLocation();
        lat = gps.latitude;
        lng = gps.longitude;
      } catch (_) {
        // บันทึกได้แม้ไม่มี GPS
      }
      final envelope = await _flowApi.bagWeigh(
        txnId,
        bagCount: _bagsPerRound,
        totalWeightKg: weight,
        latitude: lat,
        longitude: lng,
      );
      if (!mounted) return;
      if (!envelope.success) {
        await Services().alertOK(
          context,
          'บันทึกไม่สำเร็จ',
          envelope.message.isNotEmpty ? envelope.message : 'ลองใหม่อีกครั้ง',
        );
        return;
      }

      final lines = <HospTransectionModel>[];
      final rawLines = envelope.data is Map ? envelope.data['lines'] : null;
      if (rawLines is List) {
        for (final item in rawLines) {
          lines.add(HospTransectionModel.fromJsonToList(item));
        }
      }

      if (!mounted) return;
      setState(() {
        _savedLines = lines.isNotEmpty ? lines : _savedLines;
        _lastRoundWeightKg = weightRaw;
      });
      final summary = BagWeighRoundSummary.fromLines(_savedLines);
      Services().flushBarAlert(
        context,
        'บันทึกรายการนี้แล้ว',
        'รวม ${summary.totalRounds} รายการ · ${Services().fnnum(summary.totalWeightKg.toString(), 2)} กก. — ชั่งรายการถัดไปได้',
        5,
        false,
      );
    } catch (e) {
      if (!mounted) return;
      await Services().alertOK(context, 'ผิดพลาด', 'ไม่สามารถบันทึกได้ — ลองใหม่อีกครั้ง');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _deleteRound(BagWeighRound round) async {
    if (_busy) return;
    final ok = await Services().showDialogConfirm(
      context,
      'ลบรายการชั่ง',
      'ยืนยันลบรายการนี้หรือไม่?\nน้ำหนัก ${Services().fnnum(round.weightKg.toString(), 2)} กก.',
    );
    if (ok != true || !mounted) return;

    setState(() => _busy = true);
    try {
      final res = await HospTransctionCtrl().deleteAndinsertTransectionDTL(
        context,
        round.line.transectionid.isNotEmpty
            ? round.line.transectionid
            : widget.parameters.id,
        round.line.seq,
        round.line.qrcode,
      );
      if (!mounted) return;
      if (res == null) {
        await Services().alertOK(
          context,
          'ลบไม่สำเร็จ',
          'ลองใหม่อีกครั้ง',
        );
        return;
      }
      setState(() {
        _savedLines = res;
        if (_savedLines.isEmpty) {
          _lastRoundWeightKg = null;
        } else {
          final last = _savedLines.last;
          _lastRoundWeightKg = last.wasteweight.trim().isNotEmpty
              ? last.wasteweight.trim()
              : last.tankwasteweight.trim();
        }
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final hasLastWeight = (_lastRoundWeightKg ?? '').isNotEmpty;
    final weightLabel = hasLastWeight
        ? '${Services().fnnum(_lastRoundWeightKg!, 2)} กก.'
        : 'ยังไม่มีรายการชั่ง';
    final summary = BagWeighRoundSummary.fromLines(_savedLines);

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        _popWithLines();
      },
      child: TesScreenScaffold(
        title: 'ชั่งถุงติดเชื้อ',
        onRefresh: () async => setState(() {}),
        body: ListView(
          physics: tesRefreshScrollPhysics,
          padding: const EdgeInsets.fromLTRB(8, 16, 8, 16),
          children: [
            Text(
              widget.parameters.hospitalname,
              style: AppTheme.prompt(
                fontSize: 15,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary700,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              '${TransactionCollectionMode.bagUiLabel} · ชั่งได้หลายรายการแล้วรวมน้ำหนัก — ไม่ต้องสแกนถัง',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600, height: 1.4),
            ),
            const SizedBox(height: 16),
            BagWeighRoundsCard(
              summary: summary,
              deleting: _busy,
              onDeleteRound: _deleteRound,
            ),
            if (summary.rounds.isNotEmpty) const SizedBox(height: 20),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: hasLastWeight ? AppTheme.success : AppTheme.gray200,
                ),
              ),
              child: Row(
                children: [
                  Icon(
                    hasLastWeight ? Icons.bluetooth_connected : Icons.scale_rounded,
                    color: hasLastWeight ? AppTheme.success : AppTheme.primary600,
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'น้ำหนักรอบล่าสุด',
                          style: AppTheme.prompt(
                            fontSize: 12,
                            color: AppTheme.gray500,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          weightLabel,
                          style: AppTheme.prompt(
                            fontSize: 18,
                            fontWeight: FontWeight.w700,
                            color: hasLastWeight
                                ? AppTheme.gray900
                                : AppTheme.gray500,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            TesGradientActionButton(
              height: 48,
              label: _busy
                  ? 'กำลังบันทึก…'
                  : (hasLastWeight
                      ? 'ชั่งรอบถัดไป'
                      : 'ชั่งบนเครื่องชั่ง Bluetooth'),
              subtitle: widget.scaleSession.manualEntry
                  ? 'โหมดฝึกอบรม — กรอกน้ำหนักได้ · กดยืนยันแล้วเข้าตารางทันที'
                  : 'วางถุงบนเครื่องชั่ง · กดยืนยันแล้วเข้าตารางทันที',
              enabled: !_busy,
              gradientColors: AppGradients.homeMenuFirstWeight,
              onPressed: () => unawaited(_openScaleWeigh()),
            ),
            const SizedBox(height: 12),
            TesGradientActionButton(
              height: 48,
              label: 'เสร็จแล้ว',
              subtitle: summary.rounds.isEmpty
                  ? 'ยังไม่มีรายการชั่ง'
                  : 'รวม ${summary.totalRounds} รายการ · ${Services().fnnum(summary.totalWeightKg.toString(), 2)} กก.',
              enabled: !_busy,
              gradientColors: AppGradients.factory,
              onPressed: _popWithLines,
            ),
          ],
        ),
      ),
    );
  }
}
