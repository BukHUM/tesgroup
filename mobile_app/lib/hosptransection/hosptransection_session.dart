import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:geolocator/geolocator.dart';

/// Mutable state for [HospTransction] — shared by actions and the page.
class HosptransectionSession {
  List<HospTransectionModel> datas = <HospTransectionModel>[];
  bool isLoading = true;
  bool isSavingNoData = false;
  int sign = 0;
  double totalTankWeight = 0;
  double totalWasteWeight = 0;
  dynamic qrcodecanover;
  List<dynamic> tankhos = <dynamic>[];
  Position? posGPS;
  late ResultTransectionEMP resultTransectionEMP;
  String qrcodeTest = '01-0000003';

  void recalcWeights() {
    totalTankWeight = 0;
    totalWasteWeight = 0;
    for (final item in datas) {
      totalTankWeight += double.tryParse(item.tankweight) ?? 0;
      totalWasteWeight += double.tryParse(item.wasteweight) ?? 0;
    }
  }

  void applyList(List<HospTransectionModel> list) {
    datas = list;
    recalcWeights();
  }
}
