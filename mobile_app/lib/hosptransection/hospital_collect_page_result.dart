import 'package:flutterapp/hosptransection/hosptransection.model.dart';

/// ผลลัพธ์ตอนปิดหน้างานชั่ง — ให้หน้ารายการอัปเดตปุ่มเช็คเอาท์ทันที
class HospitalCollectPageResult {
  const HospitalCollectPageResult({
    required this.rows,
    required this.checkoutReady,
    this.sumWg = '0',
  });

  final List<HospTransectionModel> rows;
  final bool checkoutReady;
  final String sumWg;
}
