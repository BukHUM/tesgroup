import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/printpos/printreceipt.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class CustomerConfirmPage extends StatefulWidget {
  const CustomerConfirmPage({
    super.key,
    required this.parameters,
    required this.transactionId,
  });

  final HospitalsModel parameters;
  final int transactionId;

  @override
  State<CustomerConfirmPage> createState() => _CustomerConfirmPageState();
}

class _CustomerConfirmPageState extends State<CustomerConfirmPage> {
  final CollectionFlowApi _api = CollectionFlowApi();
  final _pinController = TextEditingController();
  bool _loading = false;
  bool _confirmed = false;

  @override
  void dispose() {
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
      final envelope = await _api.confirmPin(widget.transactionId, pin);
      if (!mounted) return;
      if (!envelope.success) {
        await Services().alertOK(context, 'ยืนยันไม่สำเร็จ', envelope.userMessage);
        return;
      }
      setState(() => _confirmed = true);
      await _offerPrint();
      if (mounted) {
        Navigator.of(context).pop(true);
      }
    } finally {
      if (mounted) setState(() => _loading = false);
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
    final sv = Services();
    sv.apiUrl = 'api/mobile/documents/a5?doc=receipt&no=${widget.parameters.refno.isNotEmpty ? widget.parameters.refno : widget.transactionId}';
    final envelope = await sv.getEnvelope(null);
    if (!mounted) return;
    if (envelope.success && envelope.data is List) {
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => PrintReceipt(List<Map<String, dynamic>>.from(
            (envelope.data as List).map((e) => Map<String, dynamic>.from(e as Map)),
          )),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ลูกค้ายืนยัน PIN',
      body: Padding(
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
            Text(
              'ให้ลูกค้ากรอก PIN 6 หลักที่โรงพยาบาลตั้งไว้\n(ตั้งโดยเจ้าหน้าที่โรงกำจัดในข้อมูลโรงพยาบาล)',
              textAlign: TextAlign.center,
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600, height: 1.45),
            ),
            const SizedBox(height: 20),
            if (_loading) const LinearProgressIndicator(),
            TextField(
              controller: _pinController,
              keyboardType: TextInputType.number,
              inputFormatters: [
                FilteringTextInputFormatter.digitsOnly,
                LengthLimitingTextInputFormatter(6),
              ],
              decoration: const InputDecoration(
                labelText: 'ลูกค้ากรอก PIN',
                border: OutlineInputBorder(),
              ),
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 24, letterSpacing: 8),
            ),
            const SizedBox(height: 16),
            TesGradientActionButton(
              label: 'ยืนยัน',
              onPressed: _submitPin,
              enabled: !_loading && !_confirmed,
              gradientColors: AppGradients.arrived,
            ),
          ],
        ),
      ),
    );
  }
}
