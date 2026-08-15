import 'dart:async';
import 'dart:collection';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/scan/continuous_tank_scan_models.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

/// Fullscreen continuous tank QR scan: camera stays open, saves via [processQr].
///
/// Returns [ContinuousTankScanSessionResult] (or null if cancelled with no work).
Future<ContinuousTankScanSessionResult?> openContinuousTankScan(
  BuildContext context, {
  required String title,
  required ContinuousTankScanProcessor processQr,
  String hint = 'สแกนถังต่อเนื่องได้ — ระบบบันทึกอัตโนมัติ',
  String doneButtonLabel = 'เสร็จ / ดูสรุป',
  String summaryContinueLabel = 'สแกนต่อ',
  String summaryCloseLabel = 'ปิด',
  String Function()? mockQrProvider,
  Duration duplicateDebounce = const Duration(milliseconds: 1500),
  dynamic userinfo,
}) {
  return Navigator.of(context).push<ContinuousTankScanSessionResult>(
    MaterialPageRoute(
      builder: (_) => ContinuousTankScanPage(
        title: title,
        hint: hint,
        processQr: processQr,
        doneButtonLabel: doneButtonLabel,
        summaryContinueLabel: summaryContinueLabel,
        summaryCloseLabel: summaryCloseLabel,
        mockQrProvider: mockQrProvider,
        duplicateDebounce: duplicateDebounce,
        userinfo: userinfo,
      ),
    ),
  );
}

class ContinuousTankScanPage extends StatefulWidget {
  const ContinuousTankScanPage({
    super.key,
    required this.title,
    required this.processQr,
    this.hint = 'สแกนถังต่อเนื่องได้ — ระบบบันทึกอัตโนมัติ',
    this.doneButtonLabel = 'เสร็จ / ดูสรุป',
    this.summaryContinueLabel = 'สแกนต่อ',
    this.summaryCloseLabel = 'ปิด',
    this.mockQrProvider,
    this.duplicateDebounce = const Duration(milliseconds: 1500),
    this.userinfo,
  });

  final String title;
  final String hint;
  final ContinuousTankScanProcessor processQr;
  final String doneButtonLabel;
  final String summaryContinueLabel;
  final String summaryCloseLabel;
  final String Function()? mockQrProvider;
  final Duration duplicateDebounce;
  final dynamic userinfo;

  @override
  State<ContinuousTankScanPage> createState() => ContinuousTankScanPageState();
}

@visibleForTesting
class ContinuousTankScanPageState extends State<ContinuousTankScanPage> {
  MobileScannerController? _controller;
  final Queue<String> _pending = Queue<String>();
  final List<ContinuousTankScanItem> _items = <ContinuousTankScanItem>[];
  final Set<String> _seenThisSession = <String>{};
  final Map<String, DateTime> _lastSeenAt = <String, DateTime>{};

  bool _processing = false;
  bool _showingSummary = false;
  bool _closing = false;
  String? _flashMessage;
  Timer? _flashTimer;
  final TextEditingController _manualQrController = TextEditingController();

  bool get bypassHardwareScan =>
      MobileAppPolicy.bypassHardwareScan(widget.userinfo);

  int get successCount => _items.where((e) => e.success).length;
  int get failCount => _items.where((e) => !e.success).length;
  int get pendingCount => _pending.length + (_processing ? 1 : 0);

  List<ContinuousTankScanItem> get itemsForTest =>
      List<ContinuousTankScanItem>.unmodifiable(_items);

  MobileScannerController get _scanner {
    return _controller ??= MobileScannerController();
  }

  @override
  void dispose() {
    _flashTimer?.cancel();
    _manualQrController.dispose();
    _controller?.dispose();
    super.dispose();
  }

  void _flash(String message) {
    _flashTimer?.cancel();
    setState(() => _flashMessage = message);
    _flashTimer = Timer(const Duration(milliseconds: 1200), () {
      if (mounted) setState(() => _flashMessage = null);
    });
  }

  Future<void> _feedbackOk() async {
    try {
      HapticFeedback.lightImpact();
      SystemSound.play(SystemSoundType.click);
    } catch (_) {}
  }

  Future<void> _feedbackFail() async {
    try {
      HapticFeedback.mediumImpact();
    } catch (_) {}
  }

  Future<void>? _activeDrain;

  /// Enqueue a raw QR for background save (used by camera + tests + mock).
  Future<void> enqueueQr(String raw) async {
    final qr = raw.trim();
    if (qr.isEmpty || _closing || _showingSummary) return;

    final now = DateTime.now();
    final last = _lastSeenAt[qr];
    if (last != null && now.difference(last) < widget.duplicateDebounce) {
      return;
    }
    _lastSeenAt[qr] = now;

    if (_seenThisSession.contains(qr)) {
      unawaited(_feedbackFail());
      _flash('สแกนซ้ำแล้ว: $qr');
      return;
    }

    _seenThisSession.add(qr);
    _pending.add(qr);
    if (mounted) setState(() {});
    await _ensureDrain();
  }

  Future<void> _ensureDrain() {
    final existing = _activeDrain;
    if (existing != null) {
      return existing.then((_) {
        if (_pending.isNotEmpty && !_closing) {
          return _ensureDrain();
        }
      });
    }
    final started = _drainQueue();
    _activeDrain = started;
    return started.whenComplete(() {
      if (identical(_activeDrain, started)) {
        _activeDrain = null;
      }
    });
  }

  Future<void> _drainQueue() async {
    _processing = true;
    if (mounted) setState(() {});
    try {
      while (_pending.isNotEmpty && mounted && !_closing) {
        final qr = _pending.removeFirst();
        if (mounted) setState(() {});
        ContinuousTankScanItem item;
        try {
          item = await widget.processQr(qr);
        } catch (e, st) {
          unawaited(
            AppFileLogger.instance.log(
              'continuous-tank-scan process error qr=$qr: $e\n$st',
              level: 'E',
              enqueueRemote: false,
            ),
          );
          item = ContinuousTankScanItem.fail(qr, 'บันทึกไม่สำเร็จ');
        }
        if (!mounted) return;
        _items.add(item);
        if (item.success) {
          unawaited(_feedbackOk());
          _flash('บันทึกแล้ว · ${item.qr}');
        } else {
          unawaited(_feedbackFail());
          _flash(item.message.isNotEmpty ? item.message : 'ไม่สำเร็จ: ${item.qr}');
          // Allow re-scan later if failed (e.g. transient network).
          _seenThisSession.remove(qr);
          _lastSeenAt.remove(qr);
        }
        if (mounted) setState(() {});
      }
    } finally {
      _processing = false;
      if (mounted) setState(() {});
    }
  }

  Future<void> _waitForIdle() async {
    while (mounted && (_processing || _pending.isNotEmpty)) {
      await Future<void>.delayed(const Duration(milliseconds: 50));
    }
  }

  Future<void> _onDonePressed() async {
    await _waitForIdle();
    if (!mounted) return;
    setState(() => _showingSummary = true);
  }

  void _continueScanning() {
    setState(() => _showingSummary = false);
  }

  void _closeWithResult() {
    _closing = true;
    Navigator.of(context).pop(
      ContinuousTankScanSessionResult(items: List.unmodifiable(_items)),
    );
  }

  Future<void> _onBack() async {
    await _waitForIdle();
    if (!mounted) return;
    if (_items.isEmpty) {
      Navigator.of(context).pop();
      return;
    }
    setState(() => _showingSummary = true);
  }

  Future<void> _addMockQr() async {
    final provider = widget.mockQrProvider;
    if (provider == null) return;
    await enqueueQr(provider());
  }

  Future<void> _addManualQr() async {
    final qr = _manualQrController.text.trim();
    if (qr.isEmpty) return;
    _manualQrController.clear();
    await enqueueQr(qr);
  }

  Rect _scanFrameRect(Size size) {
    final shortest = size.shortestSide;
    final frameSize = (shortest * 0.68).clamp(200.0, 300.0);
    final left = (size.width - frameSize) / 2;
    final top = (size.height - frameSize) / 2 - 48;
    return Rect.fromLTWH(left, top, frameSize, frameSize);
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) unawaited(_onBack());
      },
      child: TesScreenScaffold(
        title: widget.title,
        onRefresh: () async => setState(() {}),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => unawaited(_onBack()),
        ),
        body: _showingSummary ? _buildSummary() : _buildScannerBody(),
        bottomNavigationBar: _showingSummary
            ? TesBottomBar(
                child: Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: _continueScanning,
                        child: Text(widget.summaryContinueLabel),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton(
                        onPressed: _closeWithResult,
                        child: Text(widget.summaryCloseLabel),
                      ),
                    ),
                  ],
                ),
              )
            : TesBottomBar(
                child: FilledButton.icon(
                  onPressed: () => unawaited(_onDonePressed()),
                  icon: const Icon(Icons.check_circle_outline),
                  label: Text(
                    pendingCount > 0
                        ? '${widget.doneButtonLabel} (รอ $pendingCount)'
                        : widget.doneButtonLabel,
                  ),
                ),
              ),
      ),
    );
  }

  Widget _buildScannerBody() {
    return Column(
      children: [
        _statusBar(),
        Expanded(
          child: bypassHardwareScan ? _mockBody() : _cameraBody(),
        ),
      ],
    );
  }

  Widget _statusBar() {
    return Material(
      color: AppTheme.gray50,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              widget.hint,
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                _countChip('สำเร็จ', successCount, AppTheme.successDark),
                const SizedBox(width: 8),
                _countChip('ไม่สำเร็จ', failCount, AppTheme.error),
                const SizedBox(width: 8),
                _countChip('รอบันทึก', pendingCount, AppTheme.primary700),
              ],
            ),
            if (_flashMessage != null) ...[
              const SizedBox(height: 8),
              Text(
                _flashMessage!,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: AppTheme.prompt(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray900,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _countChip(String label, int count, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 8),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: color.withValues(alpha: 0.35)),
        ),
        child: Column(
          children: [
            Text(
              '$count',
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
            Text(
              label,
              style: AppTheme.prompt(fontSize: 11, color: color),
            ),
          ],
        ),
      ),
    );
  }

  Widget _mockBody() {
    return Padding(
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            'โหมดทดสอบ — ไม่เปิดกล้อง',
            style: AppTheme.prompt(
              fontSize: 15,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 12),
          if (widget.mockQrProvider != null)
            FilledButton.icon(
              onPressed: () => unawaited(_addMockQr()),
              icon: const Icon(Icons.qr_code_2),
              label: const Text('เพิ่มถังจำลอง'),
            ),
          const SizedBox(height: 12),
          TextField(
            controller: _manualQrController,
            decoration: const InputDecoration(
              labelText: 'กรอก QR ถัง',
              border: OutlineInputBorder(),
            ),
            textInputAction: TextInputAction.done,
            onSubmitted: (_) => unawaited(_addManualQr()),
          ),
          const SizedBox(height: 8),
          OutlinedButton(
            onPressed: () => unawaited(_addManualQr()),
            child: const Text('บันทึก QR ที่กรอก'),
          ),
          const SizedBox(height: 16),
          Expanded(child: _recentList()),
        ],
      ),
    );
  }

  Widget _cameraBody() {
    return LayoutBuilder(
      builder: (context, constraints) {
        final size = Size(constraints.maxWidth, constraints.maxHeight);
        final scanRect = _scanFrameRect(size);
        return Stack(
          fit: StackFit.expand,
          children: [
            MobileScanner(
              controller: _scanner,
              scanWindow: scanRect,
              errorBuilder: (context, error) {
                return Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Text(
                      'เปิดกล้องไม่ได้ — ตรวจสอบสิทธิ์กล้อง',
                      textAlign: TextAlign.center,
                      style: GoogleFonts.prompt(fontSize: 16),
                    ),
                  ),
                );
              },
              onDetect: (capture) {
                for (final barcode in capture.barcodes) {
                  final v = barcode.rawValue?.trim();
                  if (v != null && v.isNotEmpty) {
                    unawaited(enqueueQr(v));
                    return;
                  }
                }
              },
            ),
            IgnorePointer(
              child: CustomPaint(
                painter: _ContinuousScanMaskPainter(scanRect),
                size: size,
              ),
            ),
            Positioned(
              left: 24,
              right: 24,
              top: scanRect.bottom + 16,
              child: Text(
                'เลื่อน QR ให้อยู่ในกรอบ — สแกนต่อได้เลยโดยไม่ต้องกดซ้ำ',
                textAlign: TextAlign.center,
                style: GoogleFonts.prompt(
                  color: Colors.white,
                  fontSize: 14,
                  fontWeight: FontWeight.w500,
                  shadows: const [Shadow(color: Colors.black54, blurRadius: 8)],
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _buildSummary() {
    final failures = _items.where((e) => !e.success).toList();
    final successes = _items.where((e) => e.success).toList();
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(
          'สรุปรอบสแกน',
          style: AppTheme.prompt(fontSize: 18, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 8),
        Text(
          'สำเร็จ $successCount · ไม่สำเร็จ $failCount',
          style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray700),
        ),
        const SizedBox(height: 16),
        if (successes.isNotEmpty) ...[
          Text(
            'สำเร็จ',
            style: AppTheme.prompt(
              fontWeight: FontWeight.w600,
              color: AppTheme.successDark,
            ),
          ),
          const SizedBox(height: 8),
          ...successes.take(40).map(
                (e) => ListTile(
                  dense: true,
                  leading: const Icon(Icons.check_circle, color: Colors.green),
                  title: Text(e.qr, style: AppTheme.prompt(fontSize: 13)),
                ),
              ),
          if (successes.length > 40)
            Text(
              '… และอีก ${successes.length - 40} รายการ',
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
            ),
          const SizedBox(height: 12),
        ],
        if (failures.isNotEmpty) ...[
          Text(
            'ไม่สำเร็จ',
            style: AppTheme.prompt(
              fontWeight: FontWeight.w600,
              color: AppTheme.error,
            ),
          ),
          const SizedBox(height: 8),
          ...failures.map(
            (e) => ListTile(
              dense: true,
              leading: Icon(Icons.error_outline, color: AppTheme.error),
              title: Text(e.qr, style: AppTheme.prompt(fontSize: 13)),
              subtitle: Text(
                e.message,
                style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
              ),
            ),
          ),
        ],
        if (_items.isEmpty)
          Text(
            'ยังไม่มีรายการในรอบนี้',
            style: AppTheme.prompt(color: AppTheme.gray600),
          ),
      ],
    );
  }

  Widget _recentList() {
    if (_items.isEmpty) {
      return Text(
        'ยังไม่มีรายการ',
        style: AppTheme.prompt(color: AppTheme.gray600),
      );
    }
    final recent = _items.reversed.take(12).toList();
    return ListView.builder(
      itemCount: recent.length,
      itemBuilder: (context, i) {
        final e = recent[i];
        return ListTile(
          dense: true,
          leading: Icon(
            e.success ? Icons.check_circle : Icons.error_outline,
            color: e.success ? Colors.green : AppTheme.error,
          ),
          title: Text(e.qr, style: AppTheme.prompt(fontSize: 13)),
          subtitle: e.message.isEmpty
              ? null
              : Text(e.message, style: AppTheme.prompt(fontSize: 11)),
        );
      },
    );
  }
}

class _ContinuousScanMaskPainter extends CustomPainter {
  const _ContinuousScanMaskPainter(this.scanRect);

  final Rect scanRect;

  @override
  void paint(Canvas canvas, Size size) {
    final overlay = Path()..addRect(Offset.zero & size);
    final hole = Path()
      ..addRRect(
        RRect.fromRectAndRadius(scanRect, const Radius.circular(12)),
      );
    final mask = Path.combine(PathOperation.difference, overlay, hole);
    canvas.drawPath(
      mask,
      Paint()..color = Colors.black.withValues(alpha: 0.55),
    );
  }

  @override
  bool shouldRepaint(covariant _ContinuousScanMaskPainter oldDelegate) {
    return oldDelegate.scanRect != scanRect;
  }
}
