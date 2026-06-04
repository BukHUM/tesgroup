import 'package:flutter/material.dart';
import 'package:flutter_speed_dial/flutter_speed_dial.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

/// FAB speed dial: scan QR or print documents when signed.
class HosptransectionSpeedDial extends StatelessWidget {
  const HosptransectionSpeedDial({
    super.key,
    required this.signCount,
    required this.onScanQr,
    required this.onPrintDocuments,
  });

  final int signCount;
  final VoidCallback onScanQr;
  final VoidCallback onPrintDocuments;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(right: 18, bottom: 20),
      child: SpeedDial(
        animatedIcon: AnimatedIcons.menu_close,
        animatedIconTheme: const IconThemeData(size: 22),
        closeManually: false,
        curve: Curves.bounceIn,
        overlayColor: Colors.black,
        overlayOpacity: 0.5,
        onOpen: () => appDebugLog('OPENING DIAL'),
        onClose: () => appDebugLog('DIAL CLOSED'),
        tooltip: 'Speed Dial',
        heroTag: 'hosptransection-speed-dial',
        backgroundColor: AppTheme.success,
        foregroundColor: Colors.white,
        elevation: 8,
        shape: const CircleBorder(),
        children: _children(),
      ),
    );
  }

  List<SpeedDialChild> _children() {
    if (signCount < 2) {
      return [_scanChild()];
    }
    return [_printChild()];
  }

  SpeedDialChild _scanChild() {
    return SpeedDialChild(
      child: Image.asset('images/qrcode24.png'),
      backgroundColor: AppTheme.primary700,
      label: 'สแกนโค้ด',
      labelStyle: AppTheme.prompt(fontSize: 18),
      onTap: onScanQr,
    );
  }

  SpeedDialChild _printChild() {
    return SpeedDialChild(
      child: Image.asset('images/print_black.png'),
      backgroundColor: Colors.white,
      labelWidget: Container(
        padding: const EdgeInsets.fromLTRB(15, 5, 15, 8),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(10),
          color: Colors.white,
        ),
        child: const Text('พิมพ์เอกสาร'),
      ),
      onTap: onPrintDocuments,
    );
  }
}
