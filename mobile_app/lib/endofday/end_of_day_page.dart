import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.page.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// End of day: scan equipment return + clock-out cards.
class EndOfDayPage extends StatefulWidget {
  const EndOfDayPage({super.key, this.userinfo});

  final dynamic userinfo;

  @override
  State<EndOfDayPage> createState() => _EndOfDayPageState();
}

class _EndOfDayPageState extends State<EndOfDayPage> {
  final List<String> _scanned = <String>[];
  bool _submitting = false;

  Future<void> _scanClockOut() async {
    final code = await scanBarcodeOrQr(context);
    if (code == null || code.isEmpty || !mounted) return;
    setState(() => _submitting = true);
    try {
      final sv = Services();
      sv.apiUrl = 'api/checkin/checkout';
      final res = await sv.postData({'qrcode': code}, context, null);
      if (!mounted) return;
      if (res is Map && res['fnsuccess'] == 'true') {
        setState(() => _scanned.add(code));
      } else {
        final msg = res is Map ? '${res['message'] ?? ''}' : '';
        await Services().alertOK(context, 'สแกนไม่สำเร็จ', msg);
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _scanEquipmentReturn() async {
    await Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => CheckInPrepare(userinfo: widget.userinfo)),
    );
  }

  Future<void> _finishDay() async {
    final sv = Services();
    sv.apiUrl = 'api/auth/logout';
    await sv.postData({}, context, null);
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const Login(skipAutoImeiLogin: true)),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ปิดงาน / คืนอุปกรณ์',
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('1. สแกนอุปกรณ์คืน (รถ ชั่ง เครื่องพิมพ์ ฯลฯ)', style: AppTheme.prompt(fontSize: 14)),
            const SizedBox(height: 8),
            TesGradientActionButton(
              label: 'สแกนอุปกรณ์คืน',
              onPressed: _scanEquipmentReturn,
              gradientColors: AppGradients.homeMenuCheckIn,
            ),
            const SizedBox(height: 24),
            Text('2. สแกนบัตรออกงาน (คนขับ + เก็บขน)', style: AppTheme.prompt(fontSize: 14)),
            if (_submitting) const LinearProgressIndicator(),
            const SizedBox(height: 8),
            TesGradientActionButton(
              label: 'สแกนบัตรออกงาน',
              onPressed: _submitting ? () {} : _scanClockOut,
              enabled: !_submitting,
              gradientColors: AppGradients.checkout,
            ),
            if (_scanned.isNotEmpty) ...[
              const SizedBox(height: 12),
              Text('สแกนแล้ว: ${_scanned.length} รายการ', style: AppTheme.prompt(fontSize: 13)),
            ],
            const Spacer(),
            TesGradientActionButton(
              label: 'จบวัน — ออกจากระบบ',
              onPressed: _finishDay,
              gradientColors: AppGradients.damage,
            ),
          ],
        ),
      ),
    );
  }
}
