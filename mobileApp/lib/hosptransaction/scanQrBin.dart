import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../utils/services.dart';
import '../utils/app_colors.dart';
import '../utils/app_typography.dart';

class ScanQrBin extends StatefulWidget {
  final dynamic parameters;
  final Key? key;
  
  ScanQrBin({this.key, required this.parameters}) : super(key: key);

  @override
  _ScanQrBinState createState() => _ScanQrBinState();
}

class _ScanQrBinState extends State<ScanQrBin> {
  MobileScannerController cameraController = MobileScannerController();
  bool _isScanning = true;
  String? _scannedCode;
  bool _isProcessing = false;

  @override
  void initState() {
    super.initState();
    _startScanning();
  }

  void _startScanning() {
    setState(() {
      _isScanning = true;
      _scannedCode = null;
    });
  }

  void _stopScanning() {
    setState(() {
      _isScanning = false;
    });
  }

  void _onDetect(BarcodeCapture capture) {
    if (_isProcessing) return;
    
    final List<Barcode> barcodes = capture.barcodes;
    if (barcodes.isNotEmpty) {
      final String? code = barcodes.first.rawValue;
      if (code != null && code.isNotEmpty) {
        setState(() {
          _isProcessing = true;
          _scannedCode = code;
        });
        
        _processScannedCode(code);
      }
    }
  }

  Future<void> _processScannedCode(String code) async {
    try {
      // Simulate processing delay
      await Future.delayed(Duration(seconds: 1));
      
      // Show success message
      Services.showSuccessToast('สแกน QR Code สำเร็จ: $code');
      
      // Return the scanned code to the previous screen
      Navigator.pop(context, code);
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการประมวลผล: ${e.toString()}');
      setState(() {
        _isProcessing = false;
        _scannedCode = null;
      });
    }
  }

  void _toggleFlash() {
    cameraController.toggleTorch();
  }

  void _switchCamera() {
    cameraController.switchCamera();
  }

  @override
  void dispose() {
    cameraController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(
          'สแกน QR Code',
          style: AppTypography.titleLarge.copyWith(color: Colors.white),
        ),
        backgroundColor: AppColors.warning,
        foregroundColor: Colors.white,
        elevation: 2,
        shadowColor: AppColors.shadow,
        actions: [
          IconButton(
            onPressed: _toggleFlash,
            icon: Icon(Icons.flash_on),
            color: Colors.white,
            tooltip: 'เปิด/ปิดแฟลช',
          ),
          IconButton(
            onPressed: _switchCamera,
            icon: Icon(Icons.camera_front),
            color: Colors.white,
            tooltip: 'เปลี่ยนกล้อง',
          ),
        ],
      ),
      body: Stack(
        children: [
          // Camera view
          if (_isScanning)
            MobileScanner(
              controller: cameraController,
              onDetect: _onDetect,
            ),
          
          // Overlay
          if (_isScanning)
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
                        border: Border.all(
                          color: Colors.white,
                          width: 2,
                        ),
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
                                  top: BorderSide(color: AppColors.warning, width: 4),
                                  left: BorderSide(color: AppColors.warning, width: 4),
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
                                  top: BorderSide(color: AppColors.warning, width: 4),
                                  right: BorderSide(color: AppColors.warning, width: 4),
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
                                  bottom: BorderSide(color: AppColors.warning, width: 4),
                                  left: BorderSide(color: AppColors.warning, width: 4),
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
                                  bottom: BorderSide(color: AppColors.warning, width: 4),
                                  right: BorderSide(color: AppColors.warning, width: 4),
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
                    bottom: 100,
                    left: 0,
                    right: 0,
                    child: Container(
                      padding: EdgeInsets.all(16),
                      child: Column(
                        children: [
                          Text(
                            'วาง QR Code ภายในกรอบ',
                            style: AppTypography.titleMedium.copyWith(
                              color: Colors.white,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          SizedBox(height: 8),
                          Text(
                            'ระบบจะสแกนอัตโนมัติ',
                            style: AppTypography.bodyMedium.copyWith(
                              color: Colors.white.withOpacity(0.8),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          
          // Processing overlay
          if (_isProcessing)
            Container(
              color: Colors.black.withValues(alpha: 0.8),
              child: Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    CircularProgressIndicator(
                      valueColor: AlwaysStoppedAnimation<Color>(AppColors.warning),
                    ),
                    SizedBox(height: 16),
                    Text(
                      'กำลังประมวลผล...',
                      style: AppTypography.titleMedium.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    if (_scannedCode != null) ...[
                      SizedBox(height: 8),
                      Text(
                        'QR Code: $_scannedCode',
                        style: AppTypography.bodyMedium.copyWith(
                          color: Colors.white.withOpacity(0.8),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
        ],
      ),
      bottomNavigationBar: Container(
        padding: EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.only(
            topLeft: Radius.circular(16),
            topRight: Radius.circular(16),
          ),
          boxShadow: [
            BoxShadow(
              color: AppColors.shadow,
              blurRadius: 8,
              offset: Offset(0, -2),
            ),
          ],
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceEvenly,
          children: [
            Expanded(
              child: ElevatedButton.icon(
                onPressed: _isScanning ? _stopScanning : _startScanning,
                icon: Icon(_isScanning ? Icons.stop : Icons.play_arrow),
                label: Text(
                  _isScanning ? 'หยุดสแกน' : 'เริ่มสแกน',
                  style: AppTypography.buttonText,
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: _isScanning ? AppColors.error : AppColors.success,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  padding: EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  elevation: 2,
                  shadowColor: AppColors.shadow,
                ),
              ),
            ),
            SizedBox(width: 12),
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () => Navigator.pop(context),
                icon: Icon(Icons.close),
                label: Text(
                  'ปิด',
                  style: AppTypography.buttonText.copyWith(color: AppColors.textSecondary),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppColors.textSecondary,
                  side: BorderSide(color: AppColors.border),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  padding: EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}