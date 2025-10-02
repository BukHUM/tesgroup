import 'dart:io';
import 'package:flutter/material.dart';
import 'capture.controller.dart';
import 'capture.model.dart';
import 'capture.component.dart';
import '../../utils/services.dart';
import '../../utils/geolocate.services.dart';

class CaptureBinPage extends StatefulWidget {
  final Key? key;
  final String qrid;
  
  CaptureBinPage({this.key, required this.qrid}) : super(key: key);

  @override
  _CaptureBinPageState createState() => _CaptureBinPageState();
}

class _CaptureBinPageState extends State<CaptureBinPage> {
  final CaptureBinController _controller = CaptureBinController();
  List<File?> _files = List.generate(4, (index) => null);
  List<String> _imageUrls = List.generate(4, (index) => '');
  List<CaptureBinModel> _captures = [];
  bool _isLoading = false;
  String? _currentLocation;
  final TextEditingController _notesController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadCaptures();
    _getCurrentLocation();
  }

  @override
  void dispose() {
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _loadCaptures() async {
    setState(() {
      _isLoading = true;
    });

    try {
      var captures = await CaptureBinController.getCaptureData(widget.qrid);
      setState(() {
        _captures = captures;
        _isLoading = false;
      });
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดข้อมูล: ${e.toString()}');
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _getCurrentLocation() async {
    try {
      var location = await GeoLocateServices.getCurrentPosition();
      if (location != null) {
        var address = await GeoLocateServices.getAddressFromCoordinates(
          location.latitude, 
          location.longitude
        );
        setState(() {
          _currentLocation = address?.toString();
        });
      }
    } catch (e) {
      print('Error getting location: $e');
    }
  }


  Future<void> _saveCapture() async {
    try {
      // Get uploaded image URLs
      List<String> imageUrls = _imageUrls.where((url) => url.isNotEmpty).toList();
      
      if (imageUrls.isEmpty) {
        Services.showWarningToast('กรุณาถ่ายรูปอย่างน้อย 1 รูป');
        return;
      }

      var result = await CaptureBinController.saveCaptureData(
        qrcode: widget.qrid,
        imageUrls: imageUrls,
        notes: _notesController.text.trim().isNotEmpty ? _notesController.text.trim() : null,
        location: _currentLocation,
      );

      if (result['success']) {
        Services.showSuccessToast('บันทึกข้อมูลการถ่ายรูปสำเร็จ');
        _clearForm();
        await _loadCaptures();
      } else {
        Services.showErrorToast(result['message']);
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
    }
  }

  void _clearForm() {
    setState(() {
      _files = List.generate(4, (index) => null);
      _controller.urlIMG.clear();
    });
    _notesController.clear();
  }

  Widget _buildImageGrid() {
    return GridView.builder(
      shrinkWrap: true,
      physics: NeverScrollableScrollPhysics(),
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: 16,
        mainAxisSpacing: 16,
        childAspectRatio: 1,
      ),
      itemCount: 4,
      itemBuilder: (context, index) {
        int imageNumber = index + 1;
        return CaptureBinComponent().boxImage(
          context,
          setState,
          _controller,
          _files[imageNumber - 1],
          imageNumber,
        );
      },
    );
  }

  Widget _buildCaptureList() {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูลการถ่ายรูป...'),
          ],
        ),
      );
    }

    if (_captures.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.camera_alt, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              'ไม่มีข้อมูลการถ่ายรูป',
              style: TextStyle(fontSize: 16, color: Colors.grey),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      shrinkWrap: true,
      physics: NeverScrollableScrollPhysics(),
      itemCount: _captures.length,
      itemBuilder: (context, index) {
        final capture = _captures[index];
        return Card(
          margin: EdgeInsets.symmetric(vertical: 4),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: Colors.blue[100],
              child: Icon(Icons.camera_alt, color: Colors.blue),
            ),
            title: Text('QR Code: ${capture.displayQrcode}'),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('จำนวนรูป: ${capture.imageCount} รูป'),
                Text('วันที่ถ่าย: ${capture.formattedCaptureDate}'),
                if (capture.location != null)
                  Text('ตำแหน่ง: ${capture.displayLocation}'),
              ],
            ),
            trailing: Icon(Icons.arrow_forward_ios),
            onTap: () {
              // TODO: Show capture details
              Services.showToast('แสดงรายละเอียดการถ่ายรูป');
            },
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('ถ่ายรูป Bin'),
        backgroundColor: Colors.blue,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadCaptures,
            icon: Icon(Icons.refresh),
            tooltip: 'รีเฟรช',
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Header
            Container(
              padding: EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.blue[50],
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.blue[200]!),
              ),
              child: Column(
                children: [
                  Icon(Icons.camera_alt, size: 48, color: Colors.blue),
                  SizedBox(height: 8),
                  Text(
                    'ถ่ายรูป Bin',
                    style: TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                      color: Colors.blue[800],
                    ),
                  ),
                  Text(
                    'QR Code: ${widget.qrid}',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.blue[600],
                    ),
                  ),
                  if (_currentLocation != null) ...[
                    SizedBox(height: 8),
                    Text(
                      'ตำแหน่ง: $_currentLocation',
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.blue[600],
                      ),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ],
              ),
            ),
            
            SizedBox(height: 24),
            
            // Image Grid
            Text(
              'ถ่ายรูป (สูงสุด 4 รูป)',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 16),
            _buildImageGrid(),
            
            SizedBox(height: 24),
            
            // Notes
            Text(
              'หมายเหตุ',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 8),
            TextField(
              controller: _notesController,
              decoration: InputDecoration(
                hintText: 'กรอกหมายเหตุ (ถ้ามี)',
                border: OutlineInputBorder(),
                filled: true,
                fillColor: Colors.grey[50],
              ),
              maxLines: 3,
            ),
            
            SizedBox(height: 24),
            
            // Action Buttons
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _clearForm,
                    icon: Icon(Icons.clear),
                    label: Text('ล้างข้อมูล'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.red,
                      side: BorderSide(color: Colors.red),
                    ),
                  ),
                ),
                SizedBox(width: 16),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _saveCapture,
                    icon: Icon(Icons.save),
                    label: Text('บันทึก'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.blue,
                      foregroundColor: Colors.white,
                    ),
                  ),
                ),
              ],
            ),
            
            SizedBox(height: 24),
            
            // Capture History
            Text(
              'ประวัติการถ่ายรูป',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 16),
            _buildCaptureList(),
          ],
        ),
      ),
    );
  }
}