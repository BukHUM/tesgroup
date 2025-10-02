import 'package:flutter/material.dart';
import 'empscan.controller.dart';
import 'empscan.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';
import 'scanQrEmp.dart';

class EmpScan extends StatefulWidget {
  final dynamic parameters;
  final Key? key;
  
  EmpScan({this.key, required this.parameters}) : super(key: key);

  @override
  _EmpScanState createState() => _EmpScanState();
}

class _EmpScanState extends State<EmpScan> {
  List<EmpScanModel> _empScans = [];
  bool _isLoading = false;
  String _searchQuery = '';
  String? _currentLocation;
  String _selectedDepartment = 'all';
  String _selectedStatus = 'all';

  @override
  void initState() {
    super.initState();
    _loadEmpScans();
    _getCurrentLocation();
  }

  Future<void> _loadEmpScans() async {
    setState(() {
      _isLoading = true;
    });

    try {
      var empScans = await EmpScanController.getEmpScans();
      setState(() {
        _empScans = empScans;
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

  List<EmpScanModel> get _filteredEmpScans {
    var filtered = _empScans;

    // Filter by search query
    if (_searchQuery.isNotEmpty) {
      filtered = filtered.where((empScan) {
        return empScan.empname?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               empScan.empcode?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               empScan.department?.toLowerCase().contains(_searchQuery.toLowerCase()) == true;
      }).toList();
    }

    // Filter by department
    if (_selectedDepartment != 'all') {
      filtered = filtered.where((empScan) => empScan.department == _selectedDepartment).toList();
    }

    // Filter by status
    if (_selectedStatus != 'all') {
      filtered = filtered.where((empScan) => empScan.status == _selectedStatus).toList();
    }

    return filtered;
  }

  void _navigateToScanQr() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => ScanQrEmp(
          parameters: widget.parameters,
        ),
      ),
    ).then((result) {
      if (result != null) {
        _loadEmpScans();
      }
    });
  }

  Widget _buildSearchBar() {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: 'ค้นหาพนักงาน...',
          prefixIcon: Icon(Icons.search),
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          filled: true,
          fillColor: Colors.grey[50],
          suffixIcon: _searchQuery.isNotEmpty
              ? IconButton(
                  onPressed: () {
                    setState(() {
                      _searchQuery = '';
                    });
                  },
                  icon: Icon(Icons.clear),
                )
              : null,
        ),
        onChanged: (value) {
          setState(() {
            _searchQuery = value;
          });
        },
      ),
    );
  }

  Widget _buildFilterSection() {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        children: [
          Expanded(
            child: DropdownButtonFormField<String>(
              initialValue: _selectedDepartment,
              decoration: InputDecoration(
                labelText: 'แผนก',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: [
                DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                DropdownMenuItem(value: 'IT', child: Text('IT')),
                DropdownMenuItem(value: 'HR', child: Text('HR')),
                DropdownMenuItem(value: 'Finance', child: Text('Finance')),
                DropdownMenuItem(value: 'Operations', child: Text('Operations')),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedDepartment = value ?? 'all';
                });
              },
            ),
          ),
          SizedBox(width: 16),
          Expanded(
            child: DropdownButtonFormField<String>(
              initialValue: _selectedStatus,
              decoration: InputDecoration(
                labelText: 'สถานะ',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: [
                DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                DropdownMenuItem(value: 'scanned', child: Text('สแกนแล้ว')),
                DropdownMenuItem(value: 'pending', child: Text('รอดำเนินการ')),
                DropdownMenuItem(value: 'completed', child: Text('เสร็จสิ้น')),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedStatus = value ?? 'all';
                });
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmpScanList() {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูลการสแกนพนักงาน...'),
          ],
        ),
      );
    }

    if (_filteredEmpScans.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.qr_code_scanner, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              _searchQuery.isEmpty ? 'ไม่มีข้อมูลการสแกนพนักงาน' : 'ไม่พบข้อมูลที่ค้นหา',
              style: TextStyle(fontSize: 16, color: Colors.grey),
            ),
            if (_searchQuery.isNotEmpty) ...[
              SizedBox(height: 8),
              ElevatedButton(
                onPressed: () {
                  setState(() {
                    _searchQuery = '';
                  });
                },
                child: Text('ล้างการค้นหา'),
              ),
            ],
          ],
        ),
      );
    }

    return ListView.builder(
      itemCount: _filteredEmpScans.length,
      itemBuilder: (context, index) {
        final empScan = _filteredEmpScans[index];
        return Card(
          margin: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: Colors.purple[100],
              child: Icon(Icons.person, color: Colors.purple),
            ),
            title: Text(
              empScan.fullName,
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('รหัส: ${empScan.displayEmpcode}'),
                if (empScan.department != null)
                  Text('แผนก: ${empScan.displayDepartment}'),
                if (empScan.position != null)
                  Text('ตำแหน่ง: ${empScan.displayPosition}'),
                Text('วันที่สแกน: ${empScan.formattedScandate}'),
                if (empScan.location != null)
                  Text('ตำแหน่ง: ${empScan.displayLocation}'),
              ],
            ),
            trailing: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.arrow_forward_ios, size: 16),
                if (empScan.status != null)
                  Container(
                    padding: EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(
                      color: empScan.status == 'scanned' ? Colors.green : 
                             empScan.status == 'pending' ? Colors.orange : Colors.blue,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      empScan.status == 'scanned' ? 'สแกนแล้ว' :
                      empScan.status == 'pending' ? 'รอดำเนินการ' : 'เสร็จสิ้น',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 10,
                      ),
                    ),
                  ),
              ],
            ),
            onTap: () {
              // Handle emp scan tap
              Services.showToast('คลิกที่รายการ: ${empScan.fullName}');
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
        title: Text('สแกนพนักงาน'),
        backgroundColor: Colors.purple,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadEmpScans,
            icon: Icon(Icons.refresh),
            tooltip: 'รีเฟรช',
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
                  'การสแกนพนักงาน',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.purple[800],
                  ),
                ),
                Text(
                  'จัดการข้อมูลการสแกนพนักงานในระบบ',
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
          
          // Search Bar
          _buildSearchBar(),
          
          // Filter Section
          _buildFilterSection(),
          
          // Emp Scan List
          Expanded(
            child: _buildEmpScanList(),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: _navigateToScanQr,
        child: Icon(Icons.qr_code_scanner),
        backgroundColor: Colors.purple,
        foregroundColor: Colors.white,
        tooltip: 'สแกน QR Code',
      ),
    );
  }
}