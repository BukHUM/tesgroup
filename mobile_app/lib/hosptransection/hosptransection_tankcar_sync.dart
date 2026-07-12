import 'package:flutterapp/hospitals/hospitals.model.dart';

/// Sync [HospitalsModel.tankcar] จาก `tn_tankcar` ใน POST transectiondtl/get
/// คืน true ถ้ามีการเปลี่ยนค่า
bool syncHospitalTankcarFromDtl(HospitalsModel parameters, dynamic rawTnTankcar) {
  if (rawTnTankcar == null) {
    return false;
  }
  final tntankcar = rawTnTankcar.toString().trim();
  if (tntankcar.isEmpty || tntankcar.toLowerCase() == 'null') {
    return false;
  }
  if (parameters.tankcar == tntankcar) {
    return false;
  }
  parameters.tankcar = tntankcar;
  return true;
}
