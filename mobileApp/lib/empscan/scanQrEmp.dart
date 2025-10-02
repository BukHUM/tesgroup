import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'empscan.controller.dart';
import 'empscan.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';

class ScanQrEmp extends StatefulWidget {
  final dynamic parameters;
  final Key? key;
  
  ScanQrEmp({this.key, required this.parameters}) : super(key: key);

  @override
  _ScanQrEmpState createState() => _ScanQrEmpState();
}

class _ScanQrEmpState extends State<ScanQrEmp> {
  MobileScannerController? _scannerController;
  bool _isProcessing = false;
  String? _currentLocation;
  String? _scannedQrCode;
  EmpScanModel? _scannedEmployee;

  @override
  void initState() {
    super.initState();
    _initializeScanner();
    _getCurrentLocation();
  }

  @override
  void dispose() {
    _scannerController?.dispose();
    super.dispose();
  }

  void _initializeScanner() {
    _scannerController = MobileScannerController(
      detectionSpeed: DetectionSpeed.normal,
      facing: CameraFacing.back,
      torchEnabled: false,
    );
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

  void _onDetect(BarcodeCapture capture) {
    if (_isProcessing) return;

    final List<Barcode> barcodes = capture.barcodes;
    if (barcodes.isNotEmpty) {
      final String? qrCode = barcodes.first.rawValue;
      if (qrCode != null && qrCode.isNotEmpty) {
        _processQrCode(qrCode);
      }
    }
  }

  Future<void> _processQrCode(String qrCode) async {
    setState(() {
      _isProcessing = true;
      _scannedQrCode = qrCode;
    });

    try {
      // Get employee data from QR code
      var employee = await EmpScanController.getEmployeeByQrCode(qrCode);
      
      if (employee != null) {
        setState(() {
          _scannedEmployee = employee;
        });
        
        // Submit employee scan
        var result = await EmpScanController.submitEmpScan(
          empId: employee.empid ?? qrCode,
          location: _currentLocation,
          notes: 'สแกนจาก QR Code: $qrCode',
        );

        if (result.isSuccess) {
          Services.showSuccessToast('สแกนพนักงานสำเร็จ: ${employee.fullName}');
          Navigator.pop(context, result);
        } else {
          Services.showErrorToast('สแกนพนักงานไม่สำเร็จ: ${result.message}');
        }
      } else {
        Services.showErrorToast('ไม่พบข้อมูลพนักงานสำหรับ QR Code: $qrCode');
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
    } finally {
      setState(() {
        _isProcessing = false;
      });
    }
  }

  void _toggleFlash() {
    _scannerController?.toggleTorch();
  }

  void _switchCamera() {
    _scannerController?.switchCamera();
  }

  void _manualInput() {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('กรอกรหัสพนักงาน'),
        content: TextField(
          decoration: InputDecoration(
            hintText: 'กรุณากรอกรหัสพนักงาน',
            border: OutlineInputBorder(),
          ),
          onSubmitted: (value) {
            if (value.trim().isNotEmpty) {
              Navigator.pop(context);
              _processQrCode(value.trim());
            }
          },
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('ยกเลิก'),
          ),
          TextButton(
            onPressed: () {
              // Handle manual input
              Navigator.pop(context);
            },
            child: Text('ตกลง'),
          ),
        ],
      ),
    );
  }

  Widget _buildScanner() {
    if (_scannerController == null) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.error, size: 64, color: Colors.red),
            SizedBox(height: 16),
            Text('ไม่สามารถเริ่มต้นกล้องได้'),
            SizedBox(height: 16),
            ElevatedButton(
              onPressed: () {
                setState(() {
                  _initializeScanner();
                });
              },
              child: Text('ลองใหม่'),
            ),
          ],
        ),
      );
    }

    return Stack(
      children: [
        MobileScanner(
          controller: _scannerController!,
          onDetect: _onDetect,
        ),
        
        // Overlay
        Container(
          decoration: BoxDecoration(
            color: Colors.black.withValues(alpha: 0.5),
          ),
          child: Stack(
            children: [
              // Scanning area
              Center(
                child: Container(
                  width: 250,
                  height: 250,
                  decoration: BoxDecoration(
                    border: Border.all(color: Colors.white, width: 2),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Stack(
                    children: [
                      // Corner indicators
                      Positioned(
                        top: 0,
                        left: 0,
                        child: Container(
                          width: 20,
                          height: 20,
                          decoration: BoxDecoration(
                            border: Border(
                              top: BorderSide(color: Colors.green, width: 4),
                              left: BorderSide(color: Colors.green, width: 4),
                            ),
                          ),
                        ),
                      ),
                      Positioned(
                        top: 0,
                        right: 0,
                        child: Container(
                          width: 20,
                          height: 20,
                          decoration: BoxDecoration(
                            border: Border(
                              top: BorderSide(color: Colors.green, width: 4),
                              right: BorderSide(color: Colors.green, width: 4),
                            ),
                          ),
                        ),
                      ),
                      Positioned(
                        bottom: 0,
                        left: 0,
                        child: Container(
                          width: 20,
                          height: 20,
                          decoration: BoxDecoration(
                            border: Border(
                              bottom: BorderSide(color: Colors.green, width: 4),
                              left: BorderSide(color: Colors.green, width: 4),
                            ),
                          ),
                        ),
                      ),
                      Positioned(
                        bottom: 0,
                        right: 0,
                        child: Container(
                          width: 20,
                          height: 20,
                          decoration: BoxDecoration(
                            border: Border(
                              bottom: BorderSide(color: Colors.green, width: 4),
                              right: BorderSide(color: Colors.green, width: 4),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              
              // Instructions
              Positioned(
                top: 100,
                left: 0,
                right: 0,
                child: Container(
                  padding: EdgeInsets.all(16),
                  child: Text(
                    'วาง QR Code ภายในกรอบเพื่อสแกน',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                    ),
                    textAlign: TextAlign.center,
                  ),
                ),
              ),
              
              // Processing indicator
              if (_isProcessing)
                Center(
                  child: Container(
                    padding: EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.7),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        CircularProgressIndicator(color: Colors.white),
                        SizedBox(height: 16),
                        Text(
                          'กำลังประมวลผล...',
                          style: TextStyle(color: Colors.white),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildScannedResult() {
    if (_scannedEmployee == null) return SizedBox.shrink();

    return Container(
      padding: EdgeInsets.all(16),
      margin: EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.green[50],
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.green[200]!),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.check_circle, color: Colors.green),
              SizedBox(width: 8),
              Text(
                'สแกนสำเร็จ',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                  color: Colors.green[800],
                ),
              ),
            ],
          ),
          SizedBox(height: 12),
          Text('ชื่อ: ${_scannedEmployee!.fullName}'),
          Text('รหัส: ${_scannedEmployee!.displayEmpcode}'),
          if (_scannedEmployee!.department != null)
            Text('แผนก: ${_scannedEmployee!.displayDepartment}'),
          if (_scannedEmployee!.position != null)
            Text('ตำแหน่ง: ${_scannedEmployee!.displayPosition}'),
          Text('QR Code: $_scannedQrCode'),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('สแกน QR พนักงาน'),
        backgroundColor: Colors.purple,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _toggleFlash,
            icon: Icon(Icons.flash_on),
            tooltip: 'เปิด/ปิดไฟฉาย',
          ),
          IconButton(
            onPressed: _switchCamera,
            icon: Icon(Icons.camera_front),
            tooltip: 'สลับกล้อง',
          ),
          IconButton(
            onPressed: _manualInput,
            icon: Icon(Icons.keyboard),
            tooltip: 'กรอกด้วยตนเอง',
          ),
        ],
      ),
      body: Column(
        children: [
          // Header
          Container(
            padding: EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.purple[50],
              border: Border(bottom: BorderSide(color: Colors.purple[200]!)),
            ),
            child: Column(
              children: [
                Icon(Icons.qr_code_scanner, size: 48, color: Colors.purple),
                SizedBox(height: 8),
                Text(
                  'สแกน QR Code พนักงาน',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.purple[800],
                  ),
                ),
                Text(
                  'วาง QR Code ภายในกรอบเพื่อสแกน',
                  style: TextStyle(
                    fontSize: 14,
                    color: Colors.purple[600],
                  ),
                ),
                if (_currentLocation != null) ...[
                  SizedBox(height: 8),
                  Text(
                    'ตำแหน่ง: $_currentLocation',
                    style: TextStyle(
                      fontSize: 12,
                      color: Colors.purple[600],
                    ),
                    textAlign: TextAlign.center,
                  ),
                ],
              ],
            ),
          ),
          
          // Scanner
          Expanded(
            child: _buildScanner(),
          ),
          
          // Scanned Result
          _buildScannedResult(),
        ],
      ),
    );
  }
}