import 'package:flutter/material.dart';
import 'factory.controller.dart';
import 'factory.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';
import 'factorydtl/factorydtl.page.dart';

class FactoryPage extends StatefulWidget {
  @override
  _FactoryPageState createState() => _FactoryPageState();
}

class _FactoryPageState extends State<FactoryPage> {
  List<FactoryModel> _factories = [];
  bool _isLoading = false;
  String _searchQuery = '';
  String? _currentLocation;
  String _selectedZone = 'all';
  String _selectedStatus = 'all';

  @override
  void initState() {
    super.initState();
    _loadFactories();
    _getCurrentLocation();
  }

  Future<void> _loadFactories() async {
    setState(() {
      _isLoading = true;
    });

    try {
      var factories = await FactoryController.getFactories();
      setState(() {
        _factories = factories;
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

  List<FactoryModel> get _filteredFactories {
    var filtered = _factories;

    // Filter by search query
    if (_searchQuery.isNotEmpty) {
      filtered = filtered.where((factory) {
        return factory.factoryName?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               factory.factoryCode?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               factory.address?.toLowerCase().contains(_searchQuery.toLowerCase()) == true;
      }).toList();
    }

    // Filter by zone
    if (_selectedZone != 'all') {
      filtered = filtered.where((factory) => factory.zoneid == _selectedZone).toList();
    }

    // Filter by status
    if (_selectedStatus != 'all') {
      filtered = filtered.where((factory) => factory.status == _selectedStatus).toList();
    }

    return filtered;
  }

  void _navigateToFactoryDetail(FactoryModel factory) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => FactoryDTLPage(
          parameters: {'factoryId': factory.id},
          resultTransectionEMP: null,
        ),
      ),
    );
  }

  Widget _buildSearchBar() {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: 'ค้นหาโรงงาน...',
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
              initialValue: _selectedZone,
              decoration: InputDecoration(
                labelText: 'โซน',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: [
                DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                DropdownMenuItem(value: 'ZONE001', child: Text('โซน 1')),
                DropdownMenuItem(value: 'ZONE002', child: Text('โซน 2')),
                DropdownMenuItem(value: 'ZONE003', child: Text('โซน 3')),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedZone = value ?? 'all';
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
                DropdownMenuItem(value: 'active', child: Text('ใช้งาน')),
                DropdownMenuItem(value: 'inactive', child: Text('ไม่ใช้งาน')),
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

  Widget _buildFactoryList() {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูลโรงงาน...'),
          ],
        ),
      );
    }

    if (_filteredFactories.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.factory, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              _searchQuery.isEmpty ? 'ไม่มีข้อมูลโรงงาน' : 'ไม่พบโรงงานที่ค้นหา',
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
      itemCount: _filteredFactories.length,
      itemBuilder: (context, index) {
        final factory = _filteredFactories[index];
        return Card(
          margin: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: Colors.orange[100],
              child: Icon(Icons.factory, color: Colors.orange),
            ),
            title: Text(
              factory.displayFactoryName,
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('รหัส: ${factory.displayFactoryCode}'),
                if (factory.address != null)
                  Text('ที่อยู่: ${factory.displayAddress}'),
                if (factory.contactPerson != null)
                  Text('ผู้ติดต่อ: ${factory.displayContactPerson}'),
                if (factory.zoneid != null)
                  Text('โซน: ${factory.displayZoneId}'),
              ],
            ),
            trailing: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.arrow_forward_ios, size: 16),
                if (factory.status != null)
                  Container(
                    padding: EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(
                      color: factory.status == 'active' ? Colors.green : Colors.red,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      factory.status == 'active' ? 'ใช้งาน' : 'ไม่ใช้งาน',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 10,
                      ),
                    ),
                  ),
              ],
            ),
            onTap: () => _navigateToFactoryDetail(factory),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('โรงงาน'),
        backgroundColor: Colors.orange,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadFactories,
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
              color: Colors.orange[50],
              border: Border(bottom: BorderSide(color: Colors.orange[200]!)),
            ),
            child: Column(
              children: [
                Icon(Icons.factory, size: 48, color: Colors.orange),
                SizedBox(height: 8),
                Text(
                  'รายการโรงงาน',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.orange[800],
                  ),
                ),
                Text(
                  'จัดการข้อมูลโรงงานในระบบ',
                  style: TextStyle(
                    fontSize: 14,
                    color: Colors.orange[600],
                  ),
                ),
                if (_currentLocation != null) ...[
                  SizedBox(height: 8),
                  Text(
                    'ตำแหน่ง: $_currentLocation',
                    style: TextStyle(
                      fontSize: 12,
                      color: Colors.orange[600],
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
          
          // Factory List
          Expanded(
            child: _buildFactoryList(),
          ),
        ],
      ),
    );
  }
}