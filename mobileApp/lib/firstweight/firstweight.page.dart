import 'package:flutter/material.dart';
import 'firstweight.controller.dart';
import 'firstweight.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';
import 'hospitals/firstweight.hospital.page.dart';

class FirstWeightPage extends StatefulWidget {
  final Key? key;
  final String zoneid;
  
  FirstWeightPage({this.key, required this.zoneid}) : super(key: key);

  @override
  _FirstWeightPageState createState() => _FirstWeightPageState();
}

class _FirstWeightPageState extends State<FirstWeightPage> {
  final _formKey = GlobalKey<FormState>();
  final _qrCodeController = TextEditingController();
  final _tankWeightController = TextEditingController();
  
  List<FirstWeightModel> _firstWeights = [];
  bool _isLoading = false;
  bool _isSubmitting = false;
  String? _currentLocation;

  @override
  void initState() {
    super.initState();
    _loadFirstWeights();
    _getCurrentLocation();
  }

  @override
  void dispose() {
    _qrCodeController.dispose();
    _tankWeightController.dispose();
    super.dispose();
  }

  Future<void> _loadFirstWeights() async {
    setState(() {
      _isLoading = true;
    });

    try {
      var firstWeights = await FirstWeightController.getFirstWeights(widget.zoneid);
      setState(() {
        _firstWeights = firstWeights;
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

  Future<void> _submitFirstWeight() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      var result = await FirstWeightController.submitFirstWeight(
        zoneid: widget.zoneid,
        qrcode: _qrCodeController.text.trim(),
        tankweight: _tankWeightController.text.trim(),
        location: _currentLocation,
      );

      if (result['success']) {
        Services.showSuccessToast('บันทึกน้ำหนักแรกสำเร็จ');
        _clearForm();
        await _loadFirstWeights();
      } else {
        Services.showErrorToast(result['message']);
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
    } finally {
      setState(() {
        _isSubmitting = false;
      });
    }
  }

  void _clearForm() {
    _qrCodeController.clear();
    _tankWeightController.clear();
  }

  void _navigateToHospitals() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => FirstWeightHospitalPage(
          zoneid: widget.zoneid,
        ),
      ),
    );
  }

  Widget _buildQrCodeField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'QR Code',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          controller: _qrCodeController,
          decoration: InputDecoration(
            hintText: 'กรุณากรอก QR Code',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.qr_code),
            suffixIcon: IconButton(
              onPressed: () {
                // TODO: Implement QR scanner
                Services.showToast('ฟีเจอร์สแกน QR Code กำลังพัฒนา');
              },
              icon: Icon(Icons.qr_code_scanner),
              tooltip: 'สแกน QR Code',
            ),
          ),
          onChanged: (value) {
            // Handle QR code input change
          },
          validator: (value) {
            if (value == null || value.trim().isEmpty) {
              return 'กรุณากรอก QR Code';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildTankWeightField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'น้ำหนักถัง (กก.)',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          controller: _tankWeightController,
          keyboardType: TextInputType.number,
          decoration: InputDecoration(
            hintText: 'กรุณากรอกน้ำหนักถัง',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.scale),
            suffixText: 'กก.',
          ),
          validator: (value) {
            if (value == null || value.trim().isEmpty) {
              return 'กรุณากรอกน้ำหนักถัง';
            }
            if (double.tryParse(value) == null) {
              return 'กรุณากรอกตัวเลขที่ถูกต้อง';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildFirstWeightList() {
    if (_firstWeights.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.inbox, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text('ไม่มีข้อมูลน้ำหนักแรก'),
          ],
        ),
      );
    }

    return ListView.builder(
      shrinkWrap: true,
      physics: NeverScrollableScrollPhysics(),
      itemCount: _firstWeights.length,
      itemBuilder: (context, index) {
        final firstWeight = _firstWeights[index];
        return Card(
          margin: EdgeInsets.symmetric(vertical: 4),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: Colors.blue[100],
              child: Icon(Icons.scale, color: Colors.blue),
            ),
            title: Text('QR Code: ${firstWeight.qrcode ?? 'N/A'}'),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('น้ำหนัก: ${firstWeight.tankweight ?? 'N/A'} กก.'),
                Text('วันที่: ${firstWeight.createdate ?? 'N/A'}'),
              ],
            ),
            trailing: Icon(Icons.arrow_forward_ios),
            onTap: () {
              // Handle first weight tap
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
        title: Text('น้ำหนักแรก'),
        backgroundColor: Colors.blue,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _navigateToHospitals,
            icon: Icon(Icons.local_hospital),
            tooltip: 'โรงพยาบาล',
          ),
        ],
      ),
      body: _isLoading
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  CircularProgressIndicator(),
                  SizedBox(height: 16),
                  Text('กำลังโหลดข้อมูล...'),
                ],
              ),
            )
          : SingleChildScrollView(
              padding: EdgeInsets.all(16),
              child: Form(
                key: _formKey,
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
                          Icon(Icons.scale, size: 48, color: Colors.blue),
                          SizedBox(height: 8),
                          Text(
                            'น้ำหนักแรก',
                            style: TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.bold,
                              color: Colors.blue[800],
                            ),
                          ),
                          Text(
                            'บันทึกน้ำหนักถังครั้งแรก',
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
                            ),
                          ],
                        ],
                      ),
                    ),
                    
                    SizedBox(height: 24),
                    
                    // QR Code Field
                    _buildQrCodeField(),
                    
                    SizedBox(height: 16),
                    
                    // Tank Weight Field
                    _buildTankWeightField(),
                    
                    SizedBox(height: 32),
                    
                    // Action Buttons
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _isSubmitting ? null : _clearForm,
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
                            onPressed: _isSubmitting ? null : _submitFirstWeight,
                            icon: _isSubmitting
                                ? SizedBox(
                                    width: 20,
                                    height: 20,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                    ),
                                  )
                                : Icon(Icons.save),
                            label: Text(_isSubmitting ? 'กำลังบันทึก...' : 'บันทึก'),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: Colors.blue,
                              foregroundColor: Colors.white,
                            ),
                          ),
                        ),
                      ],
                    ),
                    
                    SizedBox(height: 24),
                    
                    // First Weight List
                    Text(
                      'รายการน้ำหนักแรก',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    ),
                    SizedBox(height: 16),
                    _buildFirstWeightList(),
                  ],
                ),
              ),
            ),
    );
  }
}