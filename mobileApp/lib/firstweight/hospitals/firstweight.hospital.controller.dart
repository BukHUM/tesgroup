import '../../utils/services.dart';
import 'firstweight.hospital.model.dart';

class FirstWeightHospitalController {
  // Get hospitals by zone
  static Future<List<FirstWeightHospitalModel>> getHospitals(String zoneid) async {
    try {
      var response = await Services.getData('/firstweight/hospitals/zone/$zoneid');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FirstWeightHospitalModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting hospitals: $e');
      return [];
    }
  }

  // Get hospital by ID
  static Future<FirstWeightHospitalModel?> getHospitalById(String id) async {
    try {
      var response = await Services.getData('/firstweight/hospitals/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return FirstWeightHospitalModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting hospital by ID: $e');
      return null;
    }
  }

  // Search hospitals
  static Future<List<FirstWeightHospitalModel>> searchHospitals({
    required String zoneid,
    String? query,
  }) async {
    try {
      Map<String, String> queryParams = {'zoneid': zoneid};
      if (query != null && query.isNotEmpty) {
        queryParams['query'] = query;
      }

      var response = await Services.getData('/firstweight/hospitals/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FirstWeightHospitalModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching hospitals: $e');
      return [];
    }
  }

  // Get hospitals by onsite
  static Future<List<FirstWeightHospitalModel>> getHospitalsByOnsite(String onsiteid) async {
    try {
      var response = await Services.getData('/firstweight/hospitals/onsite/$onsiteid');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FirstWeightHospitalModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting hospitals by onsite: $e');
      return [];
    }
  }

  // Create hospital
  static Future<Map<String, dynamic>> createHospital({
    required String onsiteid,
    required String onsitename,
    required String zoneid,
    required String hospitalname,
  }) async {
    try {
      var hospitalData = {
        'onsiteid': onsiteid,
        'onsitename': onsitename,
        'zoneid': zoneid,
        'hospitalname': hospitalname,
      };

      var response = await Services.postData(hospitalData, endpoint: '/firstweight/hospitals');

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
      var response = await Services.putData(data, endpoint: '/firstweight/hospitals/$id');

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
      var response = await Services.deleteData('/firstweight/hospitals/$id');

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
  static Future<Map<String, dynamic>> getHospitalStatistics(String zoneid) async {
    try {
      var response = await Services.getData('/firstweight/hospitals/statistics/$zoneid');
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
    required String? onsiteid,
    required String? onsitename,
    required String? zoneid,
    required String? hospitalname,
  }) {
    Map<String, String> errors = {};

    if (onsiteid == null || onsiteid.trim().isEmpty) {
      errors['onsiteid'] = 'กรุณากรอก ID สถานที่';
    }

    if (onsitename == null || onsitename.trim().isEmpty) {
      errors['onsitename'] = 'กรุณากรอกชื่อสถานที่';
    }

    if (zoneid == null || zoneid.trim().isEmpty) {
      errors['zoneid'] = 'กรุณากรอก ID โซน';
    }

    if (hospitalname == null || hospitalname.trim().isEmpty) {
      errors['hospitalname'] = 'กรุณากรอกชื่อโรงพยาบาล';
    }

    return errors;
  }

  // Get hospitals near location
  static Future<List<FirstWeightHospitalModel>> getHospitalsNearLocation({
    required String zoneid,
    required double latitude,
    required double longitude,
    double radiusKm = 10.0,
  }) async {
    try {
      Map<String, String> queryParams = {
        'zoneid': zoneid,
        'latitude': latitude.toString(),
        'longitude': longitude.toString(),
        'radius': radiusKm.toString(),
      };

      var response = await Services.getData('/firstweight/hospitals/nearby', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => FirstWeightHospitalModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting hospitals near location: $e');
      return [];
    }
  }
}