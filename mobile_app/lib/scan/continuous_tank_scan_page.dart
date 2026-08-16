import 'dart:async';
import 'dart:collection';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_qr_kind.dart';
import 'package:flutterapp/scan/continuous_tank_scan_models.dart';
import 'package:flutterapp/scan/scan_beep.dart';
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
  String doneButtonLabel = 'เสร็จ',
  String Function()? mockQrProvider,
  Duration duplicateDebounce = const Duration(milliseconds: 1500),
  dynamic userinfo,
  bool showPrepareCategoryStats = false,
  // Kept for call-site compatibility (summary UI removed).
  String summaryContinueLabel = '',
  String summaryCloseLabel = '',
}) {
  return Navigator.of(context).push<ContinuousTankScanSessionResult>(
    MaterialPageRoute(
      builder: (_) => ContinuousTankScanPage(
        title: title,
        hint: hint,
        processQr: processQr,
        doneButtonLabel: doneButtonLabel,
        mockQrProvider: mockQrProvider,
        duplicateDebounce: duplicateDebounce,
        userinfo: userinfo,
        showPrepareCategoryStats: showPrepareCategoryStats,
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
    this.doneButtonLabel = 'เสร็จ',
    this.mockQrProvider,
    this.duplicateDebounce = const Duration(milliseconds: 1500),
    this.userinfo,
    this.showPrepareCategoryStats = false,
  });

  final String title;
  final String hint;
  final ContinuousTankScanProcessor processQr;
  final String doneButtonLabel;
  final String Function()? mockQrProvider;
  final Duration duplicateDebounce;
  final dynamic userinfo;
  final bool showPrepareCategoryStats;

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

  /// Bumps when items / pending / processing change — status bar + mock list only.
  final ValueNotifier<int> _sessionTick = ValueNotifier<int>(0);
  final ValueNotifier<_ScanBanner?> _banner = ValueNotifier<_ScanBanner?>(null);
  final ValueNotifier<Offset?> _focusPoint = ValueNotifier<Offset?>(null);

  bool _processing = false;
  bool _closing = false;
  Timer? _bannerTimer;
  Timer? _focusIndicatorTimer;

  bool get bypassHardwareScan =>
      MobileAppPolicy.bypassHardwareScan(widget.userinfo);

  int get successCount => _items.where((e) => e.success).length;
  int get failCount => _items.where((e) => !e.success).length;
  int get pendingCount => _pending.length + (_processing ? 1 : 0);

  int countPrepareKind(String kind) => _items
      .where((e) => e.success && _resolvedKind(e) == kind)
      .length;

  String _resolvedKind(ContinuousTankScanItem e) {
    final k = (e.kind ?? '').trim();
    if (k.isNotEmpty) return k;
    return guessPrepareQrKind(e.qr);
  }

  List<ContinuousTankScanItem> get itemsForTest =>
      List<ContinuousTankScanItem>.unmodifiable(_items);

  void _notifySessionUi() {
    _sessionTick.value++;
  }

  MobileScannerController get _scanner {
    return _controller ??= MobileScannerController(
      detectionSpeed: DetectionSpeed.unrestricted,
      // Small timeout cuts per-frame CPU while keeping continuous scan feel.
      detectionTimeoutMs: 250,
      formats: const [BarcodeFormat.qrCode],
      autoZoom: true,
    );
  }

  @override
  void dispose() {
    _bannerTimer?.cancel();
    _focusIndicatorTimer?.cancel();
    _sessionTick.dispose();
    _banner.dispose();
    _focusPoint.dispose();
    _controller?.dispose();
    super.dispose();
  }

  /// In-page banner (same visual language as app Flushbar) — ไม่เปิด route ใหม่
  void _notify({
    required String title,
    required String message,
    required Color background,
  }) {
    _bannerTimer?.cancel();
    if (!mounted) return;
    _banner.value = _ScanBanner(
      title: title,
      message: message,
      background: background,
    );
    _bannerTimer = Timer(const Duration(milliseconds: 1800), () {
      if (!mounted) return;
      _banner.value = null;
    });
  }

  Future<void>? _activeDrain;

  /// Enqueue a raw QR for background save (used by camera + tests + mock).
  Future<void> enqueueQr(String raw) async {
    final qr = raw.trim();
    if (qr.isEmpty || _closing) return;

    final now = DateTime.now();
    final last = _lastSeenAt[qr];
    if (last != null && now.difference(last) < widget.duplicateDebounce) {
      return;
    }
    _lastSeenAt[qr] = now;

    if (_seenThisSession.contains(qr)) {
      unawaited(ScanBeep.playFail());
      _notify(
        title: 'สแกนซ้ำ',
        message: qr,
        background: const Color(0xFFB45309),
      );
      return;
    }

    _seenThisSession.add(qr);
    _pending.add(qr);
    _notifySessionUi();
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
    _notifySessionUi();
    try {
      while (_pending.isNotEmpty && mounted && !_closing) {
        final qr = _pending.removeFirst();
        _notifySessionUi();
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
          unawaited(ScanBeep.playSuccess());
          _notify(
            title: 'สำเร็จ',
            message: item.qr,
            background: AppTheme.successDark,
          );
        } else {
          unawaited(ScanBeep.playFail());
          final msg = item.message.isNotEmpty ? item.message : item.qr;
          _notify(
            title: _failBannerTitle(msg),
            message: msg,
            background: AppTheme.error,
          );
          _seenThisSession.remove(qr);
          _lastSeenAt.remove(qr);
        }
        _notifySessionUi();
      }
    } finally {
      _processing = false;
      if (mounted) _notifySessionUi();
    }
  }

  Future<void> _waitForIdle() async {
    while (mounted && (_processing || _pending.isNotEmpty)) {
      await Future<void>.delayed(const Duration(milliseconds: 50));
    }
  }

  void _closeWithResult() {
    _closing = true;
    _bannerTimer?.cancel();
    if (_items.isEmpty) {
      Navigator.of(context).pop();
      return;
    }
    Navigator.of(context).pop(
      ContinuousTankScanSessionResult(items: List.unmodifiable(_items)),
    );
  }

  Future<void> _finishAndReturn() async {
    await _waitForIdle();
    if (!mounted) return;
    _closeWithResult();
  }

  Future<void> _addMockQr() async {
    final provider = widget.mockQrProvider;
    if (provider == null) return;
    await enqueueQr(provider());
  }

  String _failBannerTitle(String message) {
    final msg = message.trim();
    if (msg.contains('สแกนลงแล้ว') || msg.contains('สแกนซ้ำ')) {
      return 'สแกนถังซ้ำ';
    }
    if (msg.contains('ไม่ได้สแกนขึ้นรถ') ||
        msg.contains('ไม่อยู่บนรถ') ||
        msg.contains('ไม่อยู่ในรถ')) {
      return 'ถังไม่ได้ขึ้นรถ';
    }
    if (msg.contains('สายอื่น') || msg.contains('ไม่ตรงสาย')) {
      return 'ถังของสายอื่น';
    }
    if (msg.contains('ทีมอื่น') || msg.contains('ถูกทีม')) {
      return 'ถังทีมอื่นถืออยู่';
    }
    if (msg.contains('ซ่อม') ||
        msg.contains('หยุดใช้งาน') ||
        msg.contains('ใช้ไม่ได้')) {
      return 'ถังใช้ไม่ได้';
    }
    if (msg.contains('ลูกค้า') || msg.contains('หน้างานแล้ว')) {
      return 'ถังอยู่ที่หน้างานแล้ว';
    }
    if (msg.contains('โรงกำจัด')) {
      return 'ถังอยู่ที่โรงกำจัด';
    }
    if (msg.contains('โรงพยาบาล') &&
        (msg.contains('ไม่ตรง') || msg.contains('ไม่ใช่'))) {
      return 'ถังไม่ตรงโรงพยาบาล';
    }
    return 'ไม่สำเร็จ';
  }

  Rect _scanFrameRect(Size size) {
    final shortest = size.shortestSide;
    final frameSize = (shortest * 0.68).clamp(200.0, 300.0);
    final left = (size.width - frameSize) / 2;
    final top = (size.height - frameSize) / 2 - 48;
    return Rect.fromLTWH(left, top, frameSize, frameSize);
  }

  Future<void> _focusAtLocalPoint(Offset local, Size viewSize) async {
    if (viewSize.width <= 0 || viewSize.height <= 0) return;
    final nx = (local.dx / viewSize.width).clamp(0.0, 1.0);
    final ny = (local.dy / viewSize.height).clamp(0.0, 1.0);
    try {
      await _scanner.setFocusPoint(Offset(nx, ny));
      HapticFeedback.selectionClick();
    } catch (e, st) {
      unawaited(
        AppFileLogger.instance.log(
          'continuous-tank-scan focus error: $e\n$st',
          level: 'W',
          enqueueRemote: false,
        ),
      );
    }
    if (!mounted) return;
    _focusIndicatorTimer?.cancel();
    _focusPoint.value = local;
    _focusIndicatorTimer = Timer(const Duration(milliseconds: 700), () {
      if (!mounted) return;
      _focusPoint.value = null;
    });
  }

  Future<void> _focusScanFrameCenter(Size viewSize, Rect scanRect) {
    return _focusAtLocalPoint(scanRect.center, viewSize);
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) unawaited(_finishAndReturn());
      },
      child: TesScreenScaffold(
        title: widget.title,
        onRefresh: () async => _notifySessionUi(),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => unawaited(_finishAndReturn()),
        ),
        body: Column(
          children: [
            ValueListenableBuilder<int>(
              valueListenable: _sessionTick,
              builder: (context, _, __) => _statusBar(),
            ),
            Expanded(
              child: Stack(
                fit: StackFit.expand,
                children: [
                  bypassHardwareScan ? _mockBody() : _cameraBody(),
                  ValueListenableBuilder<_ScanBanner?>(
                    valueListenable: _banner,
                    builder: (context, banner, _) {
                      if (banner == null) return const SizedBox.shrink();
                      return _feedbackBanner(banner);
                    },
                  ),
                ],
              ),
            ),
          ],
        ),
        bottomNavigationBar: ValueListenableBuilder<int>(
          valueListenable: _sessionTick,
          builder: (context, _, __) {
            return TesBottomBar(
              child: FilledButton.icon(
                onPressed: () => unawaited(_finishAndReturn()),
                icon: const Icon(Icons.check_circle_outline),
                label: Text(
                  pendingCount > 0
                      ? '${widget.doneButtonLabel} (รอ $pendingCount)'
                      : widget.doneButtonLabel,
                ),
              ),
            );
          },
        ),
      ),
    );
  }

  Widget _feedbackBanner(_ScanBanner banner) {
    return Positioned(
      left: AppTheme.screenPaddingH,
      right: AppTheme.screenPaddingH,
      top: 8,
      child: Material(
        elevation: 6,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        color: banner.background,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                banner.title,
                style: AppTheme.prompt(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                  fontSize: 15,
                ),
              ),
              if (banner.message.isNotEmpty) ...[
                const SizedBox(height: 2),
                Text(
                  banner.message,
                  maxLines: 3,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.prompt(color: Colors.white, fontSize: 13),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _statusBar() {
    final hint = widget.hint.trim();
    return Material(
      color: AppTheme.gray50,
      child: Padding(
        padding: EdgeInsets.fromLTRB(
          12,
          widget.showPrepareCategoryStats || hint.isEmpty ? 8 : 10,
          12,
          8,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (!widget.showPrepareCategoryStats && hint.isNotEmpty) ...[
              Text(
                hint,
                style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
              ),
              const SizedBox(height: 8),
            ],
            if (widget.showPrepareCategoryStats)
              Row(
                children: [
                  _categoryChip(
                    icon: Icons.badge_outlined,
                    label: 'ทีมงาน',
                    count: countPrepareKind(CheckInPrepareQrKind.employee),
                    color: AppTheme.primary700,
                  ),
                  const SizedBox(width: 6),
                  _categoryChip(
                    icon: Icons.local_shipping_outlined,
                    label: 'รถเก็บขน',
                    count: countPrepareKind(CheckInPrepareQrKind.car),
                    color: const Color(0xFF0369A1),
                  ),
                  const SizedBox(width: 6),
                  _categoryChip(
                    icon: Icons.delete_outline,
                    label: 'ถัง',
                    count: countPrepareKind(CheckInPrepareQrKind.tank),
                    color: AppTheme.successDark,
                  ),
                  const SizedBox(width: 6),
                  _categoryChip(
                    icon: Icons.build_outlined,
                    label: 'อุปกรณ์',
                    count: countPrepareKind(CheckInPrepareQrKind.equipment),
                    color: const Color(0xFFB45309),
                  ),
                ],
              )
            else
              Row(
                children: [
                  _countChip('สำเร็จ', successCount, AppTheme.successDark),
                  const SizedBox(width: 8),
                  _countChip('ไม่สำเร็จ', failCount, AppTheme.error),
                  const SizedBox(width: 8),
                  _countChip('รอบันทึก', pendingCount, AppTheme.primary700),
                ],
              ),
          ],
        ),
      ),
    );
  }

  Widget _categoryChip({
    required IconData icon,
    required String label,
    required int count,
    required Color color,
  }) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: color.withValues(alpha: 0.35)),
        ),
        child: Column(
          children: [
            Icon(icon, size: 18, color: color),
            const SizedBox(height: 2),
            Text(
              '$count',
              style: AppTheme.prompt(
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.prompt(fontSize: 10, color: color),
            ),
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
            'ไม่เปิดกล้อง — กดสุ่มถังในระบบได้',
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
              label: const Text('สุ่มถังในระบบ'),
            ),
          const SizedBox(height: 16),
          Expanded(
            child: ValueListenableBuilder<int>(
              valueListenable: _sessionTick,
              builder: (context, _, __) => _recentList(),
            ),
          ),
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
            Positioned.fromRect(
              rect: scanRect,
              child: GestureDetector(
                behavior: HitTestBehavior.opaque,
                onTapUp: (details) {
                  // Tap inside frame → focus at that point (center of frame if near middle).
                  final globalInView = Offset(
                    scanRect.left + details.localPosition.dx,
                    scanRect.top + details.localPosition.dy,
                  );
                  unawaited(_focusAtLocalPoint(globalInView, size));
                },
                onDoubleTap: () {
                  unawaited(_focusScanFrameCenter(size, scanRect));
                },
                child: const ColoredBox(color: Colors.transparent),
              ),
            ),
            ValueListenableBuilder<Offset?>(
              valueListenable: _focusPoint,
              builder: (context, focus, _) {
                if (focus == null) return const SizedBox.shrink();
                return Positioned(
                  left: focus.dx - 28,
                  top: focus.dy - 28,
                  child: IgnorePointer(
                    child: Container(
                      width: 56,
                      height: 56,
                      decoration: BoxDecoration(
                        border: Border.all(color: Colors.white, width: 1.5),
                        borderRadius: BorderRadius.circular(8),
                      ),
                    ),
                  ),
                );
              },
            ),
            Positioned(
              left: 24,
              right: 24,
              top: scanRect.bottom + 16,
              child: Text(
                'เลื่อน QR ให้อยู่ในกรอบ — แตะกลางกรอบเพื่อโฟกัส',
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

class _ScanBanner {
  const _ScanBanner({
    required this.title,
    required this.message,
    required this.background,
  });

  final String title;
  final String message;
  final Color background;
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
