import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_print_error.dart';
import 'package:flutterapp/printpos/thermal_printer_service.dart';
import 'package:flutterapp/printpos/thermal_receipt_share_pdf.dart';
import 'package:flutterapp/printpos/thermal_receipt_ticket.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:share_plus/share_plus.dart';

/// Thermal Bluetooth ESC/POS (58mm) + PNG preview + PDF share.
class PrintReceipt extends StatefulWidget {
  final List<Map<String, dynamic>> data;

  const PrintReceipt(this.data, {super.key});

  @override
  State<PrintReceipt> createState() => _PrintReceiptState();
}

class _PrintReceiptState extends State<PrintReceipt> {
  final ThermalPrinterService _printerService = ThermalPrinterService();

  List<BluetoothDevice> _devices = [];
  String? _devicesMessage;
  bool _loadingDevices = true;
  bool _printing = false;
  bool _sharing = false;
  bool _showAllBonded = false;
  Map<String, dynamic>? _thermal;

  @override
  void initState() {
    super.initState();
    _thermal = _extractThermal(widget.data);
    printFlowLog(
      'print_page_open',
      null,
      'I',
      {
        if (_docno.isNotEmpty) 'docno': _docno,
        'has_thermal': _thermal != null,
        'has_preview': _previewBytes() != null,
      },
    );
    _loadDevices();
  }

  Map<String, dynamic>? _extractThermal(List<Map<String, dynamic>> rows) {
    if (rows.isEmpty) return null;
    final first = rows.first;
    if (first.containsKey('HOS_NAME') || first.containsKey('DETAIL_WEIGHT')) {
      return Map<String, dynamic>.from(first);
    }
    return null;
  }

  String get _docno {
    if (widget.data.isEmpty) return '';
    return widget.data.first['docno']?.toString() ?? '';
  }

  Uint8List? _previewBytes() {
    if (widget.data.isEmpty) return null;
    final fromRow = widget.data.first['preview_png_base64']?.toString();
    final fromThermal = _thermal?['preview_png_base64']?.toString();
    final b64 = (fromThermal != null && fromThermal.isNotEmpty)
        ? fromThermal
        : fromRow;
    if (b64 == null || b64.isEmpty) return null;
    try {
      return base64Decode(b64);
    } catch (_) {
      return null;
    }
  }

  Future<void> _loadDevices() async {
    setState(() {
      _loadingDevices = true;
      _devicesMessage = null;
    });
    final devices = await _printerService.listBondedDevices(
      slipPrintersOnly: !_showAllBonded,
    );
    if (!mounted) return;
    setState(() {
      _devices = devices;
      _loadingDevices = false;
      if (devices.isEmpty) {
        _devicesMessage = _showAllBonded
            ? 'ไม่พบอุปกรณ์ Bluetooth ที่จับคู่แล้ว — จับคู่ใน Settings ก่อน'
            : 'ไม่พบเครื่องพิมพ์สลิปที่จับคู่แล้ว — ตรวจชื่อเครื่องพิมพ์ '
                'หรือกด「แสดงอุปกรณ์ที่จับคู่ทั้งหมด」';
      }
    });
  }

  Future<void> _toggleShowAllBonded() async {
    setState(() => _showAllBonded = !_showAllBonded);
    await _loadDevices();
  }

  Future<void> _printTo(BluetoothDevice device) async {
    final thermal = _thermal;
    if (thermal == null) {
      printFlowWarn(
        'print_ui_no_thermal',
        'missing_payload',
        extra: {
          'address': device.address,
          if (device.name != null) 'device': device.name,
          if (_docno.isNotEmpty) 'docno': _docno,
        },
      );
      await Services().alertOK(
        context,
        'พิมพ์ใบเสร็จ',
        'ไม่มีข้อมูลสลิป thermal จากเซิร์ฟเวอร์',
      );
      return;
    }

    setState(() => _printing = true);
    final loading = Services().loadingService(context)..show();
    try {
      printFlowLog(
        'build_ticket_start',
        null,
        'I',
        {
          'address': device.address,
          if (device.name != null) 'device': device.name,
          if (_docno.isNotEmpty) 'docno': _docno,
        },
      );
      final bytes = await ThermalReceiptTicket.buildBytes(thermal);
      printFlowLog(
        'build_ticket_ok',
        'bytes=${bytes.length}',
        'I',
        {
          if (_docno.isNotEmpty) 'docno': _docno,
        },
      );
      final result = await _printerService.printBytes(
        device.address,
        bytes,
        deviceName: device.name,
        docno: _docno.isEmpty ? null : _docno,
      );
      if (!mounted) return;
      await Services().alertOK(context, 'พิมพ์เอกสาร', result.userMessage);
    } catch (error) {
      if (!mounted) return;
      final mapped = ThermalPrintError.from(error);
      printFlowError(
        'print_ui_exception',
        mapped.detail,
        extra: {
          'code': mapped.code,
          'address': device.address,
          if (device.name != null) 'device': device.name,
          if (_docno.isNotEmpty) 'docno': _docno,
        },
      );
      await Services().alertOK(context, 'พิมพ์เอกสาร', mapped.userMessage);
    } finally {
      loading.hide();
      if (mounted) setState(() => _printing = false);
    }
  }

  Future<void> _shareSlipPdf() async {
    final preview = _previewBytes();
    if (preview == null || preview.isEmpty) {
      await Services().alertOK(
        context,
        'แชร์สลิป',
        'ไม่มีภาพสลิปสำหรับสร้าง PDF',
      );
      return;
    }

    setState(() => _sharing = true);
    final loading = Services().loadingService(context)..show();
    try {
      final pdfBytes = await ThermalReceiptSharePdf.fromPreviewPng(preview);
      final name = ThermalReceiptSharePdf.fileName(_docno);
      printFlowLog(
        'share_pdf',
        'bytes=${pdfBytes.length}',
        'I',
        {
          if (_docno.isNotEmpty) 'docno': _docno,
          'filename': name,
        },
      );
      final xf = XFile.fromData(
        pdfBytes,
        name: name,
        mimeType: 'application/pdf',
      );
      await SharePlus.instance.share(
        ShareParams(files: [xf], text: 'TES.GROUP slip'),
      );
    } catch (error) {
      printFlowError(
        'share_pdf_failed',
        error.toString(),
        extra: {
          if (_docno.isNotEmpty) 'docno': _docno,
        },
      );
      if (!mounted) return;
      await Services().alertOK(
        context,
        'แชร์สลิป',
        'สร้าง PDF ไม่สำเร็จ — ลองใหม่',
      );
    } finally {
      loading.hide();
      if (mounted) setState(() => _sharing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final preview = _previewBytes();
    final docno = _docno;
    final canShare = preview != null && preview.isNotEmpty;

    return TesScreenScaffold(
      title: 'พิมพ์ใบเสร็จ',
      onRefresh: _loadDevices,
      body: ListView(
        physics: tesRefreshScrollPhysics,
        padding: const EdgeInsets.all(16),
        children: [
            if (docno.isNotEmpty)
              Text(
                'ธุรกรรม: $docno',
                style: AppTheme.prompt(fontWeight: FontWeight.w600),
              ),
            if (preview != null) ...[
              const SizedBox(height: 8),
              DecoratedBox(
                decoration: BoxDecoration(
                  color: Colors.white,
                  border: Border.all(color: AppTheme.gray200),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Image.memory(preview, fit: BoxFit.contain),
              ),
              const SizedBox(height: 16),
            ],
            Text(
              _showAllBonded
                  ? 'อุปกรณ์การที่จับคู่ทั้งหมด (อาจไม่ใช่เครื่องพิมพ์)'
                  : 'เครื่องพิมพ์สลิป Bluetooth (58mm)',
              style: AppTheme.prompt(fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 8),
            if (_loadingDevices)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: LinearProgressIndicator(),
              )
            else if (_devices.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Text(
                  _devicesMessage ?? 'ไม่พบเครื่องพิมพ์',
                  style: AppTheme.prompt(color: AppTheme.gray600),
                ),
              )
            else
              ..._devices.map(
                (device) => Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    leading: const Icon(Icons.print),
                    title: Text(device.name ?? 'เครื่องพิมพ์'),
                    subtitle: Text(device.address),
                    enabled: !_printing && !_sharing,
                    onTap: () => _printTo(device),
                  ),
                ),
              ),
            const SizedBox(height: 4),
            Align(
              alignment: Alignment.centerLeft,
              child: TextButton(
                onPressed: (_loadingDevices || _printing || _sharing)
                    ? null
                    : _toggleShowAllBonded,
                child: Text(
                  _showAllBonded
                      ? 'แสดงเฉพาะเครื่องพิมพ์สลิป'
                      : 'แสดงอุปกรณ์ที่จับคู่ทั้งหมด',
                  style: AppTheme.prompt(fontSize: 13),
                ),
              ),
            ),
            Text(
              'ดึงลงเพื่อรีเฟรชรายการ',
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
            ),
          ],
        ),
      bottomNavigationBar: canShare
          ? TesBottomBar(
              child: TesGradientActionButton(
                label: 'แชร์สลิป',
                height: 48,
                enabled: !_printing && !_sharing,
                gradientColors: const [
                  AppTheme.successDark,
                  AppTheme.successLight,
                ],
                onPressed: _shareSlipPdf,
              ),
            )
          : null,
    );
  }
}
