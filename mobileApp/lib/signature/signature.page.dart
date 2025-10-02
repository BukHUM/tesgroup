import 'package:flutter/material.dart';
import 'package:signature/signature.dart';
import 'dart:typed_data';
import '../utils/services.dart';

class SignaturePage extends StatefulWidget {
  final dynamic parameters;
  final dynamic resultTransectionEMP;
  final String? signatureType;
  
  SignaturePage({
    Key? key, 
    this.parameters, 
    this.resultTransectionEMP, 
    required this.signatureType
  }) : super(key: key);

  @override
  _SignaturePageState createState() => _SignaturePageState();
}

class _SignaturePageState extends State<SignaturePage> {
  final SignatureController _controller = SignatureController(
    penStrokeWidth: 2,
    penColor: Colors.black,
    exportBackgroundColor: Colors.white,
  );

  bool _isLoading = false;
  String? _signatureData;

  @override
  void initState() {
    super.initState();
    _controller.addListener(() {
      setState(() {});
    });
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _clearSignature() async {
    _controller.clear();
    setState(() {
      _signatureData = null;
    });
  }

  Future<void> _saveSignature() async {
    if (_controller.isEmpty) {
      Services.showErrorToast('กรุณาลงลายเซ็นก่อน');
      return;
    }

    setState(() {
      _isLoading = true;
    });

    try {
      final Uint8List? data = await _controller.toPngBytes();
      if (data != null) {
        // Convert to base64 for storage/transmission
        final String base64Signature = 'data:image/png;base64,${data.toString()}';
        
        setState(() {
          _signatureData = base64Signature;
        });

        // Send signature to API if transaction_id is available
        if (widget.parameters != null && widget.parameters['transaction_id'] != null) {
          await _sendSignatureToAPI(base64Signature);
        } else {
          Services.showSuccessToast('บันทึกลายเซ็นสำเร็จ');
        }
        
        // Return signature data to previous screen
        Navigator.pop(context, {
          'signature': base64Signature,
          'signatureType': widget.signatureType,
          'parameters': widget.parameters,
          'resultTransectionEMP': widget.resultTransectionEMP,
        });
      } else {
        Services.showErrorToast('ไม่สามารถสร้างลายเซ็นได้');
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
    } finally {
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _sendSignatureToAPI(String signatureData) async {
    try {
      final signatureData = {
        'transaction_id': widget.parameters['transaction_id'],
        'sign_image': _signatureData,
        'sign_name': widget.parameters['sign_name'] ?? 'Mobile Signature',
        'latitude': widget.parameters['latitude'] ?? '',
        'longitude': widget.parameters['longitude'] ?? '',
        'chk_address': widget.parameters['chk_address'] ?? '',
      };

      final response = await Services.postData(signatureData, endpoint: '/mobiletransaction/saveSignature');
      
      if (Services.isSuccess(response)) {
        final responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          Services.showSuccessToast('บันทึกลายเซ็นและอัปเดตสถานะสำเร็จ');
        } else {
          Services.showErrorToast(responseData['message'] ?? 'บันทึกลายเซ็นไม่สำเร็จ');
        }
      } else {
        Services.showErrorToast('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการส่งลายเซ็น: ${e.toString()}');
    }
  }

  Widget _buildSignaturePad() {
    return Container(
      height: 300,
      decoration: BoxDecoration(
        border: Border.all(color: Colors.grey[300]!),
        borderRadius: BorderRadius.circular(8),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: Signature(
          controller: _controller,
          backgroundColor: Colors.white,
        ),
      ),
    );
  }

  Widget _buildActionButtons() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceEvenly,
      children: [
        Expanded(
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 8),
            child: OutlinedButton.icon(
              onPressed: _isLoading ? null : _clearSignature,
              icon: Icon(Icons.clear),
              label: Text('ลบ'),
              style: OutlinedButton.styleFrom(
                foregroundColor: Colors.red,
                side: BorderSide(color: Colors.red),
              ),
            ),
          ),
        ),
        Expanded(
          child: Padding(
            padding: EdgeInsets.symmetric(horizontal: 8),
            child: ElevatedButton.icon(
              onPressed: _isLoading ? null : _saveSignature,
              icon: _isLoading 
                  ? SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                      ),
                    )
                  : Icon(Icons.save),
              label: Text(_isLoading ? 'กำลังบันทึก...' : 'บันทึก'),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.green,
                foregroundColor: Colors.white,
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildSignaturePreview() {
    if (_signatureData == null) return SizedBox.shrink();
    
    return Container(
      margin: EdgeInsets.only(top: 16),
      padding: EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.grey[100],
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey[300]!),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'ตัวอย่างลายเซ็น:',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
            ),
          ),
          SizedBox(height: 8),
          Container(
            height: 100,
            width: double.infinity,
            decoration: BoxDecoration(
              border: Border.all(color: Colors.grey[300]!),
              borderRadius: BorderRadius.circular(4),
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(4),
              child: Image.memory(
                _controller.toPngBytes() as Uint8List,
                fit: BoxFit.contain,
                errorBuilder: (context, error, stackTrace) {
                  return Center(
                    child: Text('ไม่สามารถแสดงตัวอย่างได้'),
                  );
                },
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('ลายเซ็นดิจิทัล'),
        backgroundColor: Colors.green,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _isLoading ? null : _clearSignature,
            icon: Icon(Icons.clear),
            tooltip: 'ลบลายเซ็น',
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
                color: Colors.green[50],
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.green[200]!),
              ),
              child: Column(
                children: [
                  Icon(
                    Icons.edit,
                    size: 48,
                    color: Colors.green,
                  ),
                  SizedBox(height: 8),
                  Text(
                    'กรุณาลงลายเซ็นในช่องด้านล่าง',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: Colors.green[800],
                    ),
                  ),
                  SizedBox(height: 4),
                  Text(
                    'ประเภท: ${widget.signatureType ?? 'ไม่ระบุ'}',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.green[600],
                    ),
                  ),
                ],
              ),
            ),
            
            SizedBox(height: 24),
            
            // Signature Pad
            Text(
              'ลายเซ็น:',
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
              ),
            ),
            SizedBox(height: 8),
            _buildSignaturePad(),
            
            SizedBox(height: 16),
            
            // Action Buttons
            _buildActionButtons(),
            
            // Signature Preview
            _buildSignaturePreview(),
            
            SizedBox(height: 24),
            
            // Instructions
            Container(
              padding: EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.blue[50],
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.blue[200]!),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(Icons.info, color: Colors.blue[600]),
                      SizedBox(width: 8),
                      Text(
                        'คำแนะนำ',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                          color: Colors.blue[800],
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: 8),
                  Text(
                    '• ใช้ปลายนิ้วหรือปากกาสไตลัสในการลงลายเซ็น\n'
                    '• กดปุ่ม "ลบ" เพื่อลบลายเซ็นและเริ่มใหม่\n'
                    '• กดปุ่ม "บันทึก" เพื่อบันทึกลายเซ็น\n'
                    '• ลายเซ็นจะถูกบันทึกเป็นรูปภาพดิจิทัล',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.blue[700],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}