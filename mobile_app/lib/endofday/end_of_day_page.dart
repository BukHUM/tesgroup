import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// End of day: optional equipment return scans + auto checkout on finish.
class EndOfDayPage extends StatefulWidget {
  const EndOfDayPage({super.key, this.userinfo});

  final dynamic userinfo;

  @override
  State<EndOfDayPage> createState() => _EndOfDayPageState();
}

class _EndOfDayPageState extends State<EndOfDayPage> {
  final List<String> _scannedEmp = <String>[];
  bool _submitting = false;
  bool _loadingStatus = true;
  bool _requireEquipmentReturn = false;
  bool _canEndDay = true;
  int _pendingEquipment = 0;
  int _pendingEmployees = 0;
  List<Map<String, dynamic>> _pendingEquipmentRows = <Map<String, dynamic>>[];

  @override
  void initState() {
    super.initState();
    Future<void>.delayed(Duration.zero, _bootstrap);
  }

  Future<void> _bootstrap() async {
    await MobileConfigService.instance.loadCached();
    if (!mounted) return;
    setState(() {
      _requireEquipmentReturn = MobileConfigService
          .instance.config.flags.requireEquipmentReturnBeforeEndDay;
    });
    await _refreshStatus();
  }

  Future<void> _refreshStatus() async {
    setState(() => _loadingStatus = true);
    try {
      final sv = Services();
      sv.apiUrl = 'api/checkin/end-day-status';
      sv.showLoading = false;
      final res = await sv.postData(<String, dynamic>{}, context, null);
      if (!mounted) return;
      if (res is Map && res['statusCode'].toString() == '200') {
        final body = json.decode(res['body'].toString());
        if (body is Map && body['fnsuccess']?.toString() == 'true') {
          setState(() {
            _requireEquipmentReturn =
                body['require_equipment_return_scan'] == true;
            _canEndDay = body['can_end_day'] == true;
            _pendingEquipment =
                int.tryParse('${body['pending_equipment_count'] ?? 0}') ?? 0;
            _pendingEmployees =
                int.tryParse('${body['pending_employee_count'] ?? 0}') ?? 0;
            final rows = body['pending_equipment'];
            _pendingEquipmentRows = rows is List
                ? rows
                    .whereType<Map>()
                    .map((e) => Map<String, dynamic>.from(e))
                    .toList()
                : <Map<String, dynamic>>[];
          });
        }
      }
    } finally {
      if (mounted) setState(() => _loadingStatus = false);
    }
  }

  Future<Map<String, String>?> _currentGpsPayload() async {
    final geo = GeoLocateServices();
    final pos = await geo.getPositionForCheckIn();
    if (pos.position == null) {
      return null;
    }
    final lat = pos.position!.latitude.toString();
    final lng = pos.position!.longitude.toString();
    final address = pos.fullAddress.trim();
    return <String, String>{
      'latitude': lat,
      'longitude': lng,
      'chk_address': address,
    };
  }

  Future<void> _scanEquipmentReturn() async {
    final code = await scanBarcodeOrQr(context);
    if (code == null || code.isEmpty || !mounted) return;

    final gps = await _currentGpsPayload();
    if (gps == null) {
      await Services().alertOK(
        context,
        'ต้องเปิด GPS',
        'โปรดเปิด GPS เพื่อบันทึกพิกัดตอนคืนอุปกรณ์',
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final sv = Services();
      sv.apiUrl = 'api/checkin/checkout';
      final res = await sv.postData(<String, dynamic>{
        'qrcode': code,
        ...gps,
      }, context, null);
      if (!mounted) return;

      if (res is! Map || res['statusCode'].toString() != '200') {
        await Services().alertOK(context, 'สแกนไม่สำเร็จ', 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้');
        return;
      }

      final body = json.decode(res['body'].toString());
      if (body is! Map || body['fnsuccess']?.toString() != 'true') {
        final msg = body is Map ? '${body['message'] ?? ''}' : '';
        await Services().alertOK(context, 'สแกนไม่สำเร็จ', msg);
        return;
      }

      await Services().alertOK(context, 'บันทึกคืนอุปกรณ์แล้ว', 'สแกน QR: $code');
      await _refreshStatus();
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _scanClockOut() async {
    final code = await scanBarcodeOrQr(context);
    if (code == null || code.isEmpty || !mounted) return;

    final gps = await _currentGpsPayload();
    if (gps == null) {
      await Services().alertOK(
        context,
        'ต้องเปิด GPS',
        'โปรดเปิด GPS เพื่อบันทึกพิกัดตอนออกงาน',
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final sv = Services();
      sv.apiUrl = 'api/checkin/checkout';
      final res = await sv.postData(<String, dynamic>{
        'qrcode': code,
        ...gps,
      }, context, null);
      if (!mounted) return;
      if (res is! Map || res['statusCode'].toString() != '200') {
        await Services().alertOK(
          context,
          'สแกนไม่สำเร็จ',
          'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
        );
        return;
      }

      final body = json.decode(res['body'].toString());
      if (body is! Map || body['fnsuccess']?.toString() != 'true') {
        final msg = body is Map ? '${body['message'] ?? ''}' : '';
        await Services().alertOK(context, 'สแกนไม่สำเร็จ', msg);
        return;
      }

      setState(() => _scannedEmp.add(code));
      await _refreshStatus();

      final pending = int.tryParse('${body['pending_checkout_count'] ?? ''}') ?? 0;
      if (body['team_checkout_complete'] == true) {
        await CheckInPrepareSessionCache.clear(
          userKey: MobileCacheUserKey.fromUserinfo(widget.userinfo),
        );
        if (!mounted) return;
        await Services().alertOK(
          context,
          'เช็คเอาท์ครบทีมแล้ว',
          'ล้างรายการเริ่มงานแล้ว — กดจบวันเพื่อออกจากระบบ',
        );
      } else if (pending > 0) {
        if (!mounted) return;
        await Services().alertOK(
          context,
          'บันทึกเช็คเอาท์แล้ว',
          'ยังเหลือพนักงานอีก $pending คน (หรือกดจบวันเพื่อเช็คเอาท์อัตโนมัติ)',
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _finishDay() async {
    if (_requireEquipmentReturn && !_canEndDay) {
      await Services().alertOK(
        context,
        'ยังคืนอุปกรณ์ไม่ครบ',
        'ต้องสแกนคืนอุปกรณ์/รถที่เช็คอินตอนเริ่มงานให้ครบก่อนจบวัน',
      );
      return;
    }

    final gps = await _currentGpsPayload();
    if (gps == null) {
      await Services().alertOK(
        context,
        'ต้องเปิด GPS',
        'โปรดเปิด GPS เพื่อบันทึกพิกัดตอนจบวัน',
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final sv = Services();
      sv.apiUrl = 'api/checkin/end-day';
      final res = await sv.postData(gps, context, null);
      if (!mounted) return;

      if (res is! Map || res['statusCode'].toString() != '200') {
        await Services().alertOK(context, 'จบวันไม่สำเร็จ', 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้');
        return;
      }

      final body = json.decode(res['body'].toString());
      if (body is! Map || body['fnsuccess']?.toString() != 'true') {
        final msg = body is Map ? '${body['message'] ?? ''}' : '';
        await Services().alertOK(context, 'จบวันไม่สำเร็จ', msg);
        return;
      }

      final count =
          int.tryParse('${body['checked_out_count'] ?? 0}') ?? 0;
      await CheckInPrepareSessionCache.clear(
        userKey: MobileCacheUserKey.fromUserinfo(widget.userinfo),
      );

      if (!mounted) return;
      await Services().alertOK(
        context,
        'จบวันแล้ว',
        count > 0
            ? 'บันทึกเช็คเอาท์อัตโนมัติ $count รายการ พร้อมพิกัดแล้ว'
            : 'ไม่มีรายการค้าง — กำลังออกจากระบบ',
      );

      sv.apiUrl = 'api/auth/logout';
      await sv.postData(<String, dynamic>{}, context, null);
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const Login(skipAutoImeiLogin: true)),
        (_) => false,
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final endDayEnabled = !_submitting && (!_requireEquipmentReturn || _canEndDay);

    return TesScreenScaffold(
      title: 'ปิดงาน / คืนอุปกรณ์',
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (_loadingStatus)
              const LinearProgressIndicator()
            else ...[
              Text(
                _requireEquipmentReturn
                    ? 'โหมดบังคับคืนอุปกรณ์ — สแกนคืนครบก่อนจบวัน'
                    : 'โหมดยืดหยุ่น — กดจบวันได้เลย (ระบบเช็คเอาท์อัตโนมัติ)',
                style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
              ),
              if (_pendingEquipment > 0 || _pendingEmployees > 0) ...[
                const SizedBox(height: 8),
                Text(
                  'ค้างเช็คเอาท์: อุปกรณ์/รถ $_pendingEquipment · พนักงาน $_pendingEmployees',
                  style: AppTheme.prompt(fontSize: 12, color: AppTheme.primary600),
                ),
              ],
            ],
            const SizedBox(height: 16),
            Text(
              '1. สแกนอุปกรณ์คืน (รถ ชั่ง เครื่องพิมพ์ ฯลฯ)',
              style: AppTheme.prompt(fontSize: 14),
            ),
            if (_pendingEquipmentRows.isNotEmpty) ...[
              const SizedBox(height: 6),
              ..._pendingEquipmentRows.map(
                (row) => Text(
                  '• ${row['name'] ?? ''}',
                  style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray700),
                ),
              ),
            ],
            const SizedBox(height: 8),
            TesGradientActionButton(
              label: 'สแกนอุปกรณ์คืน',
              onPressed: _submitting ? () {} : _scanEquipmentReturn,
              enabled: !_submitting,
              gradientColors: AppGradients.homeMenuCheckIn,
            ),
            const SizedBox(height: 24),
            Text(
              '2. สแกนบัตรออกงาน (ไม่บังคับ — จบวันจะเช็คเอาท์ให้อัตโนมัติ)',
              style: AppTheme.prompt(fontSize: 14),
            ),
            if (_submitting) const LinearProgressIndicator(),
            const SizedBox(height: 8),
            TesGradientActionButton(
              label: 'สแกนบัตรออกงาน',
              onPressed: _submitting ? () {} : _scanClockOut,
              enabled: !_submitting,
              gradientColors: AppGradients.checkout,
            ),
            if (_scannedEmp.isNotEmpty) ...[
              const SizedBox(height: 12),
              Text(
                'สแกนบัตรแล้ว: ${_scannedEmp.length} รายการ',
                style: AppTheme.prompt(fontSize: 13),
              ),
            ],
            const Spacer(),
            Text(
              '3. จบวัน — เช็คเอาท์ทุกรายการที่เช็คอินตอนเริ่มงาน + พิกัดปัจจุบัน',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
            ),
            const SizedBox(height: 8),
            TesGradientActionButton(
              label: 'จบวัน — ออกจากระบบ',
              onPressed: endDayEnabled ? _finishDay : () {},
              enabled: endDayEnabled,
              gradientColors: AppGradients.damage,
            ),
          ],
        ),
      ),
    );
  }
}
