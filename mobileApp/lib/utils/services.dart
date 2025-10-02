import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:fluttertoast/fluttertoast.dart';
import 'dart:convert';
import 'localdata.services.dart';

class Services {
  // API Base URL - เปลี่ยนตาม environment
  static const String baseUrl = 'http://tesgroup.local/api';
  
  // Headers สำหรับ API calls
  static Future<Map<String, String>> get headers async {
    Map<String, String> headers = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    };
    
    // เพิ่ม Authorization token ถ้ามี
    try {
      String? token = await LocalDataServices.getString('auth_token');
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    } catch (e) {
      // ไม่มี token หรือ error
    }
    
    return headers;
  }

  // POST Request
  static Future<http.Response> postData(Map<String, dynamic> data, {String? endpoint}) async {
    try {
      final url = Uri.parse('$baseUrl${endpoint ?? ''}');
      
      // Debug logging
      print('=== API Request Debug ===');
      print('URL: $url');
      print('Method: POST');
      print('Headers: ${await headers}');
      print('Data: ${json.encode(data)}');
      print('========================');
      
      final response = await http.post(
        url,
        headers: await headers,
        body: json.encode(data),
      );
      return response;
    } catch (e) {
      print('=== POST Request Error ===');
      print('Error: $e');
      print('URL: $baseUrl${endpoint ?? ''}');
      print('Data: ${json.encode(data)}');
      print('==========================');
      throw Exception('POST request failed: $e');
    }
  }

  // GET Request
  static Future<http.Response> getData(String endpoint, {Map<String, String>? queryParams}) async {
    try {
      String url = '$baseUrl$endpoint';
      if (queryParams != null && queryParams.isNotEmpty) {
        url += '?${Uri(queryParameters: queryParams).query}';
      }
      
      final response = await http.get(
        Uri.parse(url),
        headers: await headers,
      );
      return response;
    } catch (e) {
      throw Exception('GET request failed: $e');
    }
  }

  // PUT Request
  static Future<http.Response> putData(Map<String, dynamic> data, {String? endpoint}) async {
    try {
      final url = Uri.parse('$baseUrl${endpoint ?? ''}');
      final response = await http.put(
        url,
        headers: await headers,
        body: json.encode(data),
      );
      return response;
    } catch (e) {
      throw Exception('PUT request failed: $e');
    }
  }

  // DELETE Request
  static Future<http.Response> deleteData(String endpoint) async {
    try {
      final url = Uri.parse('$baseUrl$endpoint');
      final response = await http.delete(
        url,
        headers: await headers,
      );
      return response;
    } catch (e) {
      throw Exception('DELETE request failed: $e');
    }
  }

  // Upload File
  static Future<http.Response> uploadFile(
    String endpoint,
    String filePath,
    Map<String, String> fields,
  ) async {
    try {
      var request = http.MultipartRequest('POST', Uri.parse('$baseUrl$endpoint'));
      
      // Add fields
      request.fields.addAll(fields);
      
      // Add file
      request.files.add(await http.MultipartFile.fromPath('file', filePath));
      
      // Add headers
      request.headers.addAll(await headers);
      
      var streamedResponse = await request.send();
      return await http.Response.fromStream(streamedResponse);
    } catch (e) {
      throw Exception('File upload failed: $e');
    }
  }

  // Show Toast Message
  static void showToast(String message, {Color? backgroundColor, Color? textColor}) {
    Fluttertoast.showToast(
      msg: message,
      toastLength: Toast.LENGTH_SHORT,
      gravity: ToastGravity.BOTTOM,
      backgroundColor: backgroundColor ?? Colors.black87,
      textColor: textColor ?? Colors.white,
      fontSize: 16.0,
    );
  }

  // Show Success Toast
  static void showSuccessToast(String message) {
    showToast(message, backgroundColor: Colors.green, textColor: Colors.white);
  }

  // Show Error Toast
  static void showErrorToast(String message) {
    showToast(message, backgroundColor: Colors.red, textColor: Colors.white);
  }

  // Show Warning Toast
  static void showWarningToast(String message) {
    showToast(message, backgroundColor: Colors.orange, textColor: Colors.white);
  }

  // Parse API Response
  static Map<String, dynamic> parseResponse(http.Response response) {
    try {
      // Debug logging
      print('=== API Response Debug ===');
      print('Status Code: ${response.statusCode}');
      print('Headers: ${response.headers}');
      print('Body: ${response.body}');
      print('========================');
      
      if (response.statusCode >= 200 && response.statusCode < 300) {
        return json.decode(response.body);
      } else {
        throw Exception('HTTP ${response.statusCode}: ${response.body}');
      }
    } catch (e) {
      print('=== Parse Error ===');
      print('Error: $e');
      print('Response Body: ${response.body}');
      print('==================');
      throw Exception('Failed to parse response: $e');
    }
  }

  // Check if response is successful
  static bool isSuccess(http.Response response) {
    return response.statusCode >= 200 && response.statusCode < 300;
  }

  // Check if API response is successful (handle both boolean and string)
  static bool isApiSuccess(Map<String, dynamic> responseData) {
    var fnsuccess = responseData['fnsuccess'];
    return fnsuccess == true || 
           fnsuccess == 'true' || 
           fnsuccess == '1' ||
           fnsuccess == 1;
  }

  // Handle API Error
  static String handleError(dynamic error) {
    if (error is Exception) {
      return error.toString().replaceFirst('Exception: ', '');
    }
    return 'Unknown error occurred';
  }
}

class MapDataLocalCheckIN {
  String? fullname;
  String? checkin;

  MapDataLocalCheckIN({this.fullname, this.checkin});

  List<MapDataLocalCheckIN> toMyLIST(List<dynamic> data, dynamic context) {
    return <MapDataLocalCheckIN>[];
  }
}

class ModelCheckIN {
  String? fullname;
  String? checkin;

  ModelCheckIN({this.fullname, this.checkin});

  List<ModelCheckIN> toMyLIST(List<dynamic> data, dynamic context) {
    return <ModelCheckIN>[];
  }
}

class MapHTTP {
  int statusCode;
  String body;

  MapHTTP({required this.statusCode, required this.body});
}

class MapSuccess {
  bool fnsuccess;
  String message;

  MapSuccess({required this.fnsuccess, required this.message});
}

class MapCheckIN {
  String fullname;
  String checkin;

  MapCheckIN({required this.fullname, required this.checkin});
}
