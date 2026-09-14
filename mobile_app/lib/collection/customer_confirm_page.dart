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
  bool _canDeferPortal = false;
  bool _statusLoaded = false;
  Timer? _pollTimer;

  bool get _unlockSignature =>
      widget.purpose == CustomerConfirmPurpose.unlockSignature;

  @override
  void initState() {
    super.initState();
    _loadStatus();
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    _pinController.dispose();
    super.dispose();
  }

  Future<void> _loadStatus() async {
    try {
      final envelope = await _api.fetchStatus(widget.transactionId);
      if (!mounted || !envelope.success) {
        setState(() => _statusLoaded = true);
        return;
      }
      final data = envelope.data;
      if (data is Map) {
        setState(() {
          _canDeferPortal = data['can_defer_portal'] == true;
          _statusLoaded = true;
        });
        return;
      }
    } catch (_) {
      // โหลดสถานะไม่ได้ — ซ่อนปุ่ม defer จนกว่าจะรู้สิทธิ์
    }
    if (mounted) setState(() => _statusLoaded = true);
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

  Future<void> _deferPortalAndContinue() async {
    setState(() => _loading = true);
    try {
      final envelope = await _api.deferPortalConfirm(widget.transactionId);
      if (!mounted) return;
      if (!envelope.success) {
        await Services().alertOK(context, 'บันทึกไม่สำเร็จ', envelope.userMessage);
        return;
      }
      await Services().alertOK(
        context,
        'บันทึกแล้ว',
        'ลูกค้ายืนยันผ่านพอร์ทัลทีหลังได้ — ดำเนินการขั้นถัดไปและเช็คเอาท์ได้',
      );
      if (!mounted) return;
      setState(() => _confirmed = true);
      Navigator.of(context).pop(true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _onAbsentPressed() async {
    if (_waitingPortal || _loading) return;

    if (_canDeferPortal) {
      final choice = await showDialog<String>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('ลูกค้าไม่อยู่หน้างาน'),
          content: const Text(
            'โรงกำจัดอนุญาตให้ยืนยันพอร์ทัลทีหลังแล้ว\n\n'
            '• ไปงานถัดไป — บันทึกแล้วเช็คเอาท์ได้โดยไม่รอลูกค้า\n'
            '• รอที่หน้างาน — ถ้าลูกค้ากำลังเปิดพอร์ทัลอยู่ตอนนี้',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx),
              child: const Text('ยกเลิก'),
            ),
            TextButton(
              onPressed: () => Navigator.pop(ctx, 'wait'),
              child: const Text('รอที่หน้างาน'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, 'defer'),
              child: const Text('ไปงานถัดไป'),
            ),
          ],
        ),
      );
      if (!mounted) return;
      if (choice == 'defer') {
        await _deferPortalAndContinue();
      } else if (choice == 'wait') {
        await _startWaitingPortal();
      }
      return;
    }

    await _startWaitingPortal();
  }

  Future<void> _startWaitingPortal() async {
    if (_waitingPortal) return;
    setState(() => _waitingPortal = true);

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('รอลูกค้ายืนยันผ่านพอร์ทัล'),
        content: const Text(
          'แจ้งลูกค้าให้เข้าพอร์ทัลลูกค้า (หรือลิงก์ LINE) เพื่อตรวจสอบรูป/น้ำหนักและกรอก PIN\n\n'
          'แอปจะตรวจสอบสถานะอัตโนมัติเมื่อลูกค้ายืนยันแล้ว — ไม่ต้องลงลายเซ็นบนเครื่อง',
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
    final choice = await confirmPrintSlipVariant(context);
    if (!mounted || !choice.shouldPrint) return;
    final no = widget.parameters.refno.isNotEmpty
        ? widget.parameters.refno
        : widget.transactionId.toString();
    await openMobileReceiptPrint(context, docno: no, variant: choice);
  }

  String get _hintText {
    if (_canDeferPortal) {
      return _unlockSignature
          ? 'ลูกค้าอยู่หน้างาน: ให้ใส่ PIN แล้วลงลายเซ็นบนเครื่อง\n'
              'ลูกค้าไม่อยู่: กดปุ่มด้านล่าง — ไปงานถัดไปได้ (ยืนยันพอร์ทัลทีหลัง) หรือรอที่หน้างาน'
          : 'ลูกค้าอยู่หน้างาน: ให้กรอก PIN 6 หลักด้านล่าง\n'
              'ลูกค้าไม่อยู่: กดปุ่มด้านล่าง — ไปงานถัดไปได้ (ยืนยันพอร์ทัลทีหลัง) หรือรอที่หน้างาน';
    }
    return _unlockSignature
        ? 'ลูกค้าอยู่หน้างาน: ให้ใส่ PIN 6 หลัก แล้วลงลายเซ็นบนเครื่อง\n'
            'ลูกค้าไม่อยู่หน้างาน: กดปุ่มด้านล่าง — รอให้ลูกค้ายืนยันผ่านพอร์ทัล/LINE'
        : 'ลูกค้าอยู่หน้างาน: ให้กรอก PIN 6 หลักด้านล่าง\n'
            'ลูกค้าไม่อยู่หน้างาน: กดปุ่มด้านล่าง — รอให้ลูกค้ายืนยันผ่านพอร์ทัล/LINE';
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: _unlockSignature ? 'ลูกค้าใส่ PIN ก่อนเซ็นต์' : 'ลูกค้ายืนยัน PIN',
      onRefresh: () async {
        if (_waitingPortal) {
          await _pollPortalConfirm();
        } else {
          await _loadStatus();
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
                _hintText,
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 13,
                  color: AppTheme.warningDark,
                  height: 1.45,
                ),
              ),
            ),
            const SizedBox(height: 16),
            if (_loading || _waitingPortal || !_statusLoaded)
              const LinearProgressIndicator(),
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
              decoration: const InputDecoration(
                labelText: 'ลูกค้ากรอก PIN (อยู่หน้างาน)',
                border: OutlineInputBorder(),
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
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: (!_loading && !_confirmed && !_waitingPortal && _statusLoaded)
                  ? _onAbsentPressed
                  : null,
              icon: const Icon(Icons.language_outlined),
              label: Text(
                _canDeferPortal
                    ? 'ลูกค้าไม่อยู่หน้างาน — ไปงานถัดไป / รอพอร์ทัล'
                    : 'ลูกค้าไม่อยู่หน้างาน — รอยืนยันผ่านพอร์ทัล',
              ),
              style: OutlinedButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 14),
                foregroundColor: AppTheme.primary700,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
