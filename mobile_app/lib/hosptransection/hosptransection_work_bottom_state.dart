import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';

/// สถานะปุ่มล่างหน้างานชั่ง
/// - โหมดถัง: ชั่ง → รูป (1–5) → ยืนยันลูกค้า → ยืนยัน TES
/// - โหมดเก็บถุง (tankcar=N): รูปได้ก่อนชั่ง / ไม่สแกน QR ถัง — PIN ไม่บังคับ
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

  /// เก็บถุง — ไม่บังคับยืนยันลูกค้าก่อนเช็คเอาท์/TES
  bool get customerConfirmRequired => !isBagOnly;

  bool get tesSignComplete => MobileSignModePolicy.tesStepComplete(emp);

  bool get workflowLocked => tesSignComplete;

  bool get canWeigh => !workflowLocked && signCount <= 1;

  /// ถังต้องชั่งก่อนถ่ายรูป — ถุงถ่ายรูปได้ทันที (หลักฐานก่อนขึ้นรถ)
  bool get canPhotos {
    if (workflowLocked || photosAtMax) return false;
    if (isBagOnly) return true;
    return hasWeighed;
  }

  bool get canPin =>
      hasWeighed && photosComplete && !pinComplete && !workflowLocked;

  bool get canTesSign =>
      hasWeighed &&
      photosComplete &&
      (!customerConfirmRequired || pinComplete) &&
      !tesSignComplete;

  /// พร้อมเช็คเอาท์จากมุมมองหน้างาน (ต้องลงชื่อ TES ด้วย)
  bool get readyForCheckout =>
      hasWeighed &&
      photosComplete &&
      (!customerConfirmRequired || pinComplete) &&
      tesSignComplete;

  String get weighLabel => isBagOnly ? 'ชั่งถุง' : 'ชั่งน้ำหนัก';

  String weighSubtitle(String countLabel, String weightLabel) {
    if (isBagOnly) {
      return 'ชั่งได้หลายรอบ · $countLabel / $weightLabel';
    }
    return 'สแกน QR → ชั่ง → ยืนยัน · $countLabel / $weightLabel';
  }

  String get photosSubtitle {
    if (!isBagOnly && !hasWeighed) return 'ชั่งก่อน';
    if (photosAtMax) return 'ครบ $photosMax รูป';
    if (photosComplete) return '$photoCount/$photosMax รูป · เพิ่มได้อีก';
    if (isBagOnly) {
      return 'ถุงแดง/กระเพาะ ก่อนเช็คเอาท์';
    }
    return 'อย่างน้อย $minPhotosRequired รูป (สูงสุด $photosMax)';
  }

  String get pinLabel =>
      MobileSignModePolicy.customerActionLabel(complete: pinComplete, emp: emp);

  String get pinSubtitle {
    if (!hasWeighed) return 'ชั่งก่อน';
    if (!photosComplete) return 'ถ่ายรูปก่อน';
    if (pinComplete) return 'ลูกค้ายืนยัน';
    if (isBagOnly) return 'ไม่บังคับ';
    return 'ถัดไป';
  }

  String get tesLabel =>
      MobileSignModePolicy.tesActionLabel(complete: tesSignComplete);

  String get tesSubtitle {
    if (!hasWeighed) return 'ชั่งก่อน';
    if (!photosComplete) return 'ถ่ายรูปก่อน';
    if (customerConfirmRequired && !pinComplete) return 'ลูกค้าก่อน';
    return 'TES';
  }
}
