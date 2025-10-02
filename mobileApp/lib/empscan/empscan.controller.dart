import '../utils/services.dart';
import 'empscan.model.dart';

class EmpScanController {
  // Get all employee scans
  static Future<List<EmpScanModel>> getEmpScans() async {
    try {
      var response = await Services.getData('/empscan');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => EmpScanModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting employee scans: $e');
      return [];
    }
  }

  // Get employee scan by ID
  static Future<EmpScanModel?> getEmpScanById(String id) async {
    try {
      var response = await Services.getData('/empscan/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return EmpScanModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting employee scan by ID: $e');
      return null;
    }
  }

  // Get employee scan by employee ID
  static Future<List<EmpScanModel>> getEmpScansByEmpId(String empId) async {
    try {
      var response = await Services.getData('/empscan/employee/$empId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => EmpScanModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting employee scans by employee ID: $e');
      return [];
    }
  }

  // Search employee scans
  static Future<List<EmpScanModel>> searchEmpScans({
    String? query,
    String? empId,
    String? department,
    String? status,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (query != null && query.isNotEmpty) queryParams['query'] = query;
      if (empId != null && empId.isNotEmpty) queryParams['empId'] = empId;
      if (department != null && department.isNotEmpty) queryParams['department'] = department;
      if (status != null && status.isNotEmpty) queryParams['status'] = status;
      if (dateFrom != null && dateFrom.isNotEmpty) queryParams['date_from'] = dateFrom;
      if (dateTo != null && dateTo.isNotEmpty) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/empscan/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => EmpScanModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching employee scans: $e');
      return [];
    }
  }

  // Submit employee scan
  static Future<ResultTransectionEMP> submitEmpScan({
    required String empId,
    String? location,
    String? notes,
  }) async {
    try {
      var scanData = {
        'empid': empId,
        'scandate': DateTime.now().toIso8601String(),
        'location': location,
        'notes': notes,
        'status': 'scanned',
      };

      var response = await Services.postData(scanData, endpoint: '/empscan');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return ResultTransectionEMP(
          transactionId: responseData['transactionId']?.toString(),
          empId: empId,
          empName: responseData['empName']?.toString(),
          scanDate: scanData['scandate'],
          status: responseData['fnsuccess'] == true ? 'success' : 'failed',
          message: responseData['message']?.toString() ?? 'สแกนพนักงานสำเร็จ',
          data: responseData['data'],
        );
      } else {
        return ResultTransectionEMP(
          transactionId: null,
          empId: empId,
          empName: null,
          scanDate: scanData['scandate'],
          status: 'failed',
          message: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
          data: null,
        );
      }
    } catch (e) {
      return ResultTransectionEMP(
        transactionId: null,
        empId: empId,
        empName: null,
        scanDate: DateTime.now().toIso8601String(),
        status: 'failed',
        message: 'เกิดข้อผิดพลาด: ${e.toString()}',
        data: null,
      );
    }
  }

  // Update employee scan
  static Future<Map<String, dynamic>> updateEmpScan({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/empscan/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตการสแกนพนักงานไม่สำเร็จ',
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

  // Delete employee scan
  static Future<Map<String, dynamic>> deleteEmpScan(String id) async {
    try {
      var response = await Services.deleteData('/empscan/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบการสแกนพนักงานไม่สำเร็จ',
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

  // Get employee scan statistics
  static Future<Map<String, dynamic>> getEmpScanStatistics() async {
    try {
      var response = await Services.getData('/empscan/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting employee scan statistics: $e');
      return {};
    }
  }

  // Get employee by QR code
  static Future<EmpScanModel?> getEmployeeByQrCode(String qrCode) async {
    try {
      var response = await Services.getData('/empscan/qr/$qrCode');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return EmpScanModel.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting employee by QR code: $e');
      return null;
    }
  }

  // Validate employee scan data
  static Map<String, String> validateEmpScanData({
    required String? empId,
    String? location,
    String? notes,
  }) {
    Map<String, String> errors = {};

    if (empId == null || empId.trim().isEmpty) {
      errors['empId'] = 'กรุณากรอกรหัสพนักงาน';
    }

    return errors;
  }

  // Check if employee exists
  static Future<bool> isEmployeeExists(String empId) async {
    try {
      var response = await Services.getData('/empscan/check-employee/$empId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return responseData['exists'] == true;
      }
      return false;
    } catch (e) {
      print('Error checking employee existence: $e');
      return false;
    }
  }

  // Get recent scans
  static Future<List<EmpScanModel>> getRecentScans({int limit = 10}) async {
    try {
      var response = await Services.getData('/empscan/recent?limit=$limit');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => EmpScanModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting recent scans: $e');
      return [];
    }
  }

  // Get scans by date range
  static Future<List<EmpScanModel>> getScansByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {
        'date_from': dateFrom,
        'date_to': dateTo,
      };

      var response = await Services.getData('/empscan/date-range', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => EmpScanModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting scans by date range: $e');
      return [];
    }
  }
}