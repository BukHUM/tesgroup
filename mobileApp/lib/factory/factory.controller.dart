import '../utils/services.dart';
import 'factory.model.dart';

class FactoryController {
  // Get all factories
  static Future<List<FactoryModel>> getFactories() async {
    try {
      var response = await Services.getData('/factories');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FactoryModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting factories: $e');
      return [];
    }
  }

  // Get factory by ID
  static Future<FactoryModel?> getFactoryById(String id) async {
    try {
      var response = await Services.getData('/factories/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return FactoryModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting factory by ID: $e');
      return null;
    }
  }

  // Get factories by zone
  static Future<List<FactoryModel>> getFactoriesByZone(String zoneid) async {
    try {
      var response = await Services.getData('/factories/zone/$zoneid');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FactoryModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting factories by zone: $e');
      return [];
    }
  }

  // Search factories
  static Future<List<FactoryModel>> searchFactories({
    String? query,
    String? zoneid,
    String? status,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (query != null && query.isNotEmpty) queryParams['query'] = query;
      if (zoneid != null && zoneid.isNotEmpty) queryParams['zoneid'] = zoneid;
      if (status != null && status.isNotEmpty) queryParams['status'] = status;

      var response = await Services.getData('/factories/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FactoryModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching factories: $e');
      return [];
    }
  }

  // Create factory
  static Future<Map<String, dynamic>> createFactory({
    required String factoryName,
    required String factoryCode,
    String? address,
    String? phone,
    String? email,
    String? contactPerson,
    String? zoneid,
    String? latitude,
    String? longitude,
    String? description,
  }) async {
    try {
      var factoryData = {
        'factoryName': factoryName,
        'factoryCode': factoryCode,
        'address': address,
        'phone': phone,
        'email': email,
        'contactPerson': contactPerson,
        'zoneid': zoneid,
        'latitude': latitude,
        'longitude': longitude,
        'description': description,
        'status': 'active',
      };

      var response = await Services.postData(factoryData, endpoint: '/factories');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'สร้างโรงงานไม่สำเร็จ',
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

  // Update factory
  static Future<Map<String, dynamic>> updateFactory({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/factories/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตโรงงานไม่สำเร็จ',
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

  // Delete factory
  static Future<Map<String, dynamic>> deleteFactory(String id) async {
    try {
      var response = await Services.deleteData('/factories/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบโรงงานไม่สำเร็จ',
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

  // Get factory statistics
  static Future<Map<String, dynamic>> getFactoryStatistics() async {
    try {
      var response = await Services.getData('/factories/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting factory statistics: $e');
      return {};
    }
  }

  // Get factories near location
  static Future<List<FactoryModel>> getFactoriesNearLocation({
    required double latitude,
    required double longitude,
    double radiusKm = 10.0,
  }) async {
    try {
      Map<String, String> queryParams = {
        'latitude': latitude.toString(),
        'longitude': longitude.toString(),
        'radius': radiusKm.toString(),
      };

      var response = await Services.getData('/factories/nearby', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FactoryModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting factories near location: $e');
      return [];
    }
  }

  // Validate factory data
  static Map<String, String> validateFactoryData({
    required String? factoryName,
    required String? factoryCode,
    String? email,
    String? phone,
  }) {
    Map<String, String> errors = {};

    if (factoryName == null || factoryName.trim().isEmpty) {
      errors['factoryName'] = 'กรุณากรอกชื่อโรงงาน';
    }

    if (factoryCode == null || factoryCode.trim().isEmpty) {
      errors['factoryCode'] = 'กรุณากรอกรหัสโรงงาน';
    }

    if (email != null && email.isNotEmpty) {
      if (!RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$').hasMatch(email)) {
        errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
      }
    }

    if (phone != null && phone.isNotEmpty) {
      if (!RegExp(r'^[0-9+\-\s()]+$').hasMatch(phone)) {
        errors['phone'] = 'รูปแบบเบอร์โทรไม่ถูกต้อง';
      }
    }

    return errors;
  }

  // Check if factory code exists
  static Future<bool> isFactoryCodeExists(String factoryCode) async {
    try {
      var response = await Services.getData('/factories/check-code/$factoryCode');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return responseData['exists'] == true;
      }
      return false;
    } catch (e) {
      print('Error checking factory code existence: $e');
      return false;
    }
  }

  // Get factory by code
  static Future<FactoryModel?> getFactoryByCode(String factoryCode) async {
    try {
      var response = await Services.getData('/factories/code/$factoryCode');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return FactoryModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting factory by code: $e');
      return null;
    }
  }
}