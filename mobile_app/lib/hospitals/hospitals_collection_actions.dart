import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.page.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_state.dart';
import 'package:flutterapp/hospitals/hospitals.controller.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/collection_status_service.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';

/// การกระทำบนการ์ดรายการเก็บขน (เดินทาง / เช็คอิน / นำทาง / เปลี่ยนหน้า)
class HospitalsCollectionActions {
  HospitalsCollectionActions({
    required this.context,
    required this.userinfo,
    required this.refreshList,
    required this.onStatusChanged,
    required this.onSumWgChanged,
  });

  final BuildContext context;
  final dynamic userinfo;
  final Future<void> Function({bool force}) refreshList;
  final void Function(String transactionId, String status) onStatusChanged;
  final void Function(String transactionId, String sumWg) onSumWgChanged;

  Future<void> startDeparture(
    HospitalsModel d, {
    List<HospitalsModel>? allItems,
    String? activeDepartureTransactionId,
  }) async {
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

    var detail = result.serverMessage;
    if (!result.lineSent) {
      detail += '\n\n(ลูกค้าอาจยังไม่ได้ผูก LINE หรือปิดการแจ้งเตือน)';
    } else if (result.trackUrl != null && result.trackUrl!.isNotEmpty) {
      detail += '\n\nลิงก์ติดตามถูกส่งใน LINE แล้ว';
    }

    final name = result.hospitalName.trim().isNotEmpty
        ? result.hospitalName
        : d.hospitalname;
    await Services().alertOK(
      context,
      'แจ้งการเดินไปยัง $name',
      detail.trim().isEmpty ? 'บันทึกการเดินทางแล้ว' : detail,
    );

    onStatusChanged(d.id, 'departing');
  }

  Future<void> checkIn(HospitalsModel d) async {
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
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(
          'ยืนยันเช็คเอาท์',
          style: AppTheme.prompt(fontWeight: FontWeight.w700),
        ),
        content: Text(
          'จบงานที่ ${d.hospitalname} และส่ง LINE ประเมินให้ลูกค้า?',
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
    await Services().alertOK(
      context,
      result.title ?? 'สำเร็จ',
      result.message ?? '',
    );
    if (DriverLocationTrackService.instance.isTrackingTransaction(d.id)) {
      DriverLocationTrackService.instance.stop();
    }
    onStatusChanged(d.id, 'en_route_factory');
    await refreshList();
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
    Navigator.of(context)
        .push(
          MaterialPageRoute<void>(
            builder: (BuildContext ctx) => Change(parameters: parameters),
          ),
        )
        .then((_) => refreshList());
  }

  void gotoEmpScanPage(HospitalsModel parameters) {
    if (int.parse(parameters.tankhos) < int.parse(parameters.qty)) {
      Services().alertOK(
        context,
        'ลงถังไม่ครบ!!!',
        'โปรดลงถังให้ครบก่อนเก็บขน (${parameters.tankhos}/${parameters.qty} ถัง)',
      );
      return;
    }
    Navigator.of(context)
        .push<HospitalsModel>(
          MaterialPageRoute<HospitalsModel>(
            builder: (BuildContext ctx) => EmpScan(parameters: parameters),
          ),
        )
        .then((res) {
      if (!context.mounted || res == null) return;
      onSumWgChanged(res.id, res.sumwg);
    });
  }
}
