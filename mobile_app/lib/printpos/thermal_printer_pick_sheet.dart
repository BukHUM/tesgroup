import 'package:flutter/material.dart';
import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_print_error.dart';
import 'package:flutterapp/printpos/thermal_printer_service.dart';
import 'package:flutterapp/printpos/thermal_receipt_ticket.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

/// เลือกเครื่องพิมพ์สลิปแล้วพิมพ์ทันที (ไม่เปิดหน้า PrintReceipt)
Future<void> showThermalPrinterPickAndPrint(
  BuildContext context, {
  required Map<String, dynamic> thermal,
  required String docno,
  ThermalPrinterService? printerService,
}) async {
  if (!context.mounted) return;
  printFlowLog(
    'printer_pick_open',
    'docno=$docno',
    'I',
    {'docno': docno},
  );
  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) => _ThermalPrinterPickSheet(
      hostContext: context,
      thermal: thermal,
      docno: docno,
      printerService: printerService ?? ThermalPrinterService(),
    ),
  );
  printFlowLog('printer_pick_closed', 'docno=$docno');
}

class _ThermalPrinterPickSheet extends StatefulWidget {
  const _ThermalPrinterPickSheet({
    required this.hostContext,
    required this.thermal,
    required this.docno,
    required this.printerService,
  });

  final BuildContext hostContext;
  final Map<String, dynamic> thermal;
  final String docno;
  final ThermalPrinterService printerService;

  @override
  State<_ThermalPrinterPickSheet> createState() =>
      _ThermalPrinterPickSheetState();
}

class _ThermalPrinterPickSheetState extends State<_ThermalPrinterPickSheet> {
  List<BluetoothDevice> _devices = [];
  String? _devicesMessage;
  bool _loadingDevices = true;
  bool _printing = false;
  bool _showAllBonded = false;

  @override
  void initState() {
    super.initState();
    _loadDevices();
  }

  Future<void> _loadDevices() async {
    setState(() {
      _loadingDevices = true;
      _devicesMessage = null;
    });
    final devices = await widget.printerService.listBondedDevices(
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
    if (_printing) return;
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
          if (widget.docno.isNotEmpty) 'docno': widget.docno,
          'via': 'pick_sheet',
        },
      );
      final bytes = await ThermalReceiptTicket.buildBytes(widget.thermal);
      printFlowLog(
        'build_ticket_ok',
        'bytes=${bytes.length}',
        'I',
        {
          if (widget.docno.isNotEmpty) 'docno': widget.docno,
          'via': 'pick_sheet',
        },
      );
      final result = await widget.printerService.printBytes(
        device.address,
        bytes,
        deviceName: device.name,
        docno: widget.docno.isEmpty ? null : widget.docno,
      );
      if (!mounted) return;
      loading.hide();
      Navigator.of(context).pop();
      final host = widget.hostContext;
      if (host.mounted) {
        await Services().alertOK(host, 'พิมพ์เอกสาร', result.userMessage);
      }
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
          if (widget.docno.isNotEmpty) 'docno': widget.docno,
          'via': 'pick_sheet',
        },
      );
      loading.hide();
      await Services().alertOK(context, 'พิมพ์เอกสาร', mapped.userMessage);
    } finally {
      loading.hide();
      if (mounted) setState(() => _printing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.paddingOf(context).bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 12, 16, 16 + bottom),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: AppTheme.gray300,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              'เลือกเครื่องพิมพ์สลิป',
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppTheme.gray900,
              ),
            ),
            if (widget.docno.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                'ธุรกรรม: ${widget.docno}',
                textAlign: TextAlign.center,
                style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
              ),
            ],
            const SizedBox(height: 12),
            Text(
              _showAllBonded
                  ? 'อุปกรณ์ที่จับคู่ทั้งหมด (อาจไม่ใช่เครื่องพิมพ์)'
                  : 'เครื่องพิมพ์สลิป Bluetooth (58mm)',
              style: AppTheme.prompt(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray700,
              ),
            ),
            const SizedBox(height: 8),
            if (_loadingDevices)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 24),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_devices.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 16),
                child: Text(
                  _devicesMessage ?? 'ไม่พบเครื่องพิมพ์',
                  style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray600),
                ),
              )
            else
              ConstrainedBox(
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.sizeOf(context).height * 0.35,
                ),
                child: ListView.separated(
                  shrinkWrap: true,
                  itemCount: _devices.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 4),
                  itemBuilder: (context, index) {
                    final device = _devices[index];
                    return ListTile(
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                        side: const BorderSide(color: AppTheme.gray200),
                      ),
                      leading: const Icon(Icons.print_rounded),
                      title: Text(
                        device.name ?? 'เครื่องพิมพ์',
                        style: AppTheme.prompt(fontWeight: FontWeight.w600),
                      ),
                      subtitle: Text(
                        device.address,
                        style: AppTheme.prompt(
                          fontSize: 12,
                          color: AppTheme.gray600,
                        ),
                      ),
                      enabled: !_printing,
                      onTap: () => _printTo(device),
                    );
                  },
                ),
              ),
            const SizedBox(height: 4),
            Align(
              alignment: Alignment.centerLeft,
              child: TextButton(
                onPressed: (_loadingDevices || _printing)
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
            TextButton(
              onPressed: _printing ? null : () => Navigator.of(context).pop(),
              child: Text(
                'ยกเลิก',
                style: AppTheme.prompt(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray600,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
