import '../utils/services.dart';
import 'hosptransaction.model.dart';

class HospTransactionCtrl {
  // Get waste types
  static Future<List<Map<String, dynamic>>> getWasteTypes() async {
    try {
      var response = await Services.getData('/hosptransaction/waste-types');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.cast<Map<String, dynamic>>();
        }
      }
      return [];
    } catch (e) {
      print('Error getting waste types: $e');
      return [];
    }
  }

  // Get tanks
  static Future<List<Map<String, dynamic>>> getTanks() async {
    try {
      var response = await Services.getData('/hosptransaction/tanks');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.cast<Map<String, dynamic>>();
        }
      }
      return [];
    } catch (e) {
      print('Error getting tanks: $e');
      return [];
    }
  }

  // Get transactions
  static Future<List<HospTransactionModel>> getTransactions() async {
    try {
      var response = await Services.getData('/hosptransaction/transactions');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => HospTransactionModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting transactions: $e');
      return [];
    }
  }

  // Submit transaction
  static Future<Map<String, dynamic>> submitTransaction({
    required String wastetypeid,
    required String tankid,
    required String qrcode,
    required String tankweight,
    required String wasteweight,
    required String tankwasteweight,
    String? moveto,
    String? tankcar,
    String? location,
  }) async {
    try {
      var transactionData = {
        'wastetypeid': wastetypeid,
        'tankid': tankid,
        'qrcode': qrcode,
        'tankweight': tankweight,
        'wasteweight': wasteweight,
        'tankwasteweight': tankwasteweight,
        'moveto': moveto,
        'tankcar': tankcar,
        'location': location,
        'submit_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(transactionData, endpoint: '/hosptransaction/submit');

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

  // Get transaction by ID
  static Future<HospTransactionModel?> getTransactionById(String id) async {
    try {
      var response = await Services.getData('/hosptransaction/transaction/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return HospTransactionModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting transaction by ID: $e');
      return null;
    }
  }

  // Update transaction
  static Future<Map<String, dynamic>> updateTransaction({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/hosptransaction/transaction/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตข้อมูลไม่สำเร็จ',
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

  // Delete transaction
  static Future<Map<String, dynamic>> deleteTransaction(String id) async {
    try {
      var response = await Services.deleteData('/hosptransaction/transaction/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบข้อมูลไม่สำเร็จ',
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

  // Validate transaction data
  static Map<String, String> validateTransactionData({
    required String? wastetypeid,
    required String? tankid,
    required String? qrcode,
    required String? tankweight,
    required String? wasteweight,
    required String? tankwasteweight,
  }) {
    Map<String, String> errors = {};

    if (wastetypeid == null || wastetypeid.isEmpty) {
      errors['wastetypeid'] = 'กรุณาเลือกประเภทขยะ';
    }

    if (tankid == null || tankid.isEmpty) {
      errors['tankid'] = 'กรุณาเลือกถัง';
    }

    if (qrcode == null || qrcode.trim().isEmpty) {
      errors['qrcode'] = 'กรุณากรอก QR Code';
    }

    if (tankweight == null || tankweight.trim().isEmpty) {
      errors['tankweight'] = 'กรุณากรอกน้ำหนักถัง';
    } else if (double.tryParse(tankweight) == null) {
      errors['tankweight'] = 'กรุณากรอกตัวเลขที่ถูกต้อง';
    }

    if (wasteweight == null || wasteweight.trim().isEmpty) {
      errors['wasteweight'] = 'กรุณากรอกน้ำหนักขยะ';
    } else if (double.tryParse(wasteweight) == null) {
      errors['wasteweight'] = 'กรุณากรอกตัวเลขที่ถูกต้อง';
    }

    if (tankwasteweight == null || tankwasteweight.trim().isEmpty) {
      errors['tankwasteweight'] = 'กรุณากรอกน้ำหนักถัง+ขยะ';
    } else if (double.tryParse(tankwasteweight) == null) {
      errors['tankwasteweight'] = 'กรุณากรอกตัวเลขที่ถูกต้อง';
    }

    return errors;
  }

  // Search transactions
  static Future<List<HospTransactionModel>> searchTransactions({
    String? qrcode,
    String? wastetypeid,
    String? tankid,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (qrcode != null) queryParams['qrcode'] = qrcode;
      if (wastetypeid != null) queryParams['wastetypeid'] = wastetypeid;
      if (tankid != null) queryParams['tankid'] = tankid;
      if (dateFrom != null) queryParams['date_from'] = dateFrom;
      if (dateTo != null) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/hosptransaction/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => HospTransactionModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching transactions: $e');
      return [];
    }
  }

  // Get transaction statistics
  static Future<Map<String, dynamic>> getTransactionStatistics() async {
    try {
      var response = await Services.getData('/hosptransaction/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting transaction statistics: $e');
      return {};
    }
  }
}
