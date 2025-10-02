import 'package:flutter/material.dart';
import '../factory.controller.dart';
import '../factory.model.dart';
import '../../utils/services.dart';
import '../../utils/geolocate.services.dart';

class FactoryDTLPage extends StatefulWidget {
  final dynamic parameters;
  final dynamic resultTransectionEMP;
  final Key? key;
  
  FactoryDTLPage({this.key, required this.parameters, required this.resultTransectionEMP}) : super(key: key);

  @override
  _FactoryDTLPageState createState() => _FactoryDTLPageState();
}

class _FactoryDTLPageState extends State<FactoryDTLPage> {
  FactoryModel? _factory;
  bool _isLoading = false;
  String? _currentLocation;
  String? _factoryId;

  @override
  void initState() {
    super.initState();
    _factoryId = widget.parameters?['factoryId'];
    if (_factoryId != null) {
      _loadFactoryDetail();
    }
    _getCurrentLocation();
  }

  Future<void> _loadFactoryDetail() async {
    if (_factoryId == null) return;

    setState(() {
      _isLoading = true;
    });

    try {
      var factory = await FactoryController.getFactoryById(_factoryId!);
      setState(() {
        _factory = factory;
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

  void _openInMaps() {
    if (_factory?.hasCoordinates == true) {
      // TODO: Implement map opening functionality
      Services.showToast('เปิดแผนที่สำหรับ ${_factory!.displayFactoryName}');
    } else {
      Services.showWarningToast('โรงงานนี้ไม่มีข้อมูลพิกัด');
    }
  }

  Widget _buildFactoryInfo() {
    if (_factory == null) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.error_outline, size: 64, color: Colors.red),
            SizedBox(height: 16),
            Text('ไม่พบข้อมูลโรงงาน'),
            SizedBox(height: 16),
            ElevatedButton(
              onPressed: () => Navigator.pop(context),
              child: Text('กลับ'),
            ),
          ],
        ),
      );
    }

    return SingleChildScrollView(
      padding: EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header Card
          Card(
            child: Padding(
              padding: EdgeInsets.all(16),
              child: Column(
                children: [
                  Icon(Icons.factory, size: 64, color: Colors.orange),
                  SizedBox(height: 16),
                  Text(
                    _factory!.displayFactoryName,
                    style: TextStyle(
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                    ),
                    textAlign: TextAlign.center,
                  ),
                  SizedBox(height: 8),
                  Text(
                    'รหัส: ${_factory!.displayFactoryCode}',
                    style: TextStyle(
                      fontSize: 16,
                      color: Colors.grey[600],
                    ),
                  ),
                  if (_factory!.status != null) ...[
                    SizedBox(height: 8),
                    Container(
                      padding: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                      decoration: BoxDecoration(
                        color: _factory!.status == 'active' ? Colors.green : Colors.red,
                        borderRadius: BorderRadius.circular(16),
                      ),
                      child: Text(
                        _factory!.status == 'active' ? 'ใช้งาน' : 'ไม่ใช้งาน',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),

          SizedBox(height: 16),

          // Contact Information
          Card(
            child: Padding(
              padding: EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'ข้อมูลการติดต่อ',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  SizedBox(height: 16),
                  _buildInfoRow(Icons.location_on, 'ที่อยู่', _factory!.displayAddress),
                  _buildInfoRow(Icons.person, 'ผู้ติดต่อ', _factory!.displayContactPerson),
                  _buildInfoRow(Icons.phone, 'เบอร์โทร', _factory!.displayPhone),
                  _buildInfoRow(Icons.email, 'อีเมล', _factory!.displayEmail),
                  _buildInfoRow(Icons.place, 'โซน', _factory!.displayZoneId),
                ],
              ),
            ),
          ),

          SizedBox(height: 16),

          // Location Information
          if (_factory!.hasCoordinates) ...[
            Card(
              child: Padding(
                padding: EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'ข้อมูลตำแหน่ง',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    SizedBox(height: 16),
                    _buildInfoRow(Icons.my_location, 'ละติจูด', _factory!.latitude),
                    _buildInfoRow(Icons.my_location, 'ลองจิจูด', _factory!.longitude),
                    SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: _openInMaps,
                        icon: Icon(Icons.map),
                        label: Text('เปิดในแผนที่'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.blue,
                          foregroundColor: Colors.white,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            SizedBox(height: 16),
          ],

          // Description
          if (_factory!.description != null) ...[
            Card(
              child: Padding(
                padding: EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'คำอธิบาย',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    SizedBox(height: 8),
                    Text(_factory!.displayDescription),
                  ],
                ),
              ),
            ),
            SizedBox(height: 16),
          ],

          // System Information
          Card(
            child: Padding(
              padding: EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'ข้อมูลระบบ',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  SizedBox(height: 16),
                  _buildInfoRow(Icons.calendar_today, 'วันที่สร้าง', _factory!.formattedCreateDate),
                  _buildInfoRow(Icons.update, 'วันที่อัปเดต', _factory!.formattedUpdateDate),
                  if (_currentLocation != null) ...[
                    SizedBox(height: 8),
                    _buildInfoRow(Icons.my_location, 'ตำแหน่งปัจจุบัน', _currentLocation!),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoRow(IconData icon, String label, String? value) {
    return Padding(
      padding: EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 20, color: Colors.grey[600]),
          SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontWeight: FontWeight.bold,
                    color: Colors.grey[700],
                  ),
                ),
                Text(
                  value ?? 'ไม่ระบุ',
                  style: TextStyle(
                    color: Colors.grey[600],
                  ),
                ),
              ],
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
        title: Text('รายละเอียดโรงงาน'),
        backgroundColor: Colors.orange,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadFactoryDetail,
            icon: Icon(Icons.refresh),
            tooltip: 'รีเฟรช',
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
                  Text('กำลังโหลดข้อมูลโรงงาน...'),
                ],
              ),
            )
          : _buildFactoryInfo(),
    );
  }
}