import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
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
    return Row(
      children: <Widget>[
        Expanded(
          child: TesGradientActionButton(
            label: 'แผนที่',
            gradientColors: const [
              Color(0xFF059669),
              Color(0xFF34D399),
            ],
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
            gradientColors: const [
              Color(0xFFF59E0B),
              Color(0xFFFBBF24),
            ],
            onPressed: () => gotoChangePage(d),
          ),
        ),
        SizedBox(width: AppTheme.gapSm),
        Expanded(
          child: TesGradientActionButton(
            label: 'เก็บขน',
            subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
            gradientColors: const [
              AppTheme.primary700,
              AppTheme.primary500,
            ],
            onPressed: () => gotoEmpScanPage(d),
          ),
        ),
      ],
    );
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
