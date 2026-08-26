import 'dart:convert';

import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/utils/services.dart';

/// เก็บ session สแกนเข้างานในเครื่อง (ต่อ user + วันเดียวกัน) — กลับเข้าหน้าใหม่ไม่หาย
class CheckInPrepareSessionCache {
  CheckInPrepareSessionCache._();

  static String sessionKeyForUserAndToday(String userKey) {
    final trimmed = userKey.trim();
    if (trimmed.isEmpty) {
      return '';
    }
    final now = DateTime.now();
    final y = now.year.toString().padLeft(4, '0');
    final m = now.month.toString().padLeft(2, '0');
    final d = now.day.toString().padLeft(2, '0');
    return '${Services().keyCheckInPrepareSession}_${trimmed}_$y-$m-$d';
  }

  static String facIdStorageKey(String userKey) {
    final trimmed = userKey.trim();
    if (trimmed.isEmpty) {
      return Services().keyCheckInPrepareFacID;
    }
    return '${Services().keyCheckInPrepareFacID}_$trimmed';
  }

  static String carIdStorageKey(String userKey) {
    final trimmed = userKey.trim();
    if (trimmed.isEmpty) {
      return Services().keyCarID;
    }
    return '${Services().keyCarID}_$trimmed';
  }

  static String carNoStorageKey(String userKey) {
    final trimmed = userKey.trim();
    if (trimmed.isEmpty) {
      return Services().keyCarNo;
    }
    return '${Services().keyCarNo}_$trimmed';
  }

  static bool hasRestorableData(CheckInPrepareController controller) {
    return controller.datas.isNotEmpty ||
        controller.carID.isNotEmpty ||
        controller.tanksScannedOntoCarThisSession.isNotEmpty ||
        controller.pendingTankQrsBeforeCar.isNotEmpty;
  }

  static Future<void> saveFacId(String facId, String userKey) async {
    final trimmed = facId.trim();
    if (trimmed.isEmpty || userKey.trim().isEmpty) {
      return;
    }
    await Services().setGlobalVariable(facIdStorageKey(userKey), trimmed);
  }

  static Future<void> save(CheckInPrepareController controller) async {
    final userKey = controller.sessionUserKey.trim();
    if (userKey.isEmpty) {
      return;
    }
    final sessionKey = sessionKeyForUserAndToday(userKey);
    if (sessionKey.isEmpty) {
      return;
    }

    // ลบรายการสแกนออกหมดแล้ว — ต้องล้าง session ที่เก็บไว้
    // ไม่งั้น restore ตอนรีเฟรชจะดึงรายการที่ลบไปกลับมาแสดงอีก
    if (!hasRestorableData(controller)) {
      await Services().setGlobalVariable(sessionKey, '');
      return;
    }

    if (controller.facID.trim().isEmpty) {
      return;
    }
    await saveFacId(controller.facID, userKey);
    final payload = <String, dynamic>{
      'owner_user_key': userKey,
      'fac_id': controller.facID,
      'car_id': controller.carID,
      'car_no': controller.carNo,
      'is_need_check_in': controller.isNeedCheckIN,
      'newscan': controller.newscan,
      'checkin': controller.datas.map((row) => row.toJson()).toList(),
      'bin_fac': controller.dataBin.group1.map(_tankToJson).toList(),
      'bin_car': controller.tanksScannedOntoCarThisSession
          .map(_tankToJson)
          .toList(),
      'pending_tank_qrs': List<String>.from(controller.pendingTankQrsBeforeCar),
    };
    await Services().setGlobalVariable(sessionKey, json.encode(payload));
  }

  static Future<bool> restore(CheckInPrepareController controller) async {
    final userKey = controller.sessionUserKey.trim();
    if (userKey.isEmpty) {
      return false;
    }

    final sessionKey = sessionKeyForUserAndToday(userKey);
    if (sessionKey.isEmpty) {
      return false;
    }

    final raw = await Services().getGlobalVariable(sessionKey);
    if (raw.trim().isEmpty) {
      return false;
    }
    try {
      final decoded = json.decode(raw);
      if (decoded is! Map) {
        return false;
      }
      final map = Map<String, dynamic>.from(decoded);

      final owner = map['owner_user_key']?.toString().trim() ?? '';
      if (owner.isNotEmpty && owner != userKey) {
        return false;
      }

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
            .map(
              (row) =>
                  MapDataLocalCheckIN.fromJson(Map<String, dynamic>.from(row)),
            )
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
      controller.pendingTankQrsBeforeCar
        ..clear()
        ..addAll(
          (map['pending_tank_qrs'] is List)
              ? (map['pending_tank_qrs'] as List)
                    .map((e) => e.toString().trim())
                    .where((e) => e.isNotEmpty)
              : const <String>[],
        );
      controller.syncNewscanCount();
      controller.syncCarNoFromDatas();

      if (controller.carID.isNotEmpty) {
        final sv = Services();
        await sv.setGlobalVariable(carIdStorageKey(userKey), controller.carID);
        if (controller.carNo.trim().isNotEmpty) {
          await sv.setGlobalVariable(
            carNoStorageKey(userKey),
            controller.carNo.trim(),
          );
        }
      }
      if (facId.isNotEmpty) {
        await saveFacId(facId, userKey);
      }

      return hasRestorableData(controller);
    } catch (_) {
      return false;
    }
  }

  static Future<String> readStoredFacId(String userKey) async {
    if (userKey.trim().isEmpty) {
      return '';
    }
    return Services().getGlobalVariable(facIdStorageKey(userKey));
  }

  /// ล้าง session เริ่มงานหลังเช็คเอาท์ครบทีม / จบวัน
  static Future<void> clear({required String userKey}) async {
    final trimmed = userKey.trim();
    final sv = Services();
    if (trimmed.isNotEmpty) {
      await sv.setGlobalVariable(sessionKeyForUserAndToday(trimmed), '');
      await sv.setGlobalVariable(facIdStorageKey(trimmed), '');
      await sv.setGlobalVariable(carIdStorageKey(trimmed), '');
      await sv.setGlobalVariable(carNoStorageKey(trimmed), '');
    }
    // Legacy shared keys (pre user-scope) — avoid bleeding into the next account.
    await sv.setGlobalVariable(sv.keyCheckInPrepareFacID, '');
    await sv.setGlobalVariable(sv.keyCarID, '');
    await sv.setGlobalVariable(sv.keyCarNo, '');
    final now = DateTime.now();
    final y = now.year.toString().padLeft(4, '0');
    final m = now.month.toString().padLeft(2, '0');
    final d = now.day.toString().padLeft(2, '0');
    await sv.setGlobalVariable('${sv.keyCheckInPrepareSession}_$y-$m-$d', '');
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
