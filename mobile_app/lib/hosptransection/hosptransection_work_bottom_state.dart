import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';

/// สถานะปุ่มล่างหน้างานชั่ง
/// - โหมดถัง: ชั่ง → รูป (1–5) → ยืนยันลูกค้า / TES (ลำดับใดก็ได้) → เช็คเอาท์เมื่อครบทั้งคู่
/// - โหมดเก็บถุง (tankcar=N): รูปได้ก่อนชั่ง / ไม่สแกน QR ถัง — PIN ไม่บังคับก่อนเช็คเอาท์
class HosptransectionWorkBottomState {
  const HosptransectionWorkBottomState({
    required this.weighedTankCount,
    required this.emp,
    required this.signCount,
    this.isBagOnly = false,
  });

  static const int minPhotosRequired = 1;
  static const int maxPhotosAllowed = 5;

  final int weighedTankCount;
  final ResultTransectionEMP emp;
  final int signCount;
  final bool isBagOnly;

  bool get hasWeighed => weighedTankCount > 0;

  bool get photosComplete => emp.photosComplete;

  int get photoCount => emp.photoCount;

  int get photosMax =>
      emp.photosMax > 0 ? emp.photosMax : maxPhotosAllowed;

  bool get photosAtMax => photoCount >= photosMax;

  bool get pinComplete => MobileSignModePolicy.customerStepComplete(emp);

  /// เก็บถุง — ไม่บังคับยืนยันลูกค้าก่อนเช็คเอาท์
  bool get customerConfirmRequired => !isBagOnly;

  bool get tesSignComplete => MobileSignModePolicy.tesStepComplete(emp);

  /// ล็อกชั่ง/รูปหลัง TES ลงชื่อแล้ว (กันแก้รายการต่อ)
  bool get workflowLocked => tesSignComplete;

  bool get canWeigh => !workflowLocked && signCount <= 1;

  /// ถังต้องชั่งก่อนถ่ายรูป — ถุงถ่ายรูปได้ทันที (หลักฐานก่อนขึ้นรถ)
  bool get canPhotos {
    if (workflowLocked || photosAtMax) return false;
    if (isBagOnly) return true;
    return hasWeighed;
  }

  /// ลูกค้ายืนยันได้หลังรูปครบ — ไม่ต้องรอ TES (ลำดับใครก่อนก็ได้)
  bool get canPin => hasWeighed && photosComplete && !pinComplete;

  /// TES ลงชื่อได้หลังรูปครบ — ไม่ต้องรอลูกค้า (ลำดับใครก่อนก็ได้)
  bool get canTesSign =>
      hasWeighed && photosComplete && !tesSignComplete;

  /// พร้อมเช็คเอาท์จากมุมมองหน้างาน (ต้องลงชื่อ TES ด้วย; ถังต้องมียืนยันลูกค้า)
  bool get readyForCheckout =>
      hasWeighed &&
      photosComplete &&
      (!customerConfirmRequired || pinComplete) &&
      tesSignComplete;

  String get weighLabel => isBagOnly ? 'ชั่งถุง' : 'ชั่งน้ำหนัก';

  String weighSubtitle(String countLabel, String weightLabel) {
    if (isBagOnly) {
      return 'จำนวน : $countLabel / $weightLabel';
    }
    return 'สแกน QR → ชั่ง → ยืนยัน · $countLabel / $weightLabel';
  }

  String get photosSubtitle {
    if (!isBagOnly && !hasWeighed) return 'ชั่งก่อน';
    if (photosAtMax) return 'ครบ $photosMax รูป';
    if (photosComplete) return '$photoCount/$photosMax รูป · เพิ่มได้อีก';
    if (isBagOnly) {
      return 'ถุงแดง';
    }
    return 'อย่างน้อย $minPhotosRequired รูป (สูงสุด $photosMax)';
  }

  String get pinLabel =>
      MobileSignModePolicy.customerActionLabel(complete: pinComplete, emp: emp);

  String get pinSubtitle {
    if (!hasWeighed) return 'ชั่งก่อน';
    if (!photosComplete) return 'ถ่ายรูปก่อน';
    if (pinComplete) {
      if (emp.portalDeferred && !emp.customerConfirmed) {
        return 'รอพอร์ทัล';
      }
      return 'ลูกค้ายืนยัน';
    }
    if (isBagOnly) return 'ลูกค้า';
    return 'ถัดไป';
  }

  String get tesLabel =>
      MobileSignModePolicy.tesActionLabel(complete: tesSignComplete);

  String get tesSubtitle {
    if (!hasWeighed) return 'ชั่งก่อน';
    if (!photosComplete) return 'ถ่ายรูปก่อน';
    return 'TES';
  }
}
