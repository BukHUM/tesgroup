import '../../utils/services.dart';
import 'imagesdoca5.model.dart';

class ImageDocA5Controller {
  // Get images by document ID
  static Future<List<ImagesDocA5Model>> getImagesByDocumentId(String documentId) async {
    try {
      var response = await Services.getData('/documents/a5/images/$documentId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ImagesDocA5Model.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting images by document ID: $e');
      return [];
    }
  }

  // Get image by ID
  static Future<ImagesDocA5Model?> getImageById(String id) async {
    try {
      var response = await Services.getData('/documents/a5/images/image/$id');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return ImagesDocA5Model.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting image by ID: $e');
      return null;
    }
  }

  // Search images
  static Future<List<ImagesDocA5Model>> searchImages({
    String? query,
    String? documentId,
    String? imageType,
    String? status,
    String? dateFrom,
    String? dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {};
      if (query != null && query.isNotEmpty) queryParams['query'] = query;
      if (documentId != null && documentId.isNotEmpty) queryParams['document_id'] = documentId;
      if (imageType != null && imageType.isNotEmpty) queryParams['image_type'] = imageType;
      if (status != null && status.isNotEmpty) queryParams['status'] = status;
      if (dateFrom != null && dateFrom.isNotEmpty) queryParams['date_from'] = dateFrom;
      if (dateTo != null && dateTo.isNotEmpty) queryParams['date_to'] = dateTo;

      var response = await Services.getData('/documents/a5/images/search', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ImagesDocA5Model.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error searching images: $e');
      return [];
    }
  }

  // Upload image
  static Future<Map<String, dynamic>> uploadImage({
    required String documentId,
    required String imagePath,
    required String imageName,
    String? description,
    String? tags,
  }) async {
    try {
      var imageData = {
        'documentId': documentId,
        'imageName': imageName,
        'description': description,
        'tags': tags,
        'status': 'active',
        'createdate': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(
        imageData,
        endpoint: '/documents/a5/images/upload',
      );

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปโหลดรูปภาพไม่สำเร็จ',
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

  // Update image
  static Future<Map<String, dynamic>> updateImage({
    required String id,
    required Map<String, dynamic> data,
  }) async {
    try {
      var response = await Services.putData(data, endpoint: '/documents/a5/images/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'อัปเดตรูปภาพไม่สำเร็จ',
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

  // Delete image
  static Future<Map<String, dynamic>> deleteImage(String id) async {
    try {
      var response = await Services.deleteData('/documents/a5/images/$id');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'ลบรูปภาพไม่สำเร็จ',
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

  // Get image statistics
  static Future<Map<String, dynamic>> getImageStatistics(String documentId) async {
    try {
      var response = await Services.getData('/documents/a5/images/statistics/$documentId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data'] ?? {};
        }
      }
      return {};
    } catch (e) {
      print('Error getting image statistics: $e');
      return {};
    }
  }

  // Validate image data
  static Map<String, String> validateImageData({
    required String? documentId,
    required String? imageName,
    String? imageType,
    String? imageSize,
  }) {
    Map<String, String> errors = {};

    if (documentId == null || documentId.trim().isEmpty) {
      errors['documentId'] = 'กรุณาเลือกเอกสาร';
    }

    if (imageName == null || imageName.trim().isEmpty) {
      errors['imageName'] = 'กรุณากรอกชื่อรูปภาพ';
    }

    if (imageType != null && !['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'].contains(imageType.toLowerCase())) {
      errors['imageType'] = 'ประเภทไฟล์รูปภาพไม่ถูกต้อง';
    }

    if (imageSize != null) {
      try {
        var size = int.parse(imageSize);
        if (size <= 0) {
          errors['imageSize'] = 'ขนาดไฟล์ต้องมากกว่า 0';
        }
        if (size > 10 * 1024 * 1024) { // 10MB limit
          errors['imageSize'] = 'ขนาดไฟล์ต้องไม่เกิน 10MB';
        }
      } catch (e) {
        errors['imageSize'] = 'ขนาดไฟล์ไม่ถูกต้อง';
      }
    }

    return errors;
  }

  // Get image by URL
  static Future<ImagesDocA5Model?> getImageByUrl(String imageUrl) async {
    try {
      var response = await Services.getData('/documents/a5/images/url/${Uri.encodeComponent(imageUrl)}');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true && responseData['data'] != null) {
          return ImagesDocA5Model.fromJson(responseData['data']);
        }
      }
      return null;
    } catch (e) {
      print('Error getting image by URL: $e');
      return null;
    }
  }

  // Get recent images
  static Future<List<ImagesDocA5Model>> getRecentImages({int limit = 10}) async {
    try {
      var response = await Services.getData('/documents/a5/images/recent?limit=$limit');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ImagesDocA5Model.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting recent images: $e');
      return [];
    }
  }

  // Get images by date range
  static Future<List<ImagesDocA5Model>> getImagesByDateRange({
    required String dateFrom,
    required String dateTo,
  }) async {
    try {
      Map<String, String> queryParams = {
        'date_from': dateFrom,
        'date_to': dateTo,
      };

      var response = await Services.getData('/documents/a5/images/date-range', queryParams: queryParams);
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          return data.map((item) => ImagesDocA5Model.fromJson(item)).toList();
        }
      }
      return [];
    } catch (e) {
      print('Error getting images by date range: $e');
      return [];
    }
  }

  // Generate thumbnail
  static Future<Map<String, dynamic>> generateThumbnail(String imageId) async {
    try {
      var response = await Services.postData(
        {'image_id': imageId},
        endpoint: '/documents/a5/images/generate-thumbnail'
      );

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        return {
          'success': responseData['fnsuccess'] == true,
          'message': responseData['message'] ?? 'สร้าง thumbnail ไม่สำเร็จ',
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

  // Get image preview URL
  static Future<String?> getImagePreviewUrl(String imageId) async {
    try {
      var response = await Services.getData('/documents/a5/images/preview/$imageId');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          return responseData['data']?['preview_url']?.toString();
        }
      }
      return null;
    } catch (e) {
      print('Error getting image preview URL: $e');
      return null;
    }
  }
}