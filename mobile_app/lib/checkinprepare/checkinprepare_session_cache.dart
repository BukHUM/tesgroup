import 'dart:convert';

import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/services_models.dart';

/// เก็บ session สแกนเข้างานในเครื่อง (วันเดียวกัน) — กลับเข้าหน้าใหม่ไม่หาย
class CheckInPrepareSessionCache {
  CheckInPrepareSessionCache._();

  static String sessionKeyForToday() {
    final now = DateTime.now();
    final y = now.year.toString().padLeft(4, '0');
    final m = now.month.toString().padLeft(2, '0');
    final d = now.day.toString().padLeft(2, '0');
    return '${Services().keyCheckInPrepareSession}_$y-$m-$d';
  }

  static bool hasRestorableData(CheckInPrepareController controller) {
    return controller.datas.isNotEmpty ||
        controller.carID.isNotEmpty ||
        controller.dataBin.group1.isNotEmpty ||
        controller.dataBin.group2.isNotEmpty;
  }

  static Future<void> saveFacId(String facId) async {
    final trimmed = facId.trim();
    if (trimmed.isEmpty) {
      return;
    }
    await Services().setGlobalVariable(
      Services().keyCheckInPrepareFacID,
      trimmed,
    );
  }

  static Future<void> save(CheckInPrepareController controller) async {
    if (controller.facID.trim().isEmpty || !hasRestorableData(controller)) {
      return;
    }
    await saveFacId(controller.facID);
    final payload = <String, dynamic>{
      'fac_id': controller.facID,
      'car_id': controller.carID,
      'car_no': controller.carNo,
      'is_need_check_in': controller.isNeedCheckIN,
      'newscan': controller.newscan,
      'checkin': controller.datas.map((row) => row.toJson()).toList(),
      'bin_fac': controller.dataBin.group1.map(_tankToJson).toList(),
      'bin_car': controller.dataBin.group2.map(_tankToJson).toList(),
    };
    await Services().setGlobalVariable(
      sessionKeyForToday(),
      json.encode(payload),
    );
  }

  static Future<bool> restore(CheckInPrepareController controller) async {
    final raw = await Services().getGlobalVariable(sessionKeyForToday());
    if (raw.trim().isEmpty) {
      return false;
    }
    try {
      final decoded = json.decode(raw);
      if (decoded is! Map) {
        return false;
      }
      final map = Map<String, dynamic>.from(decoded);

      final facId = map['fac_id']?.toString().trim() ?? '';
      if (facId.isNotEmpty) {
        controller.facID = facId;
      }
      controller.carID = map['car_id']?.toString().trim() ?? '';
      controller.carNo = map['car_no']?.toString().trim() ?? '';
      final needCheckIn = map['is_need_check_in'];
      if (needCheckIn is bool) {
        controller.isNeedCheckIN = needCheckIn;
      }
      controller.newscan = map['newscan']?.toString() ?? '0';

      final checkin = map['checkin'];
      if (checkin is List) {
        controller.datas = checkin
            .whereType<Map>()
            .map((row) => MapDataLocalCheckIN.fromJson(
                  Map<String, dynamic>.from(row),
                ))
            .toList();
      }

      controller.dataBin.group1 = TankChangeServiceModel.toMyLIST(
        map['bin_fac'],
        null,
      );
      controller.dataBin.group2 = TankChangeServiceModel.toMyLIST(
        map['bin_car'],
        null,
      );
      controller.syncCarNoFromDatas();

      if (controller.carID.isNotEmpty) {
        final sv = Services();
        await sv.setGlobalVariable(sv.keyCarID, controller.carID);
        if (controller.carNo.trim().isNotEmpty) {
          await sv.setGlobalVariable(sv.keyCarNo, controller.carNo.trim());
        }
      }
      if (facId.isNotEmpty) {
        await saveFacId(facId);
      }

      return hasRestorableData(controller);
    } catch (_) {
      return false;
    }
  }

  static Future<String> readStoredFacId() async {
    return Services().getGlobalVariable(Services().keyCheckInPrepareFacID);
  }

  /// ล้าง session เริ่มงานหลังเช็คเอาท์ครบทีม
  static Future<void> clear() async {
    final sv = Services();
    await sv.setGlobalVariable(sessionKeyForToday(), '');
    await sv.setGlobalVariable(sv.keyCheckInPrepareFacID, '');
    await sv.setGlobalVariable(sv.keyCarID, '');
    await sv.setGlobalVariable(sv.keyCarNo, '');
  }

  static Map<String, dynamic> _tankToJson(TankChangeServiceModel tank) {
    return <String, dynamic>{
      'id': tank.id,
      'qr_id': tank.qrid,
      'qr': tank.qr,
      'tank_weight': tank.tankweight,
      'onsite': tank.onsite,
      'newscan': tank.newscan,
    };
  }
}
