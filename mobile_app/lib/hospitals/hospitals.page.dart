import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/collection_status_service.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

import 'hospitals.controller.dart';

class Hospitals extends StatefulWidget {
  const Hospitals({super.key});

  @override
  State<Hospitals> createState() => _HospitalsState();
}

class _HospitalsState extends State<Hospitals> {
  List<HospitalsModel> data = <HospitalsModel>[];
  dynamic hosCode = [];

  @override
  void initState() {
    super.initState();
    Future.delayed(const Duration(milliseconds: 10), getData);
    DriverLocationTrackService.instance.resumeIfStored();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการเก็บขน',
      actions: [
        IconButton(
          tooltip: 'โหลดใหม่',
          icon: const Icon(Icons.refresh),
          onPressed: getData,
        ),
      ],
      body: data.isEmpty
          ? Center(
              child: Text(
                'ไม่มีรายการ',
                style: AppTheme.prompt(
                  fontSize: 15,
                  color: AppTheme.gray600,
                ),
              ),
            )
          : ListView.builder(
              padding: const EdgeInsets.only(
                top: AppTheme.gapMd,
                bottom: AppTheme.gapXl,
              ),
              itemCount: data.length,
              itemBuilder: (context, index) {
                final d = data[index];
                return TesListCard(
                  margin: const EdgeInsets.symmetric(
                    horizontal: AppTheme.screenPaddingH,
                    vertical: AppTheme.gapSm,
                  ),
                  padding: EdgeInsets.zero,
                  child: Theme(
                    data: Theme.of(context).copyWith(
                      dividerColor: Colors.transparent,
                    ),
                    child: ExpansionTile(
                      tilePadding: const EdgeInsets.symmetric(
                        horizontal: AppTheme.screenPaddingH,
                        vertical: AppTheme.gapSm,
                      ),
                      childrenPadding: const EdgeInsets.fromLTRB(
                        AppTheme.gapMd,
                        0,
                        AppTheme.gapMd,
                        AppTheme.gapMd,
                      ),
                      title: Text(
                        d.hospitalname,
                        style: GoogleFonts.prompt(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.gray800,
                        ),
                      ),
                      subtitle: Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(
                          'วันที่: ${d.docdate}   #${d.orderno}    Ref.${d.refno}',
                          style: GoogleFonts.prompt(
                            fontSize: 12,
                            color: AppTheme.gray600,
                          ),
                        ),
                      ),
                      children: <Widget>[expandScanQrCode(d)],
                    ),
                  ),
                );
              },
            ),
    );
  }

  Widget expandScanQrCode(HospitalsModel d) {
    if (data.isEmpty) {
      return const SizedBox.shrink();
    }
    final tracking = DriverLocationTrackService.instance.isTrackingTransaction(d.id);
    final canDepart = !d.hasCheckedIn;
    final canCheckIn = !d.hasCheckedIn;
    final canCheckOut = d.hasCheckedIn && !d.isCompleted;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (canDepart) ...[
          TesGradientActionButton(
            label: tracking ? 'กำลังส่งตำแหน่ง…' : 'กำลังเดินทางไป รพ.',
            subtitle: tracking
                ? 'แจ้งลูกค้าทาง LINE แล้ว'
                : (d.hasDeparted ? 'เริ่มเดินทางแล้ว' : d.hospitalname),
            gradientColors: AppGradients.departure,
            onPressed: () {
              if (tracking) {
                Services().alertOK(
                  context,
                  'ติดตามอยู่',
                  'กำลังส่งตำแหน่งสำหรับรายการนี้อยู่แล้ว',
                );
                return;
              }
              _onStartDeparture(d);
            },
          ),
          SizedBox(height: AppTheme.gapSm),
        ],
        if (canCheckIn) ...[
          TesGradientActionButton(
            label: 'ถึงแล้ว — เช็คอิน',
            subtitle: 'บันทึกเวลาเข้าทำงานจริง',
            gradientColors: AppGradients.arrived,
            onPressed: () => _onCheckIn(d),
          ),
          SizedBox(height: AppTheme.gapSm),
        ],
        if (canCheckOut) ...[
          TesGradientActionButton(
            label: 'เสร็จสิ้น — เช็คเอาท์',
            subtitle: 'แจ้ง LINE ประเมิน (ไม่มีลิงก์ติดตาม)',
            gradientColors: AppGradients.checkout,
            onPressed: () => _onCheckOut(d),
          ),
          SizedBox(height: AppTheme.gapSm),
        ],
        Row(
      children: <Widget>[
        Expanded(
          child: TesGradientActionButton(
            label: 'แผนที่',
            gradientColors: AppGradients.map,
            onPressed: () {
              HospitalService().openMapsSheet(
                context,
                d.hospitalname,
                d.hospitalname,
                d.hosptlat,
                d.hostlong,
              );
            },
          ),
        ),
        SizedBox(width: AppTheme.gapSm),
        Expanded(
          child: TesGradientActionButton(
            label: 'นำถังลง',
            subtitle: '${d.tankhos}/${d.qty} ถัง',
            gradientColors: AppGradients.unload,
            onPressed: () => gotoChangePage(d),
          ),
        ),
        SizedBox(width: AppTheme.gapSm),
        Expanded(
          child: TesGradientActionButton(
            label: 'เก็บขน',
            subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
            gradientColors: AppGradients.factory,
            onPressed: () => gotoEmpScanPage(d),
          ),
        ),
      ],
    ),
      ],
    );
  }

  Future<void> _onStartDeparture(HospitalsModel d) async {
    final track = DriverLocationTrackService.instance;
    final result = await track.startDepartureToHospital(
      context: context,
      transactionId: d.id,
      hospitalId: d.hospitalid,
      hospitalName: d.hospitalname,
    );
    if (!mounted) return;

    if (!result.ok) {
      await Services().alertOK(
        context,
        'ไม่สามารถแจ้งการเดินทาง',
        result.errorMessage ?? 'เกิดข้อผิดพลาด',
      );
      return;
    }

    setState(() {});

    var detail = result.serverMessage;
    if (!result.lineSent) {
      detail += '\n\n(ลูกค้าอาจยังไม่ได้ผูก LINE หรือปิดการแจ้งเตือน)';
    } else if (result.trackUrl != null && result.trackUrl!.isNotEmpty) {
      detail += '\n\nลิงก์ติดตามถูกส่งใน LINE แล้ว';
    }

    await Services().alertOK(
      context,
      'แจ้งการเดินทางแล้ว',
      'กำลังไป ${result.hospitalName}\n$detail',
    );

    _refreshItemStatus(d.id, 'departing');
  }

  Future<void> _onCheckIn(HospitalsModel d) async {
    final result = await CollectionStatusService.instance.checkInAtHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
    );
    if (!mounted) return;
    if (!result.ok) {
      await Services().alertOK(context, 'เช็คอินไม่สำเร็จ', result.errorMessage ?? '');
      return;
    }
    await Services().alertOK(context, result.title ?? 'สำเร็จ', result.message ?? '');
    _refreshItemStatus(d.id, 'in_progress');
  }

  Future<void> _onCheckOut(HospitalsModel d) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('ยืนยันเช็คเอาท์', style: AppTheme.prompt(fontWeight: FontWeight.w700)),
        content: Text(
          'จบงานที่ ${d.hospitalname} และส่ง LINE ประเมินให้ลูกค้า?',
          style: AppTheme.prompt(),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('ยกเลิก')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('ยืนยัน')),
        ],
      ),
    );
    if (confirm != true || !mounted) return;

    final result = await CollectionStatusService.instance.checkOutFromHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
    );
    if (!mounted) return;
    if (!result.ok) {
      await Services().alertOK(context, 'เช็คเอาท์ไม่สำเร็จ', result.errorMessage ?? '');
      return;
    }
    await Services().alertOK(context, result.title ?? 'สำเร็จ', result.message ?? '');
    getData();
  }

  void _refreshItemStatus(String id, String status) {
    setState(() {
      for (var i = 0; i < data.length; i++) {
        if (data[i].id == id) {
          data[i].status = status;
          break;
        }
      }
    });
  }

  void gotoChangePage(HospitalsModel parameters) {
    final materialPageRoute = MaterialPageRoute<void>(
      builder: (BuildContext context) => Change(parameters: parameters),
    );
    Navigator.of(context).push(materialPageRoute).then((value) {
      getData();
    });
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
    final materialPageRoute = MaterialPageRoute<void>(
      builder: (BuildContext context) => EmpScan(parameters: parameters),
    );
    Navigator.of(context).push(materialPageRoute).then((value) {
      if (!mounted) return;
      final HospitalsModel res = value as HospitalsModel;
      final String id = res.id;
      for (var i = 0; i < data.length; i++) {
        if (id == data[i].id) {
          setState(() {
            data[i].sumwg = res.sumwg;
          });
          break;
        }
      }
    });
  }

  void getData() {
    hosCode = [];
    setState(() {
      data = <HospitalsModel>[];
    });
    final hosServ = HospitalService();
    hosServ.getTransection(context).then((value) {
      if (!mounted) return;
      hosCode = hosServ.hosCode;
      setState(() {
        data = value;
      });
    }).catchError((onError) {
      debugPrint('$onError');
    });
  }

  void scanQRCODE() {
    HospitalService().scanQrCODE(context).then((qr) {
      if (!mounted) return;
      if (qr == '') return;
      if (hosCode is! List || (hosCode as List).isEmpty) return;
      for (var d in hosCode as List) {
            final String hospitalcode = d['hospital_code'];
            if (qr == hospitalcode) {
              final String hosid = d['id'];
              var foundHos = 0;
              HospitalsModel? hos;
              for (final HospitalsModel dt in data) {
                final String dtHosid = dt.hospitalid;
                if (dtHosid == hosid) {
                  foundHos++;
                  hos = dt;
                }
              }
              if (foundHos == 1 && hos != null) {
                if (int.parse(hos.tankhos) < int.parse(hos.qty)) {
                  gotoChangePage(hos);
                } else {
                  gotoEmpScanPage(hos);
                }
              } else {
                if (foundHos == 0) {
                  Services().alertOK(context, qr, 'ไม่พบรายการสำหรับโรงพยาบาลนี้!!!');
                } else {
                  Services().alertOK(
                    context,
                    qr,
                    'พบโรงพยาบาลนี้มากกว่า 1 รายการ โปรดเลือกทำรายการด้วยตัวเอง',
                  );
                }
              }
              break;
            }
      }
    });
  }
}
