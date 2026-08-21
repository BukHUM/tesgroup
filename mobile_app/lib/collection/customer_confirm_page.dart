import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/printpos/receipt_print_nav.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// How the PIN page is used in the customer confirmation flow.
enum CustomerConfirmPurpose {
  /// โหมด PIN — ยืนยันปิดงานด้วย PIN
  completeWithPin,

  /// โหมดลายเซ็น — ใส่ PIN ก่อนเปิดแผ่นเซ็น (ยังไม่ปิดงาน)
  unlockSignature,
}

class CustomerConfirmPage extends StatefulWidget {
  const CustomerConfirmPage({
    super.key,
    required this.parameters,
    required this.transactionId,
    this.purpose = CustomerConfirmPurpose.completeWithPin,
  });

  final HospitalsModel parameters;
  final int transactionId;
  final CustomerConfirmPurpose purpose;

  @override
  State<CustomerConfirmPage> createState() => _CustomerConfirmPageState();
}

class _CustomerConfirmPageState extends State<CustomerConfirmPage> {
  final CollectionFlowApi _api = CollectionFlowApi();
  final _pinController = TextEditingController();
  bool _loading = false;
  bool _confirmed = false;
  bool _waitingPortal = false;
  Timer? _pollTimer;

  bool get _unlockSignature =>
      widget.purpose == CustomerConfirmPurpose.unlockSignature;

  @override
  void dispose() {
    _pollTimer?.cancel();
    _pinController.dispose();
    super.dispose();
  }

  Future<void> _submitPin() async {
    final pin = _pinController.text.trim();
    if (pin.length != 6) {
      await Services().alertOK(context, 'PIN', 'กรุณากรอก PIN 6 หลัก');
      return;
    }
    setState(() => _loading = true);
    try {
      double? lat;
      double? lng;
      try {
        final gps = await GeoLocateServices().getUserLocation();
        lat = gps.latitude;
        lng = gps.longitude;
      } catch (_) {
        // ยืนยันได้แม้ไม่มี GPS
      }

      final envelope = _unlockSignature
          ? await _api.verifyPinForSignature(
              widget.transactionId,
              pin,
              latitude: lat,
              longitude: lng,
            )
          : await _api.confirmPin(
              widget.transactionId,
              pin,
              latitude: lat,
              longitude: lng,
            );
      if (!mounted) return;
      if (!envelope.success) {
        await Services().alertOK(context, 'ยืนยันไม่สำเร็จ', envelope.userMessage);
        return;
      }
      if (_unlockSignature) {
        if (mounted) {
          Navigator.of(context).pop(true);
        }
        return;
      }
      await _onConfirmed();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _onConfirmed() async {
    setState(() => _confirmed = true);
    await _offerPrint();
    if (mounted) {
      Navigator.of(context).pop(true);
    }
  }

  Future<void> _startWaitingPortal() async {
    if (_waitingPortal || _unlockSignature) return;
    setState(() => _waitingPortal = true);

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('รอลูกค้ายืนยันผ่านพอร์ทัล'),
        content: const Text(
          'แจ้งลูกค้าให้เข้าพอร์ทัลลูกค้า (หรือลิงก์ LINE) เพื่อตรวจสอบรูป/น้ำหนักและกรอก PIN\n\n'
          'แอปจะตรวจสอบสถานะอัตโนมัติเมื่อลูกค้ายืนยันแล้ว',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('ยกเลิก')),
          TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('เริ่มรอ')),
        ],
      ),
    );

    if (!mounted) return;
    if (ok != true) {
      setState(() => _waitingPortal = false);
      return;
    }

    _pollTimer?.cancel();
    _pollTimer = Timer.periodic(const Duration(seconds: 5), (_) => _pollPortalConfirm());
    await _pollPortalConfirm();
  }

  Future<void> _pollPortalConfirm() async {
    if (!mounted || _confirmed) return;
    try {
      final envelope = await _api.fetchStatus(widget.transactionId);
      if (!mounted || !envelope.success) return;
      final data = envelope.data;
      if (data is! Map) return;
      if (data['confirmed'] == true) {
        _pollTimer?.cancel();
        await Services().alertOK(
          context,
          'ลูกค้ายืนยันแล้ว',
          data['confirmed_via'] == 'portal'
              ? 'ลูกค้ายืนยันน้ำหนักผ่านพอร์ทัลแล้ว — ดำเนินการขั้นถัดไปได้'
              : 'ลูกค้ายืนยันน้ำหนักแล้ว — ดำเนินการขั้นถัดไปได้',
        );
        await _onConfirmed();
      }
    } catch (_) {
      // รอบถัดไปลองใหม่
    }
  }

  Future<void> _offerPrint() async {
    final print = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('พิมพ์สลิป?'),
        content: const Text('ต้องการพิมพ์ใบเสร็จให้ลูกค้าตอนนี้หรือไม่'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('ไม่พิมพ์')),
          TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('พิมพ์')),
        ],
      ),
    );
    if (!mounted || print != true) return;
    final no = widget.parameters.refno.isNotEmpty
        ? widget.parameters.refno
        : widget.transactionId.toString();
    await openMobileReceiptPrint(context, docno: no);
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: _unlockSignature ? 'ลูกค้าใส่ PIN ก่อนเซ็นต์' : 'ลูกค้ายืนยัน PIN',
      onRefresh: () async {
        if (_waitingPortal) {
          await _pollPortalConfirm();
        } else {
          setState(() {});
        }
      },
      body: TesScrollableForRefresh(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              widget.parameters.hospitalname,
              textAlign: TextAlign.center,
              style: AppTheme.prompt(fontSize: 15),
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.warningContainer,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: AppTheme.warning),
              ),
              child: Text(
                _unlockSignature
                    ? 'ยื่นเครื่องให้ลูกค้าใส่ PIN 6 หลัก\n'
                        'เมื่อถูกต้องแล้วจะเปิดหน้าลงลายเซ็น — พนักงานอย่าเซ็นแทนลูกค้า'
                    : 'ลูกค้าอยู่หน้างาน: ให้กรอก PIN 6 หลักด้านล่าง\n'
                        'ลูกค้าไม่อยู่หน้างาน: กดปุ่มด้านล่าง — ลูกค้ายืนยันผ่านพอร์ทัล/LINE ได้',
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 13,
                  color: AppTheme.warningDark,
                  height: 1.45,
                ),
              ),
            ),
            const SizedBox(height: 16),
            if (_loading || _waitingPortal) const LinearProgressIndicator(),
            if (_waitingPortal)
              Padding(
                padding: const EdgeInsets.only(top: 8, bottom: 8),
                child: Text(
                  'กำลังรอลูกค้ายืนยันผ่านพอร์ทัล...',
                  textAlign: TextAlign.center,
                  style: AppTheme.prompt(fontSize: 13, color: AppTheme.primary600),
                ),
              ),
            TextField(
              controller: _pinController,
              keyboardType: TextInputType.number,
              obscureText: true,
              obscuringCharacter: '●',
              enableSuggestions: false,
              autocorrect: false,
              inputFormatters: [
                FilteringTextInputFormatter.digitsOnly,
                LengthLimitingTextInputFormatter(6),
              ],
              decoration: InputDecoration(
                labelText: _unlockSignature
                    ? 'ลูกค้ากรอก PIN'
                    : 'ลูกค้ากรอก PIN (อยู่หน้างาน)',
                border: const OutlineInputBorder(),
              ),
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 24, letterSpacing: 8),
              enabled: !_loading && !_confirmed && !_waitingPortal,
            ),
            const SizedBox(height: 16),
            TesGradientActionButton(
              label: _unlockSignature
                  ? 'ถัดไป — ลงลายเซ็น'
                  : 'ยืนยัน (ลูกค้าอยู่หน้างาน)',
              onPressed: _submitPin,
              enabled: !_loading && !_confirmed && !_waitingPortal,
              gradientColors: AppGradients.arrived,
            ),
            if (!_unlockSignature) ...[
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: _startWaitingPortal,
                icon: const Icon(Icons.language_outlined),
                label: const Text('ลูกค้าไม่อยู่หน้างาน — รอยืนยันผ่านพอร์ทัล'),
                style: OutlinedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  foregroundColor: AppTheme.primary700,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
