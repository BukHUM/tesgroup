import '../utils/services.dart';
import 'manual.model.dart';

class ManualController {
  // Get POS list
  static Future<List<ManualAllPOSModel>> getPOSList() async {
    try {
      var response = await Services.getData('/manual/pos-list');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ManualAllPOSModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting POS list: $e');
      return [];
    }
  }

  // Get QR Code list
  static Future<List<ManualQrCodeModel>> getQrCodeList() async {
    try {
      var response = await Services.getData('/manual/qrcode-list');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ManualQrCodeModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting QR code list: $e');
      return [];
    }
  }

  // Get data list by type
  static Future<List<ManualDataModel>> getDataList(String type) async {
    try {
      var response = await Services.getData('/manual/data-list', 
        queryParams: {'type': type});
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ManualDataModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting data list: $e');
      return [];
    }
  }

  // Submit manual data
  static Future<Map<String, dynamic>> submitManualData({
    required String posId,
    required String qrCode,
    required String tankWeight,
    required String type,
    required String dataId,
  }) async {
    try {
      var manualData = {
        'pos_id': posId,
        'qrcode': qrCode,
        'tank_weight': tankWeight,
        'type': type,
        'data_id': dataId,
        'submit_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(manualData, endpoint: '/manual/submit');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'บันทึกข้อมูลไม่สำเร็จ',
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

  // Get manual data history
  static Future<List<Map<String, dynamic>>> getManualDataHistory() async {
    try {
      var response = await Services.getData('/manual/history');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.cast<Map<String, dynamic>>();
        }
      }
      return [];
    } catch (e) {
      print('Error getting manual data history: $e');
      return [];
    }
  }

  // Validate manual data
  static Map<String, String> validateManualData({
    required String? posId,
    required String? qrCode,
    required String? tankWeight,
    required String? type,
    required String? dataId,
  }) {
    Map<String, String> errors = {};

    if (posId == null || posId.isEmpty) {
      errors['posId'] = 'กรุณาเลือก POS';
    }

    if (qrCode == null || qrCode.trim().isEmpty) {
      errors['qrCode'] = 'กรุณากรอก QR Code';
    }

    if (tankWeight == null || tankWeight.trim().isEmpty) {
      errors['tankWeight'] = 'กรุณากรอกน้ำหนักถัง';
    } else if (double.tryParse(tankWeight) == null) {
      errors['tankWeight'] = 'กรุณากรอกตัวเลขที่ถูกต้อง';
    }

    if (type == null || type.isEmpty) {
      errors['type'] = 'กรุณาเลือกประเภทข้อมูล';
    }

    if (dataId == null || dataId.isEmpty) {
      errors['dataId'] = 'กรุณาเลือกข้อมูลรายการ';
    }

    return errors;
  }

  // Search QR Code
  static Future<ManualQrCodeModel?> searchQrCode(String qrCode) async {
    try {
      var response = await Services.getData('/manual/search-qrcode', 
        queryParams: {'qrcode': qrCode});
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return ManualQrCodeModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error searching QR code: $e');
      return null;
    }
  }

  // Get tank weight by QR Code
  static Future<double?> getTankWeightByQrCode(String qrCode) async {
    try {
      var qrData = await searchQrCode(qrCode);
      if (qrData != null && qrData.tankweight != null) {
        return double.tryParse(qrData.tankweight!);
      }
      return null;
    } catch (e) {
      print('Error getting tank weight: $e');
      return null;
    }
  }

  // Save manual data locally
  static Future<bool> saveManualDataLocally(Map<String, dynamic> data) async {
    try {
      // This would typically save to local storage
      // Implementation depends on your storage strategy
      print('Saving manual data locally: $data');
      return true;
    } catch (e) {
      print('Error saving manual data locally: $e');
      return false;
    }
  }

  // Load manual data from local storage
  static Future<List<Map<String, dynamic>>> loadManualDataLocally() async {
    try {
      // This would typically load from local storage
      // Implementation depends on your storage strategy
      print('Loading manual data from local storage');
      return [];
    } catch (e) {
      print('Error loading manual data locally: $e');
      return [];
    }
  }
}