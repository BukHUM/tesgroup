import 'package:flutter/material.dart';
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

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'สแกน',
      body: MobileScanner(
        controller: _controller,
        onDetect: (capture) {
          for (final barcode in capture.barcodes) {
            final v = barcode.rawValue;
            if (v != null && v.isNotEmpty) {
              _controller.stop();
              Navigator.of(context).pop<String>(v);
              return;
            }
          }
        },
      ),
    );
  }
}
