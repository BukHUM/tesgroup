import '../utils/services.dart';
import 'data.model.dart';

class PrintDocumentA5 {
  // Get A5 documents
  static Future<List<DocA5URL>> getA5Documents() async {
    try {
      var response = await Services.getData('/documents/a5');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DocA5URL.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting A5 documents: $e');
      return [];
    }
  }

  // Get A5 document by ID
  static Future<DocA5URL?> getA5DocumentById(String id) async {
    try {
      var response = await Services.getData('/documents/a5/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return DocA5URL.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting A5 document by ID: $e');
      return null;
    }
  }

  // Search A5 documents
  static Future<List<DocA5URL>> searchA5Documents({
    String? query,
    String? fileType,
    String? status,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (query != null && query.isNotEmpty) queryParams['query'] = query;
      if (fileType != null && fileType.isNotEmpty) queryParams['file_type'] = fileType;
      if (status != null && status.isNotEmpty) queryParams['status'] = status;
      if (dateFrom != null && dateFrom.isNotEmpty) queryParams['date_from'] = dateFrom;
      if (dateTo != null && dateTo.isNotEmpty) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/documents/a5/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DocA5URL.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching A5 documents: $e');
      return [];
    }
  }

  // Create A5 document
  static Future<Map<String, dynamic>> createA5Document({
    required String title,
    required String doc,
    String? description,
    String? fileType,
    String? fileSize,
    String? url,
  }) async {
    try {
      var documentData = {
        'title': title,
        'doc': doc,
        'description': description,
        'fileType': fileType ?? 'pdf',
        'fileSize': fileSize,
        'url': url,
        'status': 'active',
        'createdate': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(documentData, endpoint: '/documents/a5');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'สร้างเอกสาร A5 ไม่สำเร็จ',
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

  // Update A5 document
  static Future<Map<String, dynamic>> updateA5Document({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/documents/a5/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตเอกสาร A5 ไม่สำเร็จ',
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

  // Delete A5 document
  static Future<Map<String, dynamic>> deleteA5Document(String id) async {
    try {
      var response = await Services.deleteData('/documents/a5/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบเอกสาร A5 ไม่สำเร็จ',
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

  // Print A5 document
  static Future<Map<String, dynamic>> printA5Document({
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
        'paper_size': paperSize ?? 'A5',
        'orientation': orientation ?? 'portrait',
        'color_mode': colorMode ?? 'color',
        'notes': notes,
        'print_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(printData, endpoint: '/documents/a5/print');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'พิมพ์เอกสาร A5 ไม่สำเร็จ',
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

  // Download A5 document
  static Future<Map<String, dynamic>> downloadA5Document(String documentId) async {
    try {
      var response = await Services.getData('/documents/a5/download/$documentId');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ดาวน์โหลดเอกสาร A5 ไม่สำเร็จ',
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

  // Get A5 document statistics
  static Future<Map<String, dynamic>> getA5DocumentStatistics() async {
    try {
      var response = await Services.getData('/documents/a5/statistics');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting A5 document statistics: $e');
      return {};
    }
  }

  // Validate A5 document data
  static Map<String, String> validateA5DocumentData({
    required String? title,
    required String? doc,
    String? fileType,
    String? fileSize,
  }) {
    Map<String, String> errors = {};

    if (title == null || title.trim().isEmpty) {
      errors['title'] = 'กรุณากรอกชื่อเอกสาร';
    }

    if (doc == null || doc.trim().isEmpty) {
      errors['doc'] = 'กรุณากรอกชื่อเอกสาร';
    }

    if (fileType != null && !['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'].contains(fileType.toLowerCase())) {
      errors['fileType'] = 'ประเภทไฟล์ไม่ถูกต้อง';
    }

    if (fileSize != null) {
      try {
        var size = int.parse(fileSize);
        if (size <= 0) {
          errors['fileSize'] = 'ขนาดไฟล์ต้องมากกว่า 0';
        }
      } catch (e) {
        errors['fileSize'] = 'ขนาดไฟล์ไม่ถูกต้อง';
      }
    }

    return errors;
  }

  // Get A5 document by URL
  static Future<DocA5URL?> getA5DocumentByUrl(String url) async {
    try {
      var response = await Services.getData('/documents/a5/url/${Uri.encodeComponent(url)}');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return DocA5URL.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting A5 document by URL: $e');
      return null;
    }
  }

  // Get recent A5 documents
  static Future<List<DocA5URL>> getRecentA5Documents({int limit = 10}) async {
    try {
      var response = await Services.getData('/documents/a5/recent?limit=$limit');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DocA5URL.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting recent A5 documents: $e');
      return [];
    }
  }

  // Get A5 documents by date range
  static Future<List<DocA5URL>> getA5DocumentsByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {
        'date_from': dateFrom,
        'date_to': dateTo,
      };

      var response = await Services.getData('/documents/a5/date-range', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => DocA5URL.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting A5 documents by date range: $e');
      return [];
    }
  }
}