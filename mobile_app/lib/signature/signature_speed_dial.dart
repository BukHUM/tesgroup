import 'package:flutter/material.dart';
import 'package:flutter_speed_dial/flutter_speed_dial.dart';
import 'package:flutterapp/documents/imagesdoca5/imagesdoca5.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

/// Print-doc speed dial shown when all three signatures exist.
class SignaturePrintSpeedDial extends StatelessWidget {
  const SignaturePrintSpeedDial({
    super.key,
    required this.transectionId,
    required this.signCount,
  });

  final String transectionId;
  final int signCount;

  @override
  Widget build(BuildContext context) {
    if (signCount < 3) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.only(right: 18, bottom: 20),
      child: SpeedDial(
        animatedIcon: AnimatedIcons.menu_close,
        animatedIconTheme: const IconThemeData(size: 22.0),
        closeManually: false,
        curve: Curves.bounceIn,
        overlayColor: Colors.black,
        overlayOpacity: 0.5,
        onOpen: () => appDebugLog('OPENING DIAL'),
        onClose: () => appDebugLog('DIAL CLOSED'),
        tooltip: 'Speed Dial',
        heroTag: 'speed-dial-hero-tag',
        backgroundColor: AppTheme.success,
        foregroundColor: Colors.white,
        elevation: 8.0,
        shape: const CircleBorder(),
        children: [_printChild(context)],
      ),
    );
  }

  SpeedDialChild _printChild(BuildContext context) {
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
      onTap: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (BuildContext context) => ImagesDocA5Page(
              docno: transectionId,
              docname: 'doc02,doc03,doc04,doc05',
            ),
          ),
        );
      },
    );
  }
}
