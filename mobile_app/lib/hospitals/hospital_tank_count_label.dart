import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';

/// เป้าหมายถังที่ admin ใส่ใน transaction (ไม่ใช่จำนวนถังบนรถ)
bool hospitalHasQtyTarget(HospitalsModel d) {
  return hospitalUnloadTarget(d) > 0;
}

int hospitalUnloadDropped(HospitalsModel d) {
  return int.tryParse(d.tankhos.trim()) ?? 0;
}

int hospitalUnloadTarget(HospitalsModel d) {
  // โหมดถุง: qty = จำนวนถุงที่ตั้งในรายการเก็บขน ไม่ใช่เป้าถังลง
  if (TransactionCollectionMode.isBagOnly(d.tankcar)) {
    return 0;
  }
  final planned = int.tryParse(d.transactionQty.trim()) ?? 0;
  if (planned > 0) {
    return planned;
  }
  return 0;
}

/// จำนวนถุงที่ตั้งในรายการ (tankcar=N) — ไม่ใช้กับเป้าถังลง
int hospitalPlannedBagCount(HospitalsModel d) {
  if (!TransactionCollectionMode.isBagOnly(d.tankcar)) {
    return 0;
  }
  final planned = int.tryParse(d.transactionQty.trim()) ?? 0;
  if (planned > 0) {
    return planned;
  }
  return int.tryParse(d.qty.trim()) ?? 0;
}

/// ครบเงื่อนไขนำถังลงก่อนเก็บขน — มีเป้าเท่านั้นที่บังคับจำนวน
bool hospitalUnloadRequirementMet(HospitalsModel d) {
  if (!hospitalHasQtyTarget(d)) {
    return true;
  }
  return hospitalUnloadDropped(d) >= hospitalUnloadTarget(d);
}

/// ขยะโยน (tankcar=N) ไม่ต้องนำถังลงก่อนเข้าหน้าชั่งถุง
bool hospitalRequiresUnloadBeforeCollect(HospitalsModel d) {
  if (TransactionCollectionMode.isBagOnly(d.tankcar)) {
    return false;
  }
  return hospitalHasQtyTarget(d) && !hospitalUnloadRequirementMet(d);
}

/// แสดงจำนวนถังลงบนปุ่ม「นำถังลง」 — มีเป้าเท่านั้นที่แสดง x/y
String hospitalTankCountLabel(HospitalsModel d) {
  final dropped = hospitalUnloadDropped(d);
  if (!hospitalHasQtyTarget(d)) {
    return '$dropped';
  }
  var target = hospitalUnloadTarget(d);
  if (target < dropped) {
    target = dropped;
  }
  return '$dropped/$target';
}
