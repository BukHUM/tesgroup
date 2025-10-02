import 'package:flutter/material.dart';
import 'damage.controller.dart';
import 'damage.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';
import 'captuebins/capture.page.dart';

class DamagePage extends StatefulWidget {
  @override
  _DamagePageState createState() => _DamagePageState();
}

class _DamagePageState extends State<DamagePage> {
  List<DamageModel> _damages = [];
  bool _isLoading = false;
  String _searchQuery = '';
  String? _currentLocation;
  String _selectedDamageType = 'all';
  String _selectedDamageLevel = 'all';
  String _selectedStatus = 'all';

  @override
  void initState() {
    super.initState();
    _loadDamages();
    _getCurrentLocation();
  }

  Future<void> _loadDamages() async {
    setState(() {
      _isLoading = true;
    });

    try {
      var damages = await DamageController.getDamages();
      setState(() {
        _damages = damages;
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

  List<DamageModel> get _filteredDamages {
    var filtered = _damages;

    if (_searchQuery.isNotEmpty) {
      filtered = filtered.where((damage) {
        return damage.qrcode?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               damage.damageDescription?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               damage.location?.toLowerCase().contains(_searchQuery.toLowerCase()) == true;
      }).toList();
    }

    if (_selectedDamageType != 'all') {
      filtered = filtered.where((damage) => damage.damageType == _selectedDamageType).toList();
    }

    if (_selectedDamageLevel != 'all') {
      filtered = filtered.where((damage) => damage.damageLevel == _selectedDamageLevel).toList();
    }

    if (_selectedStatus != 'all') {
      filtered = filtered.where((damage) => damage.status == _selectedStatus).toList();
    }

    return filtered;
  }

  void _navigateToCapture(String qrcode) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => CaptureBinPage(qrid: qrcode),
      ),
    );
  }

  void _showDamageDetails(DamageModel damage) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('รายละเอียดความเสียหาย'),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text('QR Code: ${damage.displayQrcode}'),
              SizedBox(height: 8),
              Text('ประเภท: ${damage.displayDamageType}'),
              SizedBox(height: 8),
              Text('ระดับ: ${damage.displayDamageLevel}'),
              SizedBox(height: 8),
              Text('สถานะ: ${damage.displayStatus}'),
              SizedBox(height: 8),
              Text('คำอธิบาย: ${damage.displayDamageDescription}'),
              if (damage.location != null) ...[
                SizedBox(height: 8),
                Text('ตำแหน่ง: ${damage.displayLocation}'),
              ],
              if (damage.notes != null) ...[
                SizedBox(height: 8),
                Text('หมายเหตุ: ${damage.displayNotes}'),
              ],
              SizedBox(height: 8),
              Text('วันที่รายงาน: ${damage.formattedReportedDate}'),
              if (damage.fixedDate != null) ...[
                SizedBox(height: 8),
                Text('วันที่แก้ไข: ${damage.formattedFixedDate}'),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('ปิด'),
          ),
          if (!damage.isFixed) ...[
            TextButton(
              onPressed: () {
                Navigator.pop(context);
                _fixDamage(damage);
              },
              child: Text('แก้ไข'),
            ),
          ],
        ],
      ),
    );
  }

  Future<void> _fixDamage(DamageModel damage) async {
    try {
      var result = await DamageController.fixDamage(
        id: damage.id ?? '',
        fixedBy: 'Current User', // TODO: Get from user data
        notes: 'แก้ไขโดยระบบ',
      );
      
      if (result['success']) {
        Services.showSuccessToast('แก้ไขความเสียหายสำเร็จ');
        await _loadDamages();
      } else {
        Services.showErrorToast(result['message']);
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
    }
  }

  Widget _buildSearchBar() {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: 'ค้นหาความเสียหาย...',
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
              initialValue: _selectedDamageType,
              decoration: InputDecoration(
                labelText: 'ประเภท',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: [
                DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                DropdownMenuItem(value: 'crack', child: Text('ร้าว')),
                DropdownMenuItem(value: 'dent', child: Text('บุบ')),
                DropdownMenuItem(value: 'rust', child: Text('สนิม')),
                DropdownMenuItem(value: 'leak', child: Text('รั่ว')),
                DropdownMenuItem(value: 'other', child: Text('อื่นๆ')),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedDamageType = value ?? 'all';
                });
              },
            ),
          ),
          SizedBox(width: 8),
          Expanded(
            child: DropdownButtonFormField<String>(
              initialValue: _selectedDamageLevel,
              decoration: InputDecoration(
                labelText: 'ระดับ',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: [
                DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                DropdownMenuItem(value: 'low', child: Text('ต่ำ')),
                DropdownMenuItem(value: 'medium', child: Text('ปานกลาง')),
                DropdownMenuItem(value: 'high', child: Text('สูง')),
                DropdownMenuItem(value: 'critical', child: Text('วิกฤต')),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedDamageLevel = value ?? 'all';
                });
              },
            ),
          ),
          SizedBox(width: 8),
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
                DropdownMenuItem(value: 'reported', child: Text('รายงานแล้ว')),
                DropdownMenuItem(value: 'pending', child: Text('รอดำเนินการ')),
                DropdownMenuItem(value: 'fixed', child: Text('แก้ไขแล้ว')),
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

  Widget _buildDamageList() {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูลความเสียหาย...'),
          ],
        ),
      );
    }

    if (_filteredDamages.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.warning, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              _searchQuery.isEmpty ? 'ไม่มีข้อมูลความเสียหาย' : 'ไม่พบความเสียหายที่ค้นหา',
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
      itemCount: _filteredDamages.length,
      itemBuilder: (context, index) {
        final damage = _filteredDamages[index];
        return Card(
          margin: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: _getDamageLevelColor(damage.damageLevel),
              child: Icon(Icons.warning, color: Colors.white),
            ),
            title: Text(
              'QR Code: ${damage.displayQrcode}',
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('ประเภท: ${damage.displayDamageType}'),
                Text('ระดับ: ${damage.displayDamageLevel}'),
                Text('สถานะ: ${damage.displayStatus}'),
                Text('วันที่รายงาน: ${damage.formattedReportedDate}'),
                if (damage.location != null)
                  Text('ตำแหน่ง: ${damage.displayLocation}'),
              ],
            ),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                IconButton(
                  onPressed: () => _navigateToCapture(damage.qrcode ?? ''),
                  icon: Icon(Icons.camera_alt),
                  tooltip: 'ถ่ายรูป',
                ),
                Icon(Icons.arrow_forward_ios, size: 16),
              ],
            ),
            onTap: () => _showDamageDetails(damage),
          ),
        );
      },
    );
  }

  Color _getDamageLevelColor(String? level) {
    switch (level?.toLowerCase()) {
      case 'low':
        return Colors.green;
      case 'medium':
        return Colors.orange;
      case 'high':
        return Colors.red;
      case 'critical':
        return Colors.purple;
      default:
        return Colors.grey;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('ความเสียหาย'),
        backgroundColor: Colors.red,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadDamages,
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
              color: Colors.red[50],
              border: Border(bottom: BorderSide(color: Colors.red[200]!)),
            ),
            child: Column(
              children: [
                Icon(Icons.warning, size: 48, color: Colors.red),
                SizedBox(height: 8),
                Text(
                  'ความเสียหาย',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.red[800],
                  ),
                ),
                Text(
                  'จัดการความเสียหายในระบบ',
                  style: TextStyle(
                    fontSize: 14,
                    color: Colors.red[600],
                  ),
                ),
                if (_currentLocation != null) ...[
                  SizedBox(height: 8),
                  Text(
                    'ตำแหน่ง: $_currentLocation',
                    style: TextStyle(
                      fontSize: 12,
                      color: Colors.red[600],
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
          
          // Damage List
          Expanded(
            child: _buildDamageList(),
          ),
        ],
      ),
    );
  }
}