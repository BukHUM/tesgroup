import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';

class LocalDataServices {
  static SharedPreferences? _prefs;

  // Initialize SharedPreferences
  static Future<void> init() async {
    _prefs = await SharedPreferences.getInstance();
  }

  // Get SharedPreferences instance
  static Future<SharedPreferences> get prefs async {
    _prefs ??= await SharedPreferences.getInstance();
    return _prefs!;
  }

  // Save string data
  static Future<bool> saveString(String key, String value) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.setString(key, value);
  }

  // Get string data
  static Future<String?> getString(String key) async {
    final prefs = await LocalDataServices.prefs;
    return prefs.getString(key);
  }

  // Save integer data
  static Future<bool> saveInt(String key, int value) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.setInt(key, value);
  }

  // Get integer data
  static Future<int?> getInt(String key) async {
    final prefs = await LocalDataServices.prefs;
    return prefs.getInt(key);
  }

  // Save boolean data
  static Future<bool> saveBool(String key, bool value) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.setBool(key, value);
  }

  // Get boolean data
  static Future<bool?> getBool(String key) async {
    final prefs = await LocalDataServices.prefs;
    return prefs.getBool(key);
  }

  // Save double data
  static Future<bool> saveDouble(String key, double value) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.setDouble(key, value);
  }

  // Get double data
  static Future<double?> getDouble(String key) async {
    final prefs = await LocalDataServices.prefs;
    return prefs.getDouble(key);
  }

  // Save list of strings
  static Future<bool> saveStringList(String key, List<String> value) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.setStringList(key, value);
  }

  // Get list of strings
  static Future<List<String>?> getStringList(String key) async {
    final prefs = await LocalDataServices.prefs;
    return prefs.getStringList(key);
  }

  // Save JSON object
  static Future<bool> saveJson(String key, Map<String, dynamic> value) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.setString(key, json.encode(value));
  }

  // Get JSON object
  static Future<Map<String, dynamic>?> getJson(String key) async {
    final prefs = await LocalDataServices.prefs;
    final String? jsonString = prefs.getString(key);
    if (jsonString != null) {
      try {
        return json.decode(jsonString);
      } catch (e) {
        return null;
      }
    }
    return null;
  }

  // Save list of JSON objects
  static Future<bool> saveJsonList(String key, List<Map<String, dynamic>> value) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.setString(key, json.encode(value));
  }

  // Get list of JSON objects
  static Future<List<Map<String, dynamic>>?> getJsonList(String key) async {
    final prefs = await LocalDataServices.prefs;
    final String? jsonString = prefs.getString(key);
    if (jsonString != null) {
      try {
        final List<dynamic> jsonList = json.decode(jsonString);
        return jsonList.cast<Map<String, dynamic>>();
      } catch (e) {
        return null;
      }
    }
    return null;
  }

  // Remove data
  static Future<bool> remove(String key) async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.remove(key);
  }

  // Clear all data
  static Future<bool> clear() async {
    final prefs = await LocalDataServices.prefs;
    return await prefs.clear();
  }

  // Check if key exists
  static Future<bool> containsKey(String key) async {
    final prefs = await LocalDataServices.prefs;
    return prefs.containsKey(key);
  }

  // Get all keys
  static Future<Set<String>> getKeys() async {
    final prefs = await LocalDataServices.prefs;
    return prefs.getKeys();
  }

  // User-specific data methods
  static Future<bool> saveUserData(Map<String, dynamic> userData) async {
    return await saveJson('user_data', userData);
  }

  static Future<Map<String, dynamic>?> getUserData() async {
    return await getJson('user_data');
  }

  static Future<bool> clearUserData() async {
    return await remove('user_data');
  }

  // Settings methods
  static Future<bool> saveSetting(String key, dynamic value) async {
    if (value is String) {
      return await saveString('setting_$key', value);
    } else if (value is int) {
      return await saveInt('setting_$key', value);
    } else if (value is bool) {
      return await saveBool('setting_$key', value);
    } else if (value is double) {
      return await saveDouble('setting_$key', value);
    } else if (value is Map<String, dynamic>) {
      return await saveJson('setting_$key', value);
    }
    return false;
  }

  static Future<T?> getSetting<T>(String key) async {
    final prefs = await LocalDataServices.prefs;
    if (T == String) {
      return prefs.getString('setting_$key') as T?;
    } else if (T == int) {
      return prefs.getInt('setting_$key') as T?;
    } else if (T == bool) {
      return prefs.getBool('setting_$key') as T?;
    } else if (T == double) {
      return prefs.getDouble('setting_$key') as T?;
    }
    return null;
  }
}

class ModelCheckIN {
  String? fullname;
  String? checkin;

  ModelCheckIN({this.fullname, this.checkin});

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'fullname': fullname,
      'checkin': checkin,
    };
  }

  // Create from JSON
  factory ModelCheckIN.fromJson(Map<String, dynamic> json) {
    return ModelCheckIN(
      fullname: json['fullname'],
      checkin: json['checkin'],
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<ModelCheckIN> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<ModelCheckIN> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => ModelCheckIN.fromJson(json)).toList();
  }

  // Save to local storage
  static Future<bool> saveToLocal(String key, List<ModelCheckIN> list) async {
    return await LocalDataServices.saveJsonList(key, toJsonList(list));
  }

  // Load from local storage
  static Future<List<ModelCheckIN>?> loadFromLocal(String key) async {
    final jsonList = await LocalDataServices.getJsonList(key);
    if (jsonList != null) {
      return fromJsonList(jsonList);
    }
    return null;
  }

  // Legacy method for compatibility
  List<ModelCheckIN> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }
}