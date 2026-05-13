
import 'package:shared_preferences/shared_preferences.dart';


class LocalDataServices {
  LocalDataServices();

  static const keyLocalCheckIN = 'LocalCheckIN';
  static const keyUserID = 'LocalUserID';
 
  // GET-SET Local Data
  Future<bool> setGlobalVariable(String key,String value) async {
    SharedPreferences prefsSet = await SharedPreferences.getInstance();
    var res = await prefsSet.setString(key, value);
    return res;
  }
  Future<String> getGlobalVariable(String key) async {
    SharedPreferences prefsGet = await SharedPreferences.getInstance();
    var res = prefsGet.getString(key) ?? '';
    return res;
  } // GET-SET Local Data



  // Local: CheckIN
  Future<String>getLocalCheckIN() async {
    return await getGlobalVariable(keyLocalCheckIN);
  }






}




// Class-Model: MapDataLocalCheckIN
class ModelCheckIN {
  String fullname;
  String checkin;
  ModelCheckIN({
    this.fullname = '',
    this.checkin = '',
  });
  List<ModelCheckIN> toMyLIST(dynamic json, dynamic newData) {
    final List<ModelCheckIN> data = <ModelCheckIN>[];
    if (newData != null && newData != '') {
      data.add(fromJsonToList(newData));
    }
    for (final item in json as List<dynamic>) {
      data.add(fromJsonToList(item));
    }
    return data;
  }

  ModelCheckIN fromJsonToList(dynamic json) {
    return ModelCheckIN(
      fullname: json['full_name'].toString(),
      checkin: json['checkin'].toString(),
    );
  }
} // Class-Model: MapDataLocalCheckIN 