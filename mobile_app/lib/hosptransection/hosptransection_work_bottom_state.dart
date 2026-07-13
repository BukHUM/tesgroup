import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';

/// สถานะปุ่มล่างหน้างานชั่ง — เปิดตามลำดับ ชั่ง → รูป → ยืนยันลูกค้า → ยืนยัน TES
/// โหมดเก็บถุง (tankcar=N): ยืนยันลูกค้า/PIN ไม่บังคับ — TES กดได้หลังถ่ายรูปครบ
class HosptransectionWorkBottomState {
  const HosptransectionWorkBottomState({
    required this.weighedTankCount,
    required this.emp,
    required this.signCount,
    this.isBagOnly = false,
  });

  final int weighedTankCount;
  final ResultTransectionEMP emp;
  final int signCount;
  final bool isBagOnly;

  bool get hasWeighed => weighedTankCount > 0;

  bool get photosComplete => emp.photosComplete;

  bool get pinComplete => MobileSignModePolicy.customerStepComplete(emp);

  /// เก็บถุง — ไม่บังคับยืนยันลูกค้าก่อนเช็คเอาท์/TES
  bool get customerConfirmRequired => !isBagOnly;

  bool get tesSignComplete => MobileSignModePolicy.tesStepComplete(emp);

  bool get workflowLocked => tesSignComplete;

  bool get canWeigh => !workflowLocked && signCount <= 1;

  bool get canPhotos => hasWeighed && !photosComplete && !workflowLocked;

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
      return 'จำนวนถุง + ชั่งรวม · $countLabel / $weightLabel';
    }
    return 'สแกน QR → ชั่ง → ยืนยัน · $countLabel / $weightLabel';
  }

  String get photosSubtitle {
    if (!hasWeighed) return 'ชั่งก่อน';
    if (photosComplete) return 'ครบแล้ว';
    return 'ถัดไป';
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
