import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/endofday/end_of_day_ui.dart';
import 'package:flutterapp/home/home_greeting_row.dart';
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
  bool _submitting = false;
  bool _finishing = false;
  bool _loadingStatus = true;
  bool _statusLoadFailed = false;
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
    await _refreshStatus();
  }

  void _toast(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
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
    var loaded = false;
    try {
      final sv = Services();
      sv.apiUrl = 'api/checkin/end-day-status';
      sv.showLoading = false;
      final res = await sv.postData(<String, dynamic>{}, context, null);
      if (!mounted) return;
      if (res is Map && res['statusCode'].toString() == '200') {
        final body = json.decode(res['body'].toString());
        if (body is Map && body['fnsuccess']?.toString() == 'true') {
          loaded = true;
          setState(() {
            _pendingEquipmentRows = _parseRowList(body['pending_equipment']);
            _pendingEmployeeRows = _parseRowList(body['pending_employees']);
          });
        }
      }
      await _loadEmployeeRowsFromTodayList();
      await _loadEmployeeRowsFromLocalSession();
    } finally {
      if (mounted) {
        setState(() {
          _loadingStatus = false;
          _statusLoadFailed = !loaded;
        });
      }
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

      _toast('คืนแล้ว: $code');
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
        _toast('พนักงานออกงานครบทั้งทีมแล้ว — กดปิดงานเมื่อพร้อม');
      } else if (pending > 0) {
        if (!mounted) return;
        _toast('ออกงานแล้ว — ยังเหลือพนักงานอีก $pending คน');
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _finishDay() async {
    if (_submitting) return;
    final hasPending =
        _pendingEquipmentRows.isNotEmpty || _pendingEmployeeRows.isNotEmpty;
    if (!_statusLoadFailed && hasPending) {
      final ok = await showEndOfDayConfirmSheet(
        context,
        equipment: _pendingEquipmentRows,
        employees: _pendingEmployeeRows,
      );
      if (!ok || !mounted) return;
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

    setState(() {
      _submitting = true;
      _finishing = true;
    });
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
      _toast(
        count > 0
            ? 'ปิดงานแล้ว เช็คเอาท์ให้ $count รายการ — เริ่มเที่ยวใหม่ได้ด้วยการสแกนบัตรเข้างาน'
            : 'ปิดงานแล้ว — เริ่มเที่ยวใหม่ได้ด้วยการสแกนบัตรเข้างาน',
      );
      Navigator.of(context).pop(true);
    } finally {
      if (mounted) {
        setState(() {
          _submitting = false;
          _finishing = false;
        });
      }
    }
  }

  Widget _statusCard() {
    return EndOfDayStatusCard(
      loading: _loadingStatus && !_finishing,
      loadFailed: _statusLoadFailed,
      pendingEquipment: _pendingEquipmentRows.length,
      pendingEmployees: _pendingEmployeeRows.length,
      busy: _finishing,
      onEndDay: _finishDay,
      onRetry: _refreshStatus,
    );
  }

  Widget _equipmentGroup() {
    return EndOfDayPendingGroup(
      title: 'รถและอุปกรณ์ที่ยังไม่คืน',
      accent: AppMenuColor.transferHaul.foreground,
      hint: 'จะสแกนคืนทีละชิ้นก่อนก็ได้ ไม่บังคับ',
      doneLabel: 'คืนครบแล้ว',
      scanLabel: 'สแกนคืนรถ / อุปกรณ์',
      scanIcon: Icons.qr_code_scanner_rounded,
      onScan: _submitting ? null : _scanEquipmentReturn,
      children: [
        for (final row in _pendingEquipmentRows) EndOfDayEquipmentRow(row: row),
      ],
    );
  }

  Widget _employeeGroup() {
    return EndOfDayPendingGroup(
      title: 'พนักงานที่ยังไม่ออกงาน',
      accent: AppMenuColor.endOfDay.foreground,
      hint: 'ให้แต่ละคนสแกนบัตรออกงานเองได้ หรือปล่อยให้ระบบเช็คเอาท์ตอนปิดงาน',
      doneLabel: 'ออกงานครบแล้ว',
      scanLabel: 'สแกนบัตรออกงาน',
      scanIcon: Icons.badge_outlined,
      onScan: _submitting ? null : _scanClockOut,
      children: [
        for (final row in _pendingEmployeeRows) EndOfDayEmployeeRow(row: row),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final showLists = !_loadingStatus && !_statusLoadFailed;

    return TesScreenScaffold(
      title: 'ปิดงาน',
      onRefresh: _bootstrap,
      body: Column(
        children: <Widget>[
          if (_submitting && !_finishing)
            const LinearProgressIndicator(minHeight: 2),
          Expanded(
            child: LayoutBuilder(
              builder: (context, constraints) {
                final wide = constraints.maxWidth >= 1000;
                final twoColumnLists = constraints.maxWidth >= 700;
                final lists = twoColumnLists
                    ? Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(child: _equipmentGroup()),
                          const SizedBox(width: AppTheme.gapXl),
                          Expanded(child: _employeeGroup()),
                        ],
                      )
                    : Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          _equipmentGroup(),
                          const SizedBox(height: AppTheme.gapXl),
                          _employeeGroup(),
                        ],
                      );

                return SingleChildScrollView(
                  physics: tesRefreshScrollPhysics,
                  padding: EdgeInsets.fromLTRB(
                    AppTheme.screenPaddingH,
                    AppTheme.gapLg,
                    AppTheme.screenPaddingH,
                    AppTheme.gapXl + MediaQuery.paddingOf(context).bottom,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: <Widget>[
                      if (widget.userinfo != null) ...[
                        HomeGreetingRow(
                          userinfo: widget.userinfo,
                          showProfile: true,
                          showClock: false,
                          padding: EdgeInsets.zero,
                        ),
                        const SizedBox(height: AppTheme.gapLg),
                      ],
                      if (wide)
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            SizedBox(width: 400, child: _statusCard()),
                            if (showLists) ...[
                              const SizedBox(width: AppTheme.gapXl),
                              Expanded(child: lists),
                            ],
                          ],
                        )
                      else ...[
                        _statusCard(),
                        if (showLists) ...[
                          const SizedBox(height: AppTheme.gapXl),
                          lists,
                        ],
                      ],
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
