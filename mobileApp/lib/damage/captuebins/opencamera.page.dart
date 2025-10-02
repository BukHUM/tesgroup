import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../utils/services.dart';

class OpenCameraPage extends StatefulWidget {
  final String? qrcode;
  final Function(File)? onImageCaptured;
  
  OpenCameraPage({this.qrcode, this.onImageCaptured});

  @override
  _OpenCameraPageState createState() => _OpenCameraPageState();
}

class _OpenCameraPageState extends State<OpenCameraPage> {
  final ImagePicker _picker = ImagePicker();
  File? _capturedImage;
  bool _isCapturing = false;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('เปิดกล้อง'),
        backgroundColor: Colors.blue,
        foregroundColor: Colors.white,
        actions: [
          if (_capturedImage != null) ...[
            IconButton(
              onPressed: _retakePhoto,
              icon: Icon(Icons.refresh),
              tooltip: 'ถ่ายใหม่',
            ),
            IconButton(
              onPressed: _confirmPhoto,
              icon: Icon(Icons.check),
              tooltip: 'ยืนยัน',
            ),
          ],
        ],
      ),
      body: Column(
        children: [
          // Header
          Container(
            padding: EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.blue[50],
              border: Border(bottom: BorderSide(color: Colors.blue[200]!)),
            ),
            child: Column(
              children: [
                Icon(Icons.camera_alt, size: 48, color: Colors.blue),
                SizedBox(height: 8),
                Text(
                  'เปิดกล้อง',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.blue[800],
                  ),
                ),
                if (widget.qrcode != null) ...[
                  Text(
                    'QR Code: ${widget.qrcode}',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.blue[600],
                    ),
                  ),
                ],
              ],
            ),
          ),
          
          // Camera Preview or Captured Image
          Expanded(
            child: _buildCameraView(),
          ),
          
          // Camera Controls
          Container(
            padding: EdgeInsets.all(16),
            child: _buildCameraControls(),
          ),
        ],
      ),
    );
  }

  Widget _buildCameraView() {
    if (_capturedImage != null) {
      return Container(
        width: double.infinity,
        height: double.infinity,
        child: Image.file(
          _capturedImage!,
          fit: BoxFit.cover,
        ),
      );
    } else {
      return Container(
        width: double.infinity,
        height: double.infinity,
        color: Colors.black,
        child: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                Icons.camera_alt,
                size: 64,
                color: Colors.white,
              ),
              SizedBox(height: 16),
              Text(
                'แตะปุ่มถ่ายรูปเพื่อเริ่มต้น',
                style: TextStyle(
                  fontSize: 16,
                  color: Colors.white,
                ),
              ),
            ],
          ),
        ),
      );
    }
  }

  Widget _buildCameraControls() {
    if (_capturedImage != null) {
      return Row(
        children: [
          Expanded(
            child: OutlinedButton.icon(
              onPressed: _retakePhoto,
              icon: Icon(Icons.refresh),
              label: Text('ถ่ายใหม่'),
              style: OutlinedButton.styleFrom(
                foregroundColor: Colors.red,
                side: BorderSide(color: Colors.red),
              ),
            ),
          ),
          SizedBox(width: 16),
          Expanded(
            child: ElevatedButton.icon(
              onPressed: _confirmPhoto,
              icon: Icon(Icons.check),
              label: Text('ยืนยัน'),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.green,
                foregroundColor: Colors.white,
              ),
            ),
          ),
        ],
      );
    } else {
      return Row(
        mainAxisAlignment: MainAxisAlignment.spaceEvenly,
        children: [
          // Gallery Button
          FloatingActionButton(
            onPressed: _pickFromGallery,
            backgroundColor: Colors.grey[600],
            child: Icon(Icons.photo_library, color: Colors.white),
            tooltip: 'เลือกรูปจากแกลเลอรี่',
          ),
          
          // Camera Button
          FloatingActionButton(
            onPressed: _capturePhoto,
            backgroundColor: Colors.blue,
            child: _isCapturing
                ? SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                    ),
                  )
                : Icon(Icons.camera_alt, color: Colors.white),
            tooltip: 'ถ่ายรูป',
          ),
          
          // Camera Switch Button (placeholder)
          FloatingActionButton(
            onPressed: () {
              Services.showToast('สลับกล้อง (ฟีเจอร์กำลังพัฒนา)');
            },
            backgroundColor: Colors.grey[600],
            child: Icon(Icons.switch_camera, color: Colors.white),
            tooltip: 'สลับกล้อง',
          ),
        ],
      );
    }
  }

  Future<void> _capturePhoto() async {
    if (_isCapturing) return;
    
    setState(() {
      _isCapturing = true;
    });

    try {
      final XFile? image = await _picker.pickImage(
        source: ImageSource.camera,
        imageQuality: 80,
        maxWidth: 1920,
        maxHeight: 1080,
      );

      if (image != null) {
        setState(() {
          _capturedImage = File(image.path);
        });
        Services.showSuccessToast('ถ่ายรูปสำเร็จ');
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการถ่ายรูป: ${e.toString()}');
    } finally {
      setState(() {
        _isCapturing = false;
      });
    }
  }

  Future<void> _pickFromGallery() async {
    try {
      final XFile? image = await _picker.pickImage(
        source: ImageSource.gallery,
        imageQuality: 80,
        maxWidth: 1920,
        maxHeight: 1080,
      );

      if (image != null) {
        setState(() {
          _capturedImage = File(image.path);
        });
        Services.showSuccessToast('เลือกรูปสำเร็จ');
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการเลือกรูป: ${e.toString()}');
    }
  }

  void _retakePhoto() {
    setState(() {
      _capturedImage = null;
    });
  }

  void _confirmPhoto() {
    if (_capturedImage != null && widget.onImageCaptured != null) {
      widget.onImageCaptured!(_capturedImage!);
      Navigator.pop(context);
    } else {
      Services.showWarningToast('ไม่สามารถยืนยันรูปภาพได้');
    }
  }
}