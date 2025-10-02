import '../utils/services.dart';

class PrintDetailController {
  // Get print details by document ID
  static Future<Map<String, dynamic>?> getPrintDetails(String documentId) async {
    try {
      var response = await Services.getData('/documents/print-details/$documentId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'];
        }
      }
      return null;
    } catch (e) {
      print('Error getting print details: $e');
      return null;
    }
  }

  // Get print history
  static Future<List<Map<String, dynamic>>> getPrintHistory({
    String? documentId,
    String? userId,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (documentId != null && documentId.isNotEmpty) queryParams['document_id'] = documentId;
      if (userId != null && userId.isNotEmpty) queryParams['user_id'] = userId;
      if (dateFrom != null && dateFrom.isNotEmpty) queryParams['date_from'] = dateFrom;
      if (dateTo != null && dateTo.isNotEmpty) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/documents/print-history', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.cast<Map<String, dynamic>>();
        }
      }
      return [];
    } catch (e) {
      print('Error getting print history: $e');
      return [];
    }
  }

  // Submit print request
  static Future<Map<String, dynamic>> submitPrintRequest({
    required String documentId,
    required String printerId,
    required int copies,
    String? paperSize,
    String? orientation,
    String? colorMode,
    String? notes,
  }) async {
    try {
      var printData = {
        'document_id': documentId,
        'printer_id': printerId,
        'copies': copies,
        'paper_size': paperSize ?? 'A4',
        'orientation': orientation ?? 'portrait',
        'color_mode': colorMode ?? 'color',
        'notes': notes,
        'print_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(printData, endpoint: '/documents/print-request');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ส่งคำขอพิมพ์ไม่สำเร็จ',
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

  // Get available printers
  static Future<List<Map<String, dynamic>>> getAvailablePrinters() async {
    try {
      var response = await Services.getData('/documents/printers');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.cast<Map<String, dynamic>>();
        }
      }
      return [];
    } catch (e) {
      print('Error getting available printers: $e');
      return [];
    }
  }

  // Get print status
  static Future<Map<String, dynamic>?> getPrintStatus(String printJobId) async {
    try {
      var response = await Services.getData('/documents/print-status/$printJobId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'];
        }
      }
      return null;
    } catch (e) {
      print('Error getting print status: $e');
      return null;
    }
  }

  // Cancel print job
  static Future<Map<String, dynamic>> cancelPrintJob(String printJobId) async {
    try {
      var response = await Services.postData(
        {'status': 'cancelled'},
        endpoint: '/documents/print-cancel/$printJobId'
      );

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ยกเลิกการพิมพ์ไม่สำเร็จ',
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

  // Get print statistics
  static Future<Map<String, dynamic>> getPrintStatistics({
    String? userId,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (userId != null && userId.isNotEmpty) queryParams['user_id'] = userId;
      if (dateFrom != null && dateFrom.isNotEmpty) queryParams['date_from'] = dateFrom;
      if (dateTo != null && dateTo.isNotEmpty) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/documents/print-statistics', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting print statistics: $e');
      return {};
    }
  }

  // Validate print request data
  static Map<String, String> validatePrintRequestData({
    required String? documentId,
    required String? printerId,
    required int? copies,
    String? paperSize,
    String? orientation,
    String? colorMode,
  }) {
    Map<String, String> errors = {};

    if (documentId == null || documentId.trim().isEmpty) {
      errors['documentId'] = 'กรุณาเลือกเอกสาร';
    }

    if (printerId == null || printerId.trim().isEmpty) {
      errors['printerId'] = 'กรุณาเลือกเครื่องพิมพ์';
    }

    if (copies == null || copies <= 0) {
      errors['copies'] = 'กรุณากรอกจำนวนสำเนาที่ถูกต้อง';
    }

    if (paperSize != null && !['A4', 'A3', 'Letter', 'Legal'].contains(paperSize)) {
      errors['paperSize'] = 'ขนาดกระดาษไม่ถูกต้อง';
    }

    if (orientation != null && !['portrait', 'landscape'].contains(orientation)) {
      errors['orientation'] = 'ทิศทางกระดาษไม่ถูกต้อง';
    }

    if (colorMode != null && !['color', 'black_white'].contains(colorMode)) {
      errors['colorMode'] = 'โหมดสีไม่ถูกต้อง';
    }

    return errors;
  }

  // Get print preview URL
  static Future<String?> getPrintPreviewUrl(String documentId) async {
    try {
      var response = await Services.getData('/documents/print-preview/$documentId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data']?['preview_url']?.toString();
        }
      }
      return null;
    } catch (e) {
      print('Error getting print preview URL: $e');
      return null;
    }
  }

  // Get print cost estimate
  static Future<Map<String, dynamic>?> getPrintCostEstimate({
    required String documentId,
    required String printerId,
    required int copies,
    String? paperSize,
    String? colorMode,
  }) async {
    try {
      Map<String, String> queryParams = {
        'document_id': documentId,
        'printer_id': printerId,
        'copies': copies.toString(),
        'paper_size': paperSize ?? 'A4',
        'color_mode': colorMode ?? 'color',
      };

      var response = await Services.getData('/documents/print-cost-estimate', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'];
        }
      }
      return null;
    } catch (e) {
      print('Error getting print cost estimate: $e');
      return null;
    }
  }
}