import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.controller.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_collection_actions.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';

/// สแกน QR รพ. แล้วเปิด flow ลงถัง / เก็บขน
void handleHospitalQrScan({
  required BuildContext context,
  required List<HospitalsModel> data,
  required dynamic hosCode,
  required HospitalsCollectionActions actions,
}) {
  HospitalService().scanQrCODE(context).then((qr) {
    if (!context.mounted) return;
    if (qr.isEmpty) return;
    if (hosCode is! List || hosCode.isEmpty) return;

    for (final d in hosCode) {
      final hospitalcode = d['hospital_code']?.toString() ?? '';
      if (qr != hospitalcode) continue;

      final hosid = d['id']?.toString() ?? '';
      var foundHos = 0;
      HospitalsModel? hos;
      for (final dt in data) {
        if (dt.hospitalid == hosid) {
          foundHos++;
          hos = dt;
        }
      }
      if (foundHos == 1 && hos != null) {
        if (hos.tripLocked) {
          Services().alertOK(context, 'รอเที่ยวก่อน', hos.tripLockMessage);
          return;
        }
        final mustUnloadFirst =
            !MobileAppPolicy.bypassHospitalUnloadRequirement() &&
                hospitalRequiresUnloadBeforeCollect(hos);
        if (mustUnloadFirst) {
          actions.gotoChangePage(hos);
        } else {
          actions.gotoEmpScanPage(hos);
        }
      } else if (foundHos == 0) {
        Services().alertOK(context, qr, 'ไม่พบรายการสำหรับโรงพยาบาลนี้!!!');
      } else {
        Services().alertOK(
          context,
          qr,
          'พบโรงพยาบาลนี้มากกว่า 1 รายการ โปรดเลือกทำรายการด้วยตัวเอง',
        );
      }
      break;
    }
  });
}
