import '../utils/services.dart';
import 'change.model.dart';

class ChangeController {
  // Get tank changes
  static Future<List<TankChangeModel>> getTankChanges() async {
    try {
      var response = await Services.getData('/change/tank-changes');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return TankChangeModel.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting tank changes: $e');
      return [];
    }
  }

  // Get tank change by ID
  static Future<TankChangeModel?> getTankChangeById(String id) async {
    try {
      var response = await Services.getData('/change/tank-changes/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return TankChangeModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting tank change by ID: $e');
      return null;
    }
  }

  // Create tank change
  static Future<Map<String, dynamic>> createTankChange({
    required String qr,
    required String tankWeight,
    required String qtyScan,
    required String factoryId,
    String? changeType,
    String? changeReason,
    String? location,
    String? notes,
  }) async {
    try {
      var changeData = {
        'qr': qr,
        'tankweight': tankWeight,
        'qtyscan': qtyScan,
        'factory_id': factoryId,
        'change_type': changeType,
        'change_reason': changeReason,
        'location': location,
        'notes': notes,
        'change_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(changeData, endpoint: '/change/tank-changes');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'สร้างข้อมูลการเปลี่ยนถังไม่สำเร็จ',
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

  // Update tank change
  static Future<Map<String, dynamic>> updateTankChange({
    required String id,
    required String qr,
    required String tankWeight,
    required String qtyScan,
    required String factoryId,
    String? changeType,
    String? changeReason,
    String? status,
    String? location,
    String? notes,
  }) async {
    try {
      var changeData = {
        'qr': qr,
        'tankweight': tankWeight,
        'qtyscan': qtyScan,
        'factory_id': factoryId,
        'change_type': changeType,
        'change_reason': changeReason,
        'status': status,
        'location': location,
        'notes': notes,
        'updatedate': DateTime.now().toIso8601String(),
      };

      var response = await Services.putData(changeData, endpoint: '/change/tank-changes/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตข้อมูลการเปลี่ยนถังไม่สำเร็จ',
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

  // Delete tank change
  static Future<Map<String, dynamic>> deleteTankChange(String id) async {
    try {
      var response = await Services.deleteData('/change/tank-changes/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบข้อมูลการเปลี่ยนถังไม่สำเร็จ',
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

  // Search tank changes
  static Future<List<TankChangeModel>> searchTankChanges(String query) async {
    try {
      var response = await Services.getData('/change/tank-changes/search', queryParams: {'q': query});
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return TankChangeModel.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error searching tank changes: $e');
      return [];
    }
  }

  // Get tank changes by status
  static Future<List<TankChangeModel>> getTankChangesByStatus(String status) async {
    try {
      var response = await Services.getData('/change/tank-changes/status/$status');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return TankChangeModel.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting tank changes by status: $e');
      return [];
    }
  }

  // Get tank changes by factory
  static Future<List<TankChangeModel>> getTankChangesByFactory(String factoryId) async {
    try {
      var response = await Services.getData('/change/tank-changes/factory/$factoryId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return TankChangeModel.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting tank changes by factory: $e');
      return [];
    }
  }

  // Get tank change statistics
  static Future<Map<String, dynamic>> getTankChangeStatistics() async {
    try {
      var response = await Services.getData('/change/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting tank change statistics: $e');
      return {};
    }
  }

  // Validate tank change data
  static Map<String, String> validateTankChangeData({
    required String? qr,
    required String? tankWeight,
    required String? qtyScan,
    required String? factoryId,
  }) {
    Map<String, String> errors = {};

    if (qr == null || qr.trim().isEmpty) {
      errors['qr'] = 'กรุณากรอก QR Code';
    }

    if (tankWeight == null || tankWeight.trim().isEmpty) {
      errors['tankWeight'] = 'กรุณากรอกน้ำหนักถัง';
    } else {
      final weight = double.tryParse(tankWeight);
      if (weight == null || weight <= 0) {
        errors['tankWeight'] = 'น้ำหนักถังต้องเป็นตัวเลขที่มากกว่า 0';
      }
    }

    if (qtyScan == null || qtyScan.trim().isEmpty) {
      errors['qtyScan'] = 'กรุณากรอกจำนวนการสแกน';
    } else {
      final qty = int.tryParse(qtyScan);
      if (qty == null || qty <= 0) {
        errors['qtyScan'] = 'จำนวนการสแกนต้องเป็นตัวเลขที่มากกว่า 0';
      }
    }

    if (factoryId == null || factoryId.trim().isEmpty) {
      errors['factoryId'] = 'กรุณาเลือกโรงงาน';
    }

    return errors;
  }

  // Get recent tank changes
  static Future<List<TankChangeModel>> getRecentTankChanges({int limit = 10}) async {
    try {
      var response = await Services.getData('/change/tank-changes/recent?limit=$limit');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return TankChangeModel.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting recent tank changes: $e');
      return [];
    }
  }

  // Get tank changes by date range
  static Future<List<TankChangeModel>> getTankChangesByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {
        'date_from': dateFrom,
        'date_to': dateTo,
      };

      var response = await Services.getData('/change/tank-changes/date-range', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return TankChangeModel.fromJsonList(data);
        }
      }
      return [];
    } catch (e) {
      print('Error getting tank changes by date range: $e');
      return [];
    }
  }
}