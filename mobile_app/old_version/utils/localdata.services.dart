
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
    this.fullname,
    this.checkin,
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<ModelCheckIN> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(fromJsonToList(newData));}
    for (var item in json) {
      _data.add(fromJsonToList(item));
    }
    return _data;
  }
  fromJsonToList(dynamic json) {
    fullname = json['full_name'].toString();
    checkin = json['checkin'].toString();
  }
} // Class-Model: MapDataLocalCheckIN 