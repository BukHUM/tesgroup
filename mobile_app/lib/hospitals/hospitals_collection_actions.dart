import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_state.dart';
import 'package:flutterapp/hospitals/hospitals.controller.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hospital_collect_page_result.dart';
import 'package:flutterapp/hosptransection/hosptransection.page.dart';
import 'package:flutterapp/printpos/receipt_print_nav.dart';
import 'package:flutterapp/services/collection_status_service.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';

/// ข้อความในกรอบสำเร็จหลังแจ้งเดินทาง — `null` = ไม่โชว์กรอบ
/// (เมื่อปิด「แจ้งพนักงานในแอปเมื่อส่ง LINE ถึงลูกค้า」)
String? departureSuccessNoticeDetail({
  required bool showLineCustomerNotices,
  required String serverMessage,
  required bool lineSent,
  String? trackUrl,
}) {
  if (!showLineCustomerNotices) {
    return null;
  }
  var detail = serverMessage;
  if (!lineSent) {
    detail += '\n\n(ลูกค้าอาจยังไม่ได้ผูก LINE หรือปิดการแจ้งเตือน)';
  } else if (trackUrl != null && trackUrl.isNotEmpty) {
    detail += '\n\nลิงก์ติดตามถูกส่งใน LINE แล้ว';
  }
  return detail.trim().isEmpty ? 'บันทึกการเดินทางแล้ว' : detail;
}

/// การกระทำบนการ์ดรายการเก็บขน (เดินทาง / เช็คอิน / นำทาง / เปลี่ยนหน้า)
class HospitalsCollectionActions {
  HospitalsCollectionActions({
    required this.context,
    required this.userinfo,
    required this.refreshList,
    required this.onStatusChanged,
    required this.onSumWgChanged,
    this.onTankCountsChanged,
    this.onCollectWorkReturned,
  });

  final BuildContext context;
  final dynamic userinfo;
  final Future<void> Function({bool force}) refreshList;
  final void Function(String transactionId, String status) onStatusChanged;
  final void Function(String transactionId, String sumWg) onSumWgChanged;
  final void Function(String transactionId, int tankhos, int qty)?
      onTankCountsChanged;
  /// อัปเดตการ์ดทันทีหลังปิดหน้าชั่ง (ก่อน/คู่กับ refresh list)
  final void Function(String transactionId, HospitalCollectPageResult result)?
      onCollectWorkReturned;

  Future<bool> _blockedByTripLock(HospitalsModel d) async {
    if (!d.tripLocked) {
      return false;
    }
    await Services().alertOK(
      context,
      'รอเที่ยวก่อน',
      d.tripLockMessage,
    );
    return true;
  }

  Future<void> startDeparture(
    HospitalsModel d, {
    List<HospitalsModel>? allItems,
    String? activeDepartureTransactionId,
  }) async {
    if (MobileAppPolicy.isCollectionMonitorReadOnly(userinfo)) {
      await Services().alertOK(
        context,
        'ไม่สามารถดำเนินการ',
        'พนักงานโรงกำจัดดูความคืบหน้าสายงานได้อย่างเดียว — จัดการได้เฉพาะงานเก็บขนค้าง',
      );
      return;
    }
    if (await _blockedByTripLock(d)) {
      return;
    }
    final active = activeDepartureTransactionId ??
        resolveActiveDepartureTransactionId(allItems ?? [d]);
    if (active != null && active != d.id) {
      await Services().alertOK(
        context,
        'ไม่สามารถเริ่มเดินทาง',
        'มีรายการอื่นกำลังดำเนินการอยู่ — เช็คเอาท์ที่โรงพยาบาลนั้นก่อน',
      );
      return;
    }
    if (d.hasDeparted ||
        DriverLocationTrackService.instance.isTrackingTransaction(d.id)) {
      await Services().alertOK(
        context,
        'แจ้งการเดินไปยัง ${d.hospitalname}',
        'ระบบกำลังติดตามตำแหน่งสำหรับรายการนี้อยู่แล้ว',
      );
      return;
    }
    final departBlock = MobileAppPolicy.departureBlockMessage(userinfo);
    if (departBlock != null) {
      await Services().alertOK(
        context,
        'ไม่สามารถเริ่มเดินทาง',
        departBlock,
      );
      return;
    }
    final result = await DriverLocationTrackService.instance
        .startDepartureToHospital(
      context: context,
      transactionId: d.id,
      hospitalId: d.hospitalid,
      hospitalName: d.hospitalname,
      userinfo: userinfo,
    );
    if (!context.mounted) return;

    if (!result.ok) {
      await Services().alertOK(
        context,
        'ไม่สามารถแจ้งการเดินทาง',
        result.errorMessage ?? 'เกิดข้อผิดพลาด',
      );
      return;
    }

    final detail = departureSuccessNoticeDetail(
      showLineCustomerNotices: MobileAppPolicy.showLineCustomerNotices(),
      serverMessage: result.serverMessage,
      lineSent: result.lineSent,
      trackUrl: result.trackUrl,
    );
    if (detail != null) {
      final name = result.hospitalName.trim().isNotEmpty
          ? result.hospitalName
          : d.hospitalname;
      await Services().alertOK(
        context,
        'แจ้งการเดินไปยัง $name',
        detail,
      );
    }

    onStatusChanged(d.id, 'departing');
  }

  Future<void> checkIn(HospitalsModel d) async {
    if (MobileAppPolicy.isCollectionMonitorReadOnly(userinfo)) {
      await Services().alertOK(
        context,
        'ไม่สามารถดำเนินการ',
        'พนักงานโรงกำจัดดูความคืบหน้าสายงานได้อย่างเดียว — จัดการได้เฉพาะงานเก็บขนค้าง',
      );
      return;
    }
    if (await _blockedByTripLock(d)) {
      return;
    }
    Services().loadingService(context).show();
    try {
      await _checkInCore(d);
    } finally {
      if (context.mounted) {
        Services().loadingService(context).hide();
      }
    }
  }

  Future<void> _checkInCore(HospitalsModel d) async {
    final result = await CollectionStatusService.instance.checkInAtHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
      hospitalLat: d.hosptlat,
      hospitalLng: d.hostlong,
      userinfo: userinfo,
    );
    if (!context.mounted) return;
    if (!result.ok) {
      await Services().alertOK(
        context,
        'เช็คอินไม่สำเร็จ',
        result.errorMessage ?? '',
      );
      return;
    }
    await Services().alertOK(
      context,
      result.title ?? 'สำเร็จ',
      result.message ?? '',
    );
    onStatusChanged(d.id, 'in_progress');
  }

  Future<void> checkOut(HospitalsModel d) async {
    if (await _blockedByTripLock(d)) {
      return;
    }
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(
          'ยืนยันเช็คเอาท์',
          style: AppTheme.prompt(fontWeight: FontWeight.w700),
        ),
        content: Text(
          MobileAppPolicy.showLineCustomerNotices()
              ? 'จบงานที่ ${d.hospitalname} และส่ง LINE ประเมินให้ลูกค้า?'
              : 'จบงานที่ ${d.hospitalname}?',
          style: AppTheme.prompt(),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('ยกเลิก'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('ยืนยัน'),
          ),
        ],
      ),
    );
    if (confirm != true || !context.mounted) return;

    final result = await CollectionStatusService.instance.checkOutFromHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
    );
    if (!context.mounted) return;
    if (!result.ok) {
      await Services().alertOK(
        context,
        'เช็คเอาท์ไม่สำเร็จ',
        result.errorMessage ?? '',
      );
      return;
    }
    // อัปเดตการ์ดทันที — ไม่รอให้กด「ตกลง」ใน dialog / ไม่รอ list จาก cache เก่า
    if (DriverLocationTrackService.instance.isTrackingTransaction(d.id)) {
      DriverLocationTrackService.instance.stop();
    }
    onStatusChanged(d.id, 'en_route_factory');
    unawaited(refreshList(force: true));
    if (!context.mounted) return;
    Services().flushBarAlert(
      context,
      result.title ?? 'เช็คเอาท์แล้ว',
      result.message ?? 'จบงานที่ ${d.hospitalname} แล้ว',
      8,
      false,
    );
  }

  void openMaps(HospitalsModel d) {
    HospitalService().openMapsSheet(
      context,
      d.hospitalname,
      d.hospitalname,
      d.hosptlat,
      d.hostlong,
    );
  }

  void gotoChangePage(HospitalsModel parameters) {
    if (parameters.tripLocked) {
      unawaited(
        Services().alertOK(
          context,
          'รอเที่ยวก่อน',
          parameters.tripLockMessage,
        ),
      );
      return;
    }
    Navigator.of(context)
        .push<Object?>(
          MaterialPageRoute<Object?>(
            builder: (BuildContext ctx) => Change(parameters: parameters),
          ),
        )
        .then((result) async {
      if (result is Map) {
        final tankhos = int.tryParse('${result['tankhos'] ?? ''}');
        final qty = int.tryParse('${result['qty'] ?? ''}');
        if (tankhos != null && qty != null) {
          onTankCountsChanged?.call(parameters.id, tankhos, qty);
        }
      }
      await refreshList(force: true);
    });
  }

  Future<void> reprintSlip(HospitalsModel d) async {
    final docno = d.refno.trim().isNotEmpty ? d.refno.trim() : d.id.trim();
    await openMobileReceiptPrint(context, docno: docno);
  }

  Future<void> gotoEmpScanPage(HospitalsModel parameters) async {
    if (await _blockedByTripLock(parameters)) {
      return;
    }
    if (!MobileAppPolicy.bypassHospitalUnloadRequirement(userinfo) &&
        hospitalRequiresUnloadBeforeCollect(parameters)) {
      await Services().alertOK(
        context,
        'ลงถังไม่ครบ!!!',
        'โปรดลงถังให้ครบก่อนเก็บขน (${hospitalTankCountLabel(parameters)} ถัง)',
      );
      return;
    }

    final emp = EmpSacnController();
    final result = await emp.getData(parameters.id, context);
    if (!context.mounted) return;

    final hasPersonnel = result.personnelReady ||
        int.parse(result.countCAR) > 0 ||
        int.parse(result.countDRIVER) > 0;

    if (!hasPersonnel && result.carno.trim().isEmpty && result.drivername.trim().isEmpty) {
      await Services().alertOK(
        context,
        'ไม่พบข้อมูลทีม',
        'ยังไม่มีข้อมูลรถ/พนักงานจากการเริ่มงาน — กรุณาสแกนเริ่มงานที่หน้าเช็คอินเตรียมงานก่อน',
      );
      return;
    }

    await Navigator.of(context)
        .push<HospitalCollectPageResult>(
          MaterialPageRoute<HospitalCollectPageResult>(
            builder: (BuildContext ctx) => HospTransction(
              parameters: parameters,
              resultTransectionEMP: result,
            ),
          ),
        )
        .then((pageResult) async {
      if (!context.mounted) return;
      if (pageResult != null) {
        onCollectWorkReturned?.call(parameters.id, pageResult);
        onSumWgChanged(parameters.id, pageResult.sumWg);
      }
      // ดึง checkout_ready จากเซิร์ฟเวอร์ทันที — ไม่รอ pull-to-refresh / cache เก่า
      await refreshList(force: true);
    });
  }
}
