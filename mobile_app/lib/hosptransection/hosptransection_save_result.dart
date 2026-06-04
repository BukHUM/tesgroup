import 'package:flutterapp/hosptransection/hosptransection.model.dart';

/// API result from `api/transectiondtl/save`.
class SaveTransectionDTLModel {
  HospTransectionModel? newData;
  dynamic jsonData;

  SaveTransectionDTLModel({
    this.newData,
    this.jsonData,
  });
}
