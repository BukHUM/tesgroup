import '../utils/services.dart' hide MapDataLocalCheckIN;
import 'checkinprepare.model.dart';

class CheckInPrepareController {
  // Get tank change services
  static Future<List<TankChangeServiceModel>> getTankChangeServices() async {
    try {
      var response = await Services.getData('/checkinprepare/tank-change-services');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return TankChangeServiceModel.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting tank change services: $e');
      return [];
    }
  }

  // Get factories
  static Future<List<SelectFactory>> getFactories() async {
    try {
      var response = await Services.getData('/checkinprepare/factories');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return SelectFactory.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting factories: $e');
      return [];
    }
  }

  // Get check-in data
  static Future<List<MapDataLocalCheckIN>> getCheckInData() async {
    try {
      var response = await Services.getData('/checkinprepare/checkin-data');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return MapDataLocalCheckIN.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting check-in data: $e');
      return [];
    }
  }

  // Submit check-in
  static Future<Map<String, dynamic>> submitCheckIn({
    required String fullname,
    required String factoryId,
    required String location,
    String? notes,
  }) async {
    try {
      var checkInData = {
        'fullname': fullname,
        'factory_id': factoryId,
        'location': location,
        'notes': notes,
        'checkin_time': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(checkInData, endpoint: '/checkinprepare/checkin');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'บันทึกข้อมูล Check In ไม่สำเร็จ',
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

  // Update check-in
  static Future<Map<String, dynamic>> updateCheckIn({
    required String checkInId,
    required String fullname,
    required String factoryId,
    required String location,
    String? notes,
  }) async {
    try {
      var checkInData = {
        'fullname': fullname,
        'factory_id': factoryId,
        'location': location,
        'notes': notes,
        'updatedate': DateTime.now().toIso8601String(),
      };

      var response = await Services.putData(checkInData, endpoint: '/checkinprepare/checkin/$checkInId');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตข้อมูล Check In ไม่สำเร็จ',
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

  // Delete check-in
  static Future<Map<String, dynamic>> deleteCheckIn(String checkInId) async {
    try {
      var response = await Services.deleteData('/checkinprepare/checkin/$checkInId');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบข้อมูล Check In ไม่สำเร็จ',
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

  // Search check-in data
  static Future<List<MapDataLocalCheckIN>> searchCheckInData(String query) async {
    try {
      var response = await Services.getData('/checkinprepare/checkin/search', queryParams: {'q': query});
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return MapDataLocalCheckIN.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error searching check-in data: $e');
      return [];
    }
  }

  // Get check-in statistics
  static Future<Map<String, dynamic>> getCheckInStatistics() async {
    try {
      var response = await Services.getData('/checkinprepare/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting check-in statistics: $e');
      return {};
    }
  }

  // Validate check-in data
  static Map<String, String> validateCheckInData({
    required String? fullname,
    required String? factoryId,
    required String? location,
  }) {
    Map<String, String> errors = {};

    if (fullname == null || fullname.trim().isEmpty) {
      errors['fullname'] = 'กรุณากรอกชื่อ-นามสกุล';
    }

    if (factoryId == null || factoryId.trim().isEmpty) {
      errors['factoryId'] = 'กรุณาเลือกโรงงาน';
    }

    if (location == null || location.trim().isEmpty) {
      errors['location'] = 'กรุณากรอกตำแหน่ง';
    }

    return errors;
  }

  // Get recent check-ins
  static Future<List<MapDataLocalCheckIN>> getRecentCheckIns({int limit = 10}) async {
    try {
      var response = await Services.getData('/checkinprepare/checkin/recent?limit=$limit');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return MapDataLocalCheckIN.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting recent check-ins: $e');
      return [];
    }
  }

  // Get check-ins by date range
  static Future<List<MapDataLocalCheckIN>> getCheckInsByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {
        'date_from': dateFrom,
        'date_to': dateTo,
      };

      var response = await Services.getData('/checkinprepare/checkin/date-range', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return MapDataLocalCheckIN.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting check-ins by date range: $e');
      return [];
    }
  }
}