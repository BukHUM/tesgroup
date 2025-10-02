import '../utils/services.dart';
import 'hospitals.model.dart';
import 'dart:math';

class HospitalService {
  // Get all hospitals
  static Future<List<HospitalsModel>> getHospitals() async {
    try {
      var response = await Services.getData('/hospitals');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => HospitalsModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting hospitals: $e');
      return [];
    }
  }

  // Get hospital by ID
  static Future<HospitalsModel?> getHospitalById(String id) async {
    try {
      var response = await Services.getData('/hospitals/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return HospitalsModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting hospital by ID: $e');
      return null;
    }
  }

  // Search hospitals
  static Future<List<HospitalsModel>> searchHospitals({
    String? query,
    String? factoryName,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (query != null) queryParams['q'] = query;
      if (factoryName != null) queryParams['factory'] = factoryName;
      if (dateFrom != null) queryParams['date_from'] = dateFrom;
      if (dateTo != null) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/hospitals/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => HospitalsModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching hospitals: $e');
      return [];
    }
  }

  // Get hospitals by factory
  static Future<List<HospitalsModel>> getHospitalsByFactory(String factoryName) async {
    try {
      var response = await Services.getData('/hospitals/factory/$factoryName');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => HospitalsModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting hospitals by factory: $e');
      return [];
    }
  }

  // Get hospitals by date range
  static Future<List<HospitalsModel>> getHospitalsByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      var response = await Services.getData('/hospitals/date-range', 
        queryParams: {
          'date_from': dateFrom,
          'date_to': dateTo,
        });
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => HospitalsModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting hospitals by date range: $e');
      return [];
    }
  }

  // Get hospitals near location
  static Future<List<HospitalsModel>> getHospitalsNearLocation({
    required double latitude,
    required double longitude,
    double radiusKm = 10.0,
  }) async {
    try {
      var response = await Services.getData('/hospitals/nearby', 
        queryParams: {
          'lat': latitude.toString(),
          'lng': longitude.toString(),
          'radius': radiusKm.toString(),
        });
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => HospitalsModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting hospitals near location: $e');
      return [];
    }
  }

  // Create new hospital
  static Future<Map<String, dynamic>> createHospital({
    required String hospitalName,
    required String factoryName,
    String? docDate,
    String? orderNo,
    String? refNo,
    String? facLat,
    String? facLong,
  }) async {
    try {
      var hospitalData = {
        'hospitalname': hospitalName,
        'factoryname': factoryName,
        'docdate': docDate,
        'orderno': orderNo,
        'refno': refNo,
        'faclat': facLat,
        'faclong': facLong,
        'created_at': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(hospitalData, endpoint: '/hospitals');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'สร้างโรงพยาบาลไม่สำเร็จ',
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

  // Update hospital
  static Future<Map<String, dynamic>> updateHospital({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/hospitals/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตโรงพยาบาลไม่สำเร็จ',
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

  // Delete hospital
  static Future<Map<String, dynamic>> deleteHospital(String id) async {
    try {
      var response = await Services.deleteData('/hospitals/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบโรงพยาบาลไม่สำเร็จ',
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

  // Get hospital statistics
  static Future<Map<String, dynamic>> getHospitalStatistics() async {
    try {
      var response = await Services.getData('/hospitals/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting hospital statistics: $e');
      return {};
    }
  }

  // Validate hospital data
  static Map<String, String> validateHospitalData({
    required String? hospitalName,
    required String? factoryName,
  }) {
    Map<String, String> errors = {};

    if (hospitalName == null || hospitalName.trim().isEmpty) {
      errors['hospitalName'] = 'กรุณากรอกชื่อโรงพยาบาล';
    }

    if (factoryName == null || factoryName.trim().isEmpty) {
      errors['factoryName'] = 'กรุณากรอกชื่อโรงงาน';
    }

    return errors;
  }

  // Calculate distance between two points
  static double calculateDistance({
    required double lat1,
    required double lng1,
    required double lat2,
    required double lng2,
  }) {
    const double earthRadius = 6371; // Earth's radius in kilometers
    
    double dLat = _degreesToRadians(lat2 - lat1);
    double dLng = _degreesToRadians(lng2 - lng1);
    
    double a = sin(dLat / 2) * sin(dLat / 2) +
        cos(lat1) * cos(lat2) *
        sin(dLng / 2) * sin(dLng / 2);
    
    double c = 2 * asin(sqrt(a));
    
    return earthRadius * c;
  }

  static double _degreesToRadians(double degrees) {
    return degrees * (3.14159265359 / 180);
  }
}