import '../utils/services.dart';
import 'firstweight.model.dart';

class FirstWeightController {
  // Get first weights by zone
  static Future<List<FirstWeightModel>> getFirstWeights(String zoneid) async {
    try {
      var response = await Services.getData('/firstweight/zone/$zoneid');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FirstWeightModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting first weights: $e');
      return [];
    }
  }

  // Get first weight by ID
  static Future<FirstWeightModel?> getFirstWeightById(String id) async {
    try {
      var response = await Services.getData('/firstweight/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return FirstWeightModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting first weight by ID: $e');
      return null;
    }
  }

  // Submit first weight
  static Future<Map<String, dynamic>> submitFirstWeight({
    required String zoneid,
    required String qrcode,
    required String tankweight,
    String? location,
  }) async {
    try {
      var firstWeightData = {
        'zoneid': zoneid,
        'qrcode': qrcode,
        'tankweight': tankweight,
        'location': location,
        'createdate': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(firstWeightData, endpoint: '/firstweight');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'บันทึกน้ำหนักแรกไม่สำเร็จ',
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

  // Update first weight
  static Future<Map<String, dynamic>> updateFirstWeight({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/firstweight/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตน้ำหนักแรกไม่สำเร็จ',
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

  // Delete first weight
  static Future<Map<String, dynamic>> deleteFirstWeight(String id) async {
    try {
      var response = await Services.deleteData('/firstweight/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบน้ำหนักแรกไม่สำเร็จ',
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

  // Search first weights
  static Future<List<FirstWeightModel>> searchFirstWeights({
    required String zoneid,
    String? qrcode,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {'zoneid': zoneid};
      if (qrcode != null) queryParams['qrcode'] = qrcode;
      if (dateFrom != null) queryParams['date_from'] = dateFrom;
      if (dateTo != null) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/firstweight/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FirstWeightModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching first weights: $e');
      return [];
    }
  }

  // Get first weight statistics
  static Future<Map<String, dynamic>> getFirstWeightStatistics(String zoneid) async {
    try {
      var response = await Services.getData('/firstweight/statistics/$zoneid');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting first weight statistics: $e');
      return {};
    }
  }

  // Validate first weight data
  static Map<String, String> validateFirstWeightData({
    required String? qrcode,
    required String? tankweight,
  }) {
    Map<String, String> errors = {};

    if (qrcode == null || qrcode.trim().isEmpty) {
      errors['qrcode'] = 'กรุณากรอก QR Code';
    }

    if (tankweight == null || tankweight.trim().isEmpty) {
      errors['tankweight'] = 'กรุณากรอกน้ำหนักถัง';
    } else if (double.tryParse(tankweight) == null) {
      errors['tankweight'] = 'กรุณากรอกตัวเลขที่ถูกต้อง';
    }

    return errors;
  }

  // Get first weight by QR code
  static Future<FirstWeightModel?> getFirstWeightByQrCode(String qrcode) async {
    try {
      var response = await Services.getData('/firstweight/qrcode/$qrcode');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return FirstWeightModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting first weight by QR code: $e');
      return null;
    }
  }

  // Check if QR code already exists
  static Future<bool> isQrCodeExists(String qrcode) async {
    try {
      var firstWeight = await getFirstWeightByQrCode(qrcode);
      return firstWeight != null;
    } catch (e) {
      print('Error checking QR code existence: $e');
      return false;
    }
  }
}