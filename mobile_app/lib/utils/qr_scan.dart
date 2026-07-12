import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

/// Fullscreen QR / barcode scan — replaces deprecated `barcode_scan`.
Future<String?> scanBarcodeOrQr(BuildContext context) {
  return Navigator.of(context).push<String>(
    MaterialPageRoute(builder: (context) => const _BarcodeScanPage()),
  );
}

/// Training mode: return [mockCode] without opening the camera.
/// Otherwise opens the scanner. When cancelled/empty and [fallbackWhenEmpty]
/// is set (emulator mock path), returns that fallback.
Future<String?> scanBarcodeOrQrPreferringMock(
  BuildContext context, {
  required String mockCode,
  String toastLabel = 'QR จำลอง',
  String? fallbackWhenEmpty,
  dynamic userinfo,
}) async {
  if (MobileAppPolicy.bypassHardwareScan(userinfo)) {
    // Mode shown via persistent [MobileDemoBanner] — no scan-time toast.
    unawaited(
      AppFileLogger.instance.log(
        'qr-scan: training mock=$toastLabel code=$mockCode',
        level: 'I',
        enqueueRemote: false,
      ),
    );
    return mockCode;
  }

  final scanned = await scanBarcodeOrQr(context);
  final code = scanned?.trim() ?? '';
  if (code.isNotEmpty) {
    return code;
  }
  if (fallbackWhenEmpty != null &&
      fallbackWhenEmpty.isNotEmpty &&
      !Services().runOnMobliePhone) {
    return fallbackWhenEmpty;
  }
  return code.isEmpty ? null : code;
}

class _BarcodeScanPage extends StatefulWidget {
  const _BarcodeScanPage();

  @override
  State<_BarcodeScanPage> createState() => _BarcodeScanPageState();
}

class _BarcodeScanPageState extends State<_BarcodeScanPage> {
  final MobileScannerController _controller = MobileScannerController();
  bool _handled = false;

  void _finish(String? value) {
    if (_handled || !mounted) return;
    _handled = true;
    unawaited(
      AppFileLogger.instance.log(
        'qr-scan: ${value == null || value.isEmpty ? 'cancelled' : 'ok len=${value.length}'}',
        level: 'I',
        enqueueRemote: false,
      ),
    );
    Navigator.of(context).pop<String>(value);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Rect _scanFrameRect(Size size) {
    final shortest = size.shortestSide;
    final frameSize = (shortest * 0.72).clamp(220.0, 320.0);
    final left = (size.width - frameSize) / 2;
    final top = (size.height - frameSize) / 2 - 28;
    return Rect.fromLTWH(left, top, frameSize, frameSize);
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: true,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop) return;
        _finish(null);
      },
      child: TesScreenScaffold(
        title: 'สแกน QR Code',
        onRefresh: () async => setState(() {}),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => _finish(null),
        ),
        body: LayoutBuilder(
          builder: (context, constraints) {
            final size = Size(constraints.maxWidth, constraints.maxHeight);
            final scanRect = _scanFrameRect(size);

            return Stack(
              fit: StackFit.expand,
              children: [
                MobileScanner(
                  controller: _controller,
                  scanWindow: scanRect,
                  errorBuilder: (context, error) {
                    unawaited(
                      AppFileLogger.instance.log(
                        'qr-scan camera error: $error',
                        level: 'E',
                        enqueueRemote: false,
                      ),
                    );
                    return Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(Icons.videocam_off, size: 48),
                            const SizedBox(height: 16),
                            Text(
                              'เปิดกล้องไม่ได้',
                              textAlign: TextAlign.center,
                              style: GoogleFonts.prompt(
                                fontSize: 18,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              'ตรวจสอบว่าอนุญาตกล้องให้แอป WTMS แล้ว\n(ตั้งค่า → แอป → สิทธิ์ → กล้อง)',
                              textAlign: TextAlign.center,
                              style: GoogleFonts.prompt(
                                color: AppTheme.gray600,
                              ),
                            ),
                            const SizedBox(height: 16),
                            FilledButton(
                              onPressed: () => _finish(null),
                              child: const Text('กลับ'),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                  onDetect: (capture) {
                    if (_handled) return;
                    for (final barcode in capture.barcodes) {
                      final v = barcode.rawValue?.trim();
                      if (v != null && v.isNotEmpty) {
                        unawaited(_controller.stop());
                        _finish(v);
                        return;
                      }
                    }
                  },
                ),
                IgnorePointer(
                  child: CustomPaint(
                    painter: _QrScanMaskPainter(scanRect),
                    size: size,
                  ),
                ),
                IgnorePointer(
                  child: _QrScanCornerFrame(scanRect: scanRect),
                ),
                Positioned(
                  left: 24,
                  right: 24,
                  top: scanRect.bottom + 20,
                  child: Text(
                    'เลื่อน QR Code ให้อยู่ในกรอบสี่เหลี่ยม\nระบบจะอ่านอัตโนมัติเมื่อโฟกัสชัด',
                    textAlign: TextAlign.center,
                    style: GoogleFonts.prompt(
                      color: Colors.white,
                      fontSize: 14,
                      fontWeight: FontWeight.w500,
                      height: 1.45,
                      shadows: const [
                        Shadow(
                          color: Colors.black54,
                          blurRadius: 8,
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _QrScanMaskPainter extends CustomPainter {
  const _QrScanMaskPainter(this.scanRect);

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
  bool shouldRepaint(covariant _QrScanMaskPainter oldDelegate) {
    return oldDelegate.scanRect != scanRect;
  }
}

class _QrScanCornerFrame extends StatelessWidget {
  const _QrScanCornerFrame({required this.scanRect});

  final Rect scanRect;

  static const double _cornerLen = 28;
  static const double _stroke = 4;

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        _corner(scanRect.topLeft, true, true),
        _corner(scanRect.topRight, false, true),
        _corner(scanRect.bottomLeft, true, false),
        _corner(scanRect.bottomRight, false, false),
      ],
    );
  }

  Widget _corner(Offset origin, bool left, bool top) {
    final dx = left ? 0.0 : -_cornerLen;
    final dy = top ? 0.0 : -_cornerLen;

    return Positioned(
      left: origin.dx + dx,
      top: origin.dy + dy,
      child: SizedBox(
        width: _cornerLen,
        height: _cornerLen,
        child: CustomPaint(
          painter: _QrCornerPainter(
            left: left,
            top: top,
            color: AppTheme.primary400,
            strokeWidth: _stroke,
          ),
        ),
      ),
    );
  }
}

class _QrCornerPainter extends CustomPainter {
  const _QrCornerPainter({
    required this.left,
    required this.top,
    required this.color,
    required this.strokeWidth,
  });

  final bool left;
  final bool top;
  final Color color;
  final double strokeWidth;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..strokeWidth = strokeWidth
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round;

    final path = Path();
    if (left && top) {
      path.moveTo(0, size.height);
      path.lineTo(0, 0);
      path.lineTo(size.width, 0);
    } else if (!left && top) {
      path.moveTo(0, 0);
      path.lineTo(size.width, 0);
      path.lineTo(size.width, size.height);
    } else if (left && !top) {
      path.moveTo(0, 0);
      path.lineTo(0, size.height);
      path.lineTo(size.width, size.height);
    } else {
      path.moveTo(size.width, 0);
      path.lineTo(size.width, size.height);
      path.lineTo(0, size.height);
    }
    canvas.drawPath(path, paint);
  }

  @override
  bool shouldRepaint(covariant _QrCornerPainter oldDelegate) => false;
}
