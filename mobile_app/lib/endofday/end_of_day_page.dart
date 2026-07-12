import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/endofday/end_of_day_ui.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/employee_profile_card.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// End of day: optional equipment return scans + auto checkout on finish.
class EndOfDayPage extends StatefulWidget {
  const EndOfDayPage({super.key, this.userinfo});

  final dynamic userinfo;

  @override
  State<EndOfDayPage> createState() => _EndOfDayPageState();
}

class _EndOfDayPageState extends State<EndOfDayPage> {
  bool _submitting = false;
  bool _loadingStatus = true;
  bool _requireEquipmentReturn = false;
  bool _canEndDay = true;
  int _pendingEquipment = 0;
  int _pendingEmployees = 0;
  List<Map<String, dynamic>> _pendingEquipmentRows = <Map<String, dynamic>>[];
  List<Map<String, dynamic>> _pendingEmployeeRows = <Map<String, dynamic>>[];

  @override
  void initState() {
    super.initState();
    Future<void>.delayed(Duration.zero, _bootstrap);
  }

  Future<void> _bootstrap() async {
    await MobileConfigService.instance.loadCached();
    if (!mounted) return;
    setState(() {
      _requireEquipmentReturn =
          MobileAppPolicy.requireEquipmentReturnBeforeEndDay();
    });
    await _refreshStatus();
  }

  List<Map<String, dynamic>> _parseRowList(dynamic raw) {
    if (raw is! List) return <Map<String, dynamic>>[];
    return raw
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }

  void _mergePendingEmployees(List<Map<String, dynamic>> extra) {
    if (extra.isEmpty) {
      return;
    }
    final seen = _pendingEmployeeRows
        .map((row) => '${row['user_id'] ?? ''}'.trim())
        .where((id) => id.isNotEmpty)
        .toSet();
    for (final row in extra) {
      final id = '${row['user_id'] ?? ''}'.trim();
      if (id.isEmpty || seen.contains(id)) {
        continue;
      }
      seen.add(id);
      _pendingEmployeeRows = List<Map<String, dynamic>>.from(
        _pendingEmployeeRows,
      )..add(row);
    }
    _pendingEmployees = _pendingEmployeeRows.length;
  }

  Future<void> _loadEmployeeRowsFromLocalSession() async {
    final userKey = MobileCacheUserKey.fromUserinfo(widget.userinfo);
    if (userKey.trim().isEmpty) {
      return;
    }
    final controller = CheckInPrepareController()..sessionUserKey = userKey;
    final restored = await CheckInPrepareSessionCache.restore(controller);
    if (!restored) {
      return;
    }
    final fromLocal = controller.datas
        .where((row) => row.dataType == 'emp')
        .map(
          (row) => <String, dynamic>{
            'checkin_type': 'emp',
            'user_id': row.userId,
            'name': row.fullname,
          },
        )
        .where((row) => '${row['name'] ?? ''}'.trim().isNotEmpty)
        .toList();
    if (!mounted) {
      return;
    }
    setState(() => _mergePendingEmployees(fromLocal));
  }

  Future<void> _loadEmployeeRowsFromTodayList() async {
    final userKey = MobileCacheUserKey.fromUserinfo(widget.userinfo);
    final facId = await CheckInPrepareSessionCache.readStoredFacId(userKey);
    if (facId.trim().isEmpty) {
      return;
    }

    final sv = Services();
    sv.apiUrl = 'api/checkin/today-list';
    sv.showLoading = false;
    final res = await sv.postData(<String, dynamic>{
      'factory_id': facId,
    }, context, null);
    if (!mounted) return;
    if (res is! Map || res['statusCode'].toString() != '200') {
      return;
    }

    final body = json.decode(res['body'].toString());
    if (body is! Map || body['fnsuccess']?.toString() != 'true') {
      return;
    }

    final checkin = body['checkin'];
    if (checkin is! List) {
      return;
    }

    final fromApi = <Map<String, dynamic>>[];
    for (final item in checkin) {
      if (item is! Map) continue;
      if ('${item['data_type'] ?? ''}' != 'emp') continue;
      final name = '${item['full_name'] ?? ''}'.trim();
      if (name.isEmpty) continue;
      fromApi.add(<String, dynamic>{
        'checkin_type': 'emp',
        'user_id': '${item['user_id'] ?? ''}',
        'name': name,
      });
    }

    if (!mounted) return;
    setState(() => _mergePendingEmployees(fromApi));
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
            _pendingEquipmentRows = _parseRowList(body['pending_equipment']);
            _pendingEmployeeRows = _parseRowList(body['pending_employees']);
          });
        }
      }
      await _loadEmployeeRowsFromTodayList();
      await _loadEmployeeRowsFromLocalSession();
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
          'ล้างรายการเริ่มงานแล้ว — กด «จบวัน - เช็คเอาท์ทั้งหมด» เมื่อพร้อมปิดงาน',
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
            ? 'เช็คเอาท์พนักงานและอุปกรณ์ $count รายการแล้ว — พร้อมเริ่มงานรอบใหม่'
            : 'ไม่มีรายการค้าง — ปิดงานเรียบร้อยแล้ว',
      );

      if (!mounted) return;
      Navigator.of(context).pop(true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final endDayEnabled = !_submitting && (!_requireEquipmentReturn || _canEndDay);
    final equipmentSubtitle = _requireEquipmentReturn
        ? 'สแกนคืนรถ ชั่ง เครื่องพิมพ์ ฯลฯ ให้ครบก่อนจบวัน'
        : 'สแกนคืนรถ ชั่ง เครื่องพิมพ์ ฯลฯ (ไม่บังคับ — จบวันจะเช็คเอาท์ให้อัตโนมัติ)';

    return TesScreenScaffold(
      title: 'ปิดงาน / คืนอุปกรณ์',
      onRefresh: _bootstrap,
      body: Column(
        children: <Widget>[
          if (_submitting || _loadingStatus)
            const LinearProgressIndicator(minHeight: 2),
          Expanded(
            child: SingleChildScrollView(
              physics: tesRefreshScrollPhysics,
              padding: const EdgeInsets.fromLTRB(
                AppTheme.screenPaddingH,
                AppTheme.gapLg,
                AppTheme.screenPaddingH,
                AppTheme.gapMd,
              ),
              child: Align(
                alignment: Alignment.topCenter,
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 720),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: <Widget>[
                      if (_loadingStatus)
                        const InlineLoadingBanner(
                          message: 'กำลังโหลดรายการค้างเช็คเอาท์…',
                        ),
                      if (widget.userinfo != null) ...[
                        EmployeeProfileCard(
                          userinfo: widget.userinfo,
                          outerPadding: EdgeInsets.zero,
                        ),
                        const SizedBox(height: AppTheme.gapMd),
                      ],
                      if (!_loadingStatus) ...[
                        EndOfDayStatusSummary(
                          pendingEquipment: _pendingEquipment,
                          pendingEmployees: _pendingEmployees,
                          requireEquipmentReturn: _requireEquipmentReturn,
                          canEndDay: _canEndDay,
                        ),
                        const SizedBox(height: AppTheme.gapMd),
                      ],
                      EndOfDaySectionCard(
                        title: 'คืนอุปกรณ์ / รถ',
                        titleColor: AppTheme.primary700,
                        subtitle: equipmentSubtitle,
                        children: <Widget>[
                          const SizedBox(height: AppTheme.gapMd),
                          EndOfDayPendingEquipmentTable(
                            rows: _pendingEquipmentRows,
                          ),
                          const SizedBox(height: AppTheme.gapMd),
                          TesGradientActionButton(
                            label: 'สแกนอุปกรณ์คืน',
                            onPressed: _submitting ? () {} : _scanEquipmentReturn,
                            enabled: !_submitting,
                            gradientColors: AppGradients.homeMenuCheckIn,
                          ),
                        ],
                      ),
                      const SizedBox(height: AppTheme.gapMd),
                      EndOfDaySectionCard(
                        title: 'ออกงาน (บัตรพนักงาน)',
                        titleColor: AppTheme.gray700,
                        subtitle:
                            'ไม่บังคับ — จบวันจะเช็คเอาท์พนักงานที่ค้างให้อัตโนมัติ',
                        children: <Widget>[
                          const SizedBox(height: AppTheme.gapMd),
                          EndOfDayPendingEmployeesTable(
                            rows: _pendingEmployeeRows,
                          ),
                          const SizedBox(height: AppTheme.gapMd),
                          TesGradientActionButton(
                            label: 'สแกนบัตรออกงาน',
                            onPressed: _submitting ? () {} : _scanClockOut,
                            enabled: !_submitting,
                            gradientColors: AppGradients.checkout,
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
          SafeArea(
            top: false,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(
                AppTheme.screenPaddingH,
                AppTheme.gapSm,
                AppTheme.screenPaddingH,
                AppTheme.gapLg,
              ),
              child: Align(
                alignment: Alignment.topCenter,
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 720),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: <Widget>[
                      Text(
                        'เช็คเอาท์ทุกรายการที่เช็คอินตอนเริ่มงาน พร้อมบันทึกพิกัดปัจจุบัน',
                        textAlign: TextAlign.center,
                        style: AppTheme.prompt(
                          fontSize: 13,
                          color: AppTheme.gray700,
                        ),
                      ),
                      const SizedBox(height: AppTheme.gapSm),
                      TesGradientActionButton(
                        label: 'จบวัน - เช็คเอาท์ทั้งหมด',
                        onPressed: endDayEnabled ? _finishDay : () {},
                        enabled: endDayEnabled,
                        gradientColors: AppGradients.damage,
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
