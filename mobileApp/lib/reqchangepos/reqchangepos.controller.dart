import '../utils/services.dart';
import 'reqchangepos.model.dart';

class ReqChangePosController {
  // Get available types for "from" position
  static Future<List<ReqChangePosAllNameModel>> getFromTypes() async {
    try {
      var response = await Services.getData('/reqchangepos/from-types');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ReqChangePosAllNameModel.fromJsonToList(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting from types: $e');
      return [];
    }
  }

  // Get available types for "to" position
  static Future<List<ReqChangePosAllNameModel>> getToTypes() async {
    try {
      var response = await Services.getData('/reqchangepos/to-types');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ReqChangePosAllNameModel.fromJsonToList(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting to types: $e');
      return [];
    }
  }

  // Get data for specific type (from position)
  static Future<List<ReqChangePosReqDataModel>> getFromData(String type) async {
    try {
      var response = await Services.getData('/reqchangepos/from-data', 
        queryParams: {'type': type});
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ReqChangePosReqDataModel.fromJsonToList(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting from data: $e');
      return [];
    }
  }

  // Get data for specific type (to position)
  static Future<List<ReqChangePosReqDataModel>> getToData(String type) async {
    try {
      var response = await Services.getData('/reqchangepos/to-data', 
        queryParams: {'type': type});
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ReqChangePosReqDataModel.fromJsonToList(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting to data: $e');
      return [];
    }
  }

  // Submit change position request
  static Future<Map<String, dynamic>> submitRequest({
    required String fromType,
    required String fromId,
    required String toType,
    required String toId,
    required String reason,
  }) async {
    try {
      var requestData = {
        'from_type': fromType,
        'from_id': fromId,
        'to_type': toType,
        'to_id': toId,
        'reason': reason,
        'request_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(requestData, endpoint: '/reqchangepos/submit');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ส่งคำขอไม่สำเร็จ',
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

  // Get request history
  static Future<List<Map<String, dynamic>>> getRequestHistory() async {
    try {
      var response = await Services.getData('/reqchangepos/history');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.cast<Map<String, dynamic>>();
        }
      }
      return [];
    } catch (e) {
      print('Error getting request history: $e');
      return [];
    }
  }

  // Cancel request
  static Future<Map<String, dynamic>> cancelRequest(String requestId) async {
    try {
      var response = await Services.postData(
        {'request_id': requestId}, 
        endpoint: '/reqchangepos/cancel'
      );

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ยกเลิกคำขอไม่สำเร็จ',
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

  // Validate request data
  static Map<String, String> validateRequestData({
    required String? fromType,
    required String? fromId,
    required String? toType,
    required String? toId,
    required String? reason,
  }) {
    Map<String, String> errors = {};

    if (fromType == null || fromType.isEmpty) {
      errors['fromType'] = 'กรุณาเลือกประเภทต้นทาง';
    }

    if (fromId == null || fromId.isEmpty) {
      errors['fromId'] = 'กรุณาเลือกข้อมูลต้นทาง';
    }

    if (toType == null || toType.isEmpty) {
      errors['toType'] = 'กรุณาเลือกประเภทปลายทาง';
    }

    if (toId == null || toId.isEmpty) {
      errors['toId'] = 'กรุณาเลือกข้อมูลปลายทาง';
    }

    if (reason == null || reason.trim().isEmpty) {
      errors['reason'] = 'กรุณาระบุเหตุผล';
    }

    // Check if from and to are the same
    if (fromType == toType && fromId == toId) {
      errors['samePosition'] = 'ตำแหน่งต้นทางและปลายทางต้องแตกต่างกัน';
    }

    return errors;
  }
}