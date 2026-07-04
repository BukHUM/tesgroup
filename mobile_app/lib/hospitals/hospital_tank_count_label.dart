import 'package:flutterapp/hospitals/hospitals.model.dart';

/// แสดงจำนวนถังลง / เป้าหมายบนปุ่ม「นำถังลง」
String hospitalTankCountLabel(HospitalsModel d) {
  final dropped = int.tryParse(d.tankhos.trim()) ?? 0;
  var target = int.tryParse(d.qty.trim()) ?? 0;
  if (target < dropped) {
    target = dropped;
  }
  return '$dropped/$target';
}
