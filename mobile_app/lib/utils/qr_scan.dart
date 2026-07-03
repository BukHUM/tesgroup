import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

/// Fullscreen QR / barcode scan — replaces deprecated `barcode_scan`.
Future<String?> scanBarcodeOrQr(BuildContext context) {
  return Navigator.of(context).push<String>(
    MaterialPageRoute(builder: (context) => const _BarcodeScanPage()),
  );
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

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: true,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop) return;
        _finish(null);
      },
      child: TesScreenScaffold(
        title: 'สแกน',
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded),
          onPressed: () => _finish(null),
        ),
        body: MobileScanner(
          controller: _controller,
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
                    const Text(
                      'เปิดกล้องไม่ได้',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'ตรวจสอบว่าอนุญาตกล้องให้แอป WTMS แล้ว\n(ตั้งค่า → แอป → สิทธิ์ → กล้อง)',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.grey.shade700),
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
      ),
    );
  }
}
