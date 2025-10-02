import 'dart:typed_data';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:signature/signature.dart';

class SignatureService {
  // Convert signature to base64 string
  static Future<String?> signatureToBase64(SignatureController controller) async {
    try {
      final Uint8List? data = await controller.toPngBytes();
      if (data != null) {
        return base64Encode(data);
      }
      return null;
    } catch (e) {
      print('Error converting signature to base64: $e');
      return null;
    }
  }

  // Convert signature to data URL
  static Future<String?> signatureToDataUrl(SignatureController controller) async {
    try {
      final String? base64 = await signatureToBase64(controller);
      if (base64 != null) {
        return 'data:image/png;base64,$base64';
      }
      return null;
    } catch (e) {
      print('Error converting signature to data URL: $e');
      return null;
    }
  }

  // Convert base64 string back to Uint8List
  static Uint8List? base64ToBytes(String base64String) {
    try {
      // Remove data URL prefix if present
      if (base64String.startsWith('data:image/png;base64,')) {
        base64String = base64String.substring('data:image/png;base64,'.length);
      }
      return base64Decode(base64String);
    } catch (e) {
      print('Error converting base64 to bytes: $e');
      return null;
    }
  }

  // Validate signature data
  static bool isValidSignature(String? signatureData) {
    if (signatureData == null || signatureData.isEmpty) {
      return false;
    }
    
    // Check if it's a valid base64 string
    try {
      if (signatureData.startsWith('data:image/png;base64,')) {
        final base64 = signatureData.substring('data:image/png;base64,'.length);
        base64Decode(base64);
        return true;
      } else {
        base64Decode(signatureData);
        return true;
      }
    } catch (e) {
      return false;
    }
  }

  // Get signature info
  static Map<String, dynamic> getSignatureInfo(String? signatureData) {
    if (!isValidSignature(signatureData)) {
      return {
        'isValid': false,
        'size': 0,
        'format': 'unknown',
      };
    }

    try {
      String base64;
      if (signatureData!.startsWith('data:image/png;base64,')) {
        base64 = signatureData.substring('data:image/png;base64,'.length);
      } else {
        base64 = signatureData;
      }
      
      final bytes = base64Decode(base64);
      return {
        'isValid': true,
        'size': bytes.length,
        'format': 'PNG',
        'base64Length': base64.length,
      };
    } catch (e) {
      return {
        'isValid': false,
        'size': 0,
        'format': 'unknown',
        'error': e.toString(),
      };
    }
  }

  // Create signature controller with custom settings
  static SignatureController createController({
    double penStrokeWidth = 2,
    Color penColor = const Color(0xFF000000),
    Color backgroundColor = const Color(0xFFFFFFFF),
    bool exportBackgroundColor = true,
  }) {
    return SignatureController(
      penStrokeWidth: penStrokeWidth,
      penColor: penColor,
      exportBackgroundColor: backgroundColor,
    );
  }

  // Save signature to local storage (if needed)
  static Future<bool> saveSignatureLocally(
    String signatureData, 
    String fileName
  ) async {
    try {
      // This would typically save to device storage
      // Implementation depends on your storage strategy
      print('Saving signature locally: $fileName');
      return true;
    } catch (e) {
      print('Error saving signature locally: $e');
      return false;
    }
  }

  // Load signature from local storage (if needed)
  static Future<String?> loadSignatureLocally(String fileName) async {
    try {
      // This would typically load from device storage
      // Implementation depends on your storage strategy
      print('Loading signature locally: $fileName');
      return null;
    } catch (e) {
      print('Error loading signature locally: $e');
      return null;
    }
  }
}
