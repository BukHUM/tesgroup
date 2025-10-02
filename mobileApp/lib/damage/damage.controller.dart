import '../utils/services.dart';
import 'damage.model.dart';

class DamageController {
  // Get all damages
  static Future<List<DamageModel>> getDamages() async {
    try {
      var response = await Services.getData('/damages');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DamageModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting damages: $e');
      return [];
    }
  }

  // Get damage by ID
  static Future<DamageModel?> getDamageById(String id) async {
    try {
      var response = await Services.getData('/damages/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return DamageModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting damage by ID: $e');
      return null;
    }
  }

  // Get damages by QR code
  static Future<List<DamageModel>> getDamagesByQrCode(String qrcode) async {
    try {
      var response = await Services.getData('/damages/qrcode/$qrcode');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DamageModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting damages by QR code: $e');
      return [];
    }
  }

  // Search damages
  static Future<List<DamageModel>> searchDamages({
    String? query,
    String? damageType,
    String? damageLevel,
    String? status,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (query != null && query.isNotEmpty) queryParams['query'] = query;
      if (damageType != null && damageType.isNotEmpty) queryParams['damage_type'] = damageType;
      if (damageLevel != null && damageLevel.isNotEmpty) queryParams['damage_level'] = damageLevel;
      if (status != null && status.isNotEmpty) queryParams['status'] = status;
      if (dateFrom != null && dateFrom.isNotEmpty) queryParams['date_from'] = dateFrom;
      if (dateTo != null && dateTo.isNotEmpty) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/damages/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DamageModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching damages: $e');
      return [];
    }
  }

  // Create damage report
  static Future<Map<String, dynamic>> createDamageReport({
    required String qrcode,
    required String damageType,
    required String damageDescription,
    required String damageLevel,
    String? location,
    String? notes,
    String? images,
  }) async {
    try {
      var damageData = {
        'qrcode': qrcode,
        'damageType': damageType,
        'damageDescription': damageDescription,
        'damageLevel': damageLevel,
        'location': location,
        'notes': notes,
        'images': images,
        'status': 'reported',
        'reportedDate': DateTime.now().toIso8601String(),
        'createdate': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(damageData, endpoint: '/damages');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'รายงานความเสียหายไม่สำเร็จ',
          'data': responseData['data'],
        };
      } else {
        return {
          'success': false,
          'message': 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
          'data': null,
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'เกิดข้อผิดพลาด: ${e.toString()}',
        'data': null,
      };
    }
  }

  // Update damage
  static Future<Map<String, dynamic>> updateDamage({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/damages/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตความเสียหายไม่สำเร็จ',
          'data': responseData['data'],
        };
      } else {
        return {
          'success': false,
          'message': 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
          'data': null,
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'เกิดข้อผิดพลาด: ${e.toString()}',
        'data': null,
      };
    }
  }

  // Fix damage
  static Future<Map<String, dynamic>> fixDamage({
    required String id,
    required String fixedBy,
    String? notes,
  }) async {
    try {
      var fixData = {
        'status': 'fixed',
        'fixedBy': fixedBy,
        'fixedDate': DateTime.now().toIso8601String(),
        'notes': notes,
        'updatedate': DateTime.now().toIso8601String(),
      };

      var response = await Services.putData(fixData, endpoint: '/damages/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'แก้ไขความเสียหายไม่สำเร็จ',
          'data': responseData['data'],
        };
      } else {
        return {
          'success': false,
          'message': 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
          'data': null,
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'เกิดข้อผิดพลาด: ${e.toString()}',
        'data': null,
      };
    }
  }

  // Delete damage
  static Future<Map<String, dynamic>> deleteDamage(String id) async {
    try {
      var response = await Services.deleteData('/damages/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบความเสียหายไม่สำเร็จ',
        };
      } else {
        return {
          'success': false,
          'message': 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'เกิดข้อผิดพลาด: ${e.toString()}',
      };
    }
  }

  // Get damage statistics
  static Future<Map<String, dynamic>> getDamageStatistics() async {
    try {
      var response = await Services.getData('/damages/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting damage statistics: $e');
      return {};
    }
  }

  // Validate damage data
  static Map<String, String> validateDamageData({
    required String? qrcode,
    required String? damageType,
    required String? damageDescription,
    required String? damageLevel,
  }) {
    Map<String, String> errors = {};

    if (qrcode == null || qrcode.trim().isEmpty) {
      errors['qrcode'] = 'กรุณากรอก QR Code';
    }

    if (damageType == null || damageType.trim().isEmpty) {
      errors['damageType'] = 'กรุณาเลือกประเภทความเสียหาย';
    }

    if (damageDescription == null || damageDescription.trim().isEmpty) {
      errors['damageDescription'] = 'กรุณากรอกคำอธิบายความเสียหาย';
    }

    if (damageLevel == null || damageLevel.trim().isEmpty) {
      errors['damageLevel'] = 'กรุณาเลือกระดับความเสียหาย';
    }

    return errors;
  }

  // Get damages by status
  static Future<List<DamageModel>> getDamagesByStatus(String status) async {
    try {
      var response = await Services.getData('/damages/status/$status');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DamageModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting damages by status: $e');
      return [];
    }
  }

  // Get recent damages
  static Future<List<DamageModel>> getRecentDamages({int limit = 10}) async {
    try {
      var response = await Services.getData('/damages/recent?limit=$limit');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DamageModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting recent damages: $e');
      return [];
    }
  }

  // Get damages by date range
  static Future<List<DamageModel>> getDamagesByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {
        'date_from': dateFrom,
        'date_to': dateTo,
      };

      var response = await Services.getData('/damages/date-range', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DamageModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting damages by date range: $e');
      return [];
    }
  }
}