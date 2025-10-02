import 'dart:io';
import 'package:image_picker/image_picker.dart';
import '../../utils/services.dart';
import 'capture.model.dart';

class CaptureBinController {
  static final ImagePicker _picker = ImagePicker();
  List<String> urlIMG = [];

  // Get image from camera
  static Future<File?> getImageMobile() async {
    try {
      final XFile? image = await _picker.pickImage(
        source: ImageSource.camera,
        imageQuality: 80,
        maxWidth: 1920,
        maxHeight: 1080,
      );

      if (image != null) {
        return File(image.path);
      }
      return null;
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการถ่ายรูป: ${e.toString()}');
      return null;
    }
  }

  // Get image from gallery
  static Future<File?> getImageFromGallery() async {
    try {
      final XFile? image = await _picker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 80,
        maxWidth: 1920,
        maxHeight: 1080,
      );

      if (image != null) {
        return File(image.path);
      }
      return null;
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการเลือกรูป: ${e.toString()}');
      return null;
    }
  }

  // Upload image to server
  static Future<String?> uploadImage(File imageFile, int imageNumber) async {
    try {
      var imageData = {
        'image_number': imageNumber.toString(),
        'upload_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.uploadFile(
        '/damages/upload-image',
        imageFile.path,
        imageData,
      );

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          String imageUrl = responseData['data']?['image_url'] ?? '';
          if (imageUrl.isNotEmpty) {
            Services.showSuccessToast('อัปโหลดรูปภาพสำเร็จ');
            return imageUrl;
          }
        }
      } else {
        Services.showErrorToast('อัปโหลดรูปภาพไม่สำเร็จ');
      }
      return null;
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการอัปโหลด: ${e.toString()}');
      return null;
    }
  }

  // Get capture data by QR code
  static Future<List<CaptureBinModel>> getCaptureData(String qrcode) async {
    try {
      var response = await Services.getData('/damages/capture/$qrcode');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => CaptureBinModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting capture data: $e');
      return [];
    }
  }

  // Save capture data
  static Future<Map<String, dynamic>> saveCaptureData({
    required String qrcode,
    required List<String> imageUrls,
    String? notes,
    String? location,
  }) async {
    try {
      var captureData = {
        'qrcode': qrcode,
        'image_urls': imageUrls,
        'notes': notes,
        'location': location,
        'capture_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(captureData, endpoint: '/damages/capture');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'บันทึกข้อมูลการถ่ายรูปไม่สำเร็จ',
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

  // Delete capture data
  static Future<Map<String, dynamic>> deleteCaptureData(String id) async {
    try {
      var response = await Services.deleteData('/damages/capture/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบข้อมูลการถ่ายรูปไม่สำเร็จ',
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

  // Get capture statistics
  static Future<Map<String, dynamic>> getCaptureStatistics(String qrcode) async {
    try {
      var response = await Services.getData('/damages/capture/statistics/$qrcode');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting capture statistics: $e');
      return {};
    }
  }

  // Validate capture data
  static Map<String, String> validateCaptureData({
    required String? qrcode,
    required List<String>? imageUrls,
  }) {
    Map<String, String> errors = {};

    if (qrcode == null || qrcode.trim().isEmpty) {
      errors['qrcode'] = 'กรุณากรอก QR Code';
    }

    if (imageUrls == null || imageUrls.isEmpty) {
      errors['imageUrls'] = 'กรุณาถ่ายรูปอย่างน้อย 1 รูป';
    }

    return errors;
  }

  // Get recent captures
  static Future<List<CaptureBinModel>> getRecentCaptures({int limit = 10}) async {
    try {
      var response = await Services.getData('/damages/capture/recent?limit=$limit');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => CaptureBinModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting recent captures: $e');
      return [];
    }
  }

  // Get captures by date range
  static Future<List<CaptureBinModel>> getCapturesByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {
        'date_from': dateFrom,
        'date_to': dateTo,
      };

      var response = await Services.getData('/damages/capture/date-range', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => CaptureBinModel.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting captures by date range: $e');
      return [];
    }
  }
}