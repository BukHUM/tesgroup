import 'package:flutter/material.dart';
import 'signature.page.dart';
import 'signature.service.dart';

class SignatureExample extends StatefulWidget {
  @override
  _SignatureExampleState createState() => _SignatureExampleState();
}

class _SignatureExampleState extends State<SignatureExample> {
  String? _signatureData;
  String? _signatureType;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Signature Example'),
        backgroundColor: Colors.green,
        foregroundColor: Colors.white,
      ),
      body: Padding(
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
                  Icon(Icons.edit, size: 48, color: Colors.blue),
                  SizedBox(height: 8),
                  Text(
                    'Signature Example',
                    style: TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.bold,
                      color: Colors.blue[800],
                    ),
                  ),
                  Text(
                    'ทดสอบการใช้งานลายเซ็นดิจิทัล',
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.blue[600],
                    ),
                  ),
                ],
              ),
            ),
            
            SizedBox(height: 24),
            
            // Signature Type Selection
            Text(
              'เลือกประเภทลายเซ็น:',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: RadioListTile<String>(
                    title: Text('ผู้ส่ง'),
                    value: 'sender',
                    groupValue: _signatureType,
                    onChanged: (value) {
                      setState(() {
                        _signatureType = value;
                      });
                    },
                  ),
                ),
                Expanded(
                  child: RadioListTile<String>(
                    title: Text('ผู้รับ'),
                    value: 'receiver',
                    groupValue: _signatureType,
                    onChanged: (value) {
                      setState(() {
                        _signatureType = value;
                      });
                    },
                  ),
                ),
              ],
            ),
            
            SizedBox(height: 16),
            
            // Open Signature Button
            ElevatedButton.icon(
              onPressed: _signatureType != null ? _openSignaturePage : null,
              icon: Icon(Icons.edit),
              label: Text('เปิดหน้าลายเซ็น'),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.green,
                foregroundColor: Colors.white,
                padding: EdgeInsets.symmetric(vertical: 16),
              ),
            ),
            
            SizedBox(height: 24),
            
            // Signature Preview
            if (_signatureData != null) ...[
              Text(
                'ลายเซ็นที่บันทึก:',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
              SizedBox(height: 8),
              Container(
                height: 200,
                decoration: BoxDecoration(
                  border: Border.all(color: Colors.grey[300]!),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: _buildSignaturePreview(),
                ),
              ),
              SizedBox(height: 16),
              
              // Signature Info
              Container(
                padding: EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.grey[100],
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'ข้อมูลลายเซ็น:',
                      style: TextStyle(fontWeight: FontWeight.bold),
                    ),
                    SizedBox(height: 4),
                    ..._buildSignatureInfo(),
                  ],
                ),
              ),
            ],
            
            SizedBox(height: 24),
            
            // Clear Button
            if (_signatureData != null)
              OutlinedButton.icon(
                onPressed: _clearSignature,
                icon: Icon(Icons.clear),
                label: Text('ลบลายเซ็น'),
                style: OutlinedButton.styleFrom(
                  foregroundColor: Colors.red,
                  side: BorderSide(color: Colors.red),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Future<void> _openSignaturePage() async {
    final result = await Navigator.push<Map<String, dynamic>>(
      context,
      MaterialPageRoute(
        builder: (context) => SignaturePage(
          signatureType: _signatureType,
          parameters: {'example': true},
          resultTransectionEMP: null,
        ),
      ),
    );

    if (result != null && result['signature'] != null) {
      setState(() {
        _signatureData = result['signature'];
      });
    }
  }

  void _clearSignature() {
    setState(() {
      _signatureData = null;
    });
  }

  Widget _buildSignaturePreview() {
    if (_signatureData == null) {
      return Center(
        child: Text(
          'ไม่มีลายเซ็น',
          style: TextStyle(color: Colors.grey),
        ),
      );
    }

    try {
      final bytes = SignatureService.base64ToBytes(_signatureData!);
      if (bytes != null) {
        return Image.memory(
          bytes,
          fit: BoxFit.contain,
          errorBuilder: (context, error, stackTrace) {
            return Center(
              child: Text(
                'ไม่สามารถแสดงลายเซ็นได้',
                style: TextStyle(color: Colors.red),
              ),
            );
          },
        );
      }
    } catch (e) {
      print('Error displaying signature: $e');
    }

    return Center(
      child: Text(
        'ลายเซ็นไม่ถูกต้อง',
        style: TextStyle(color: Colors.red),
      ),
    );
  }

  List<Widget> _buildSignatureInfo() {
    if (_signatureData == null) return [];

    final info = SignatureService.getSignatureInfo(_signatureData);
    return [
      Text('สถานะ: ${info['isValid'] ? 'ถูกต้อง' : 'ไม่ถูกต้อง'}'),
      Text('ขนาด: ${info['size']} bytes'),
      Text('รูปแบบ: ${info['format']}'),
      if (info['base64Length'] != null)
        Text('ความยาว Base64: ${info['base64Length']} ตัวอักษร'),
    ];
  }
}
