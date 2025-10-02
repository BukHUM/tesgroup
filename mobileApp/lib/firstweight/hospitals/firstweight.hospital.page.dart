import 'package:flutter/material.dart';
import 'firstweight.hospital.controller.dart';
import 'firstweight.hospital.model.dart';
import '../../utils/services.dart';
import '../../utils/geolocate.services.dart';

class FirstWeightHospitalPage extends StatefulWidget {
  final Key? key;
  final String zoneid;
  
  FirstWeightHospitalPage({this.key, required this.zoneid}) : super(key: key);

  @override
  _FirstWeightHospitalPageState createState() => _FirstWeightHospitalPageState();
}

class _FirstWeightHospitalPageState extends State<FirstWeightHospitalPage> {
  List<FirstWeightHospitalModel> _hospitals = [];
  bool _isLoading = false;
  String _searchQuery = '';
  String? _currentLocation;

  @override
  void initState() {
    super.initState();
    _loadHospitals();
    _getCurrentLocation();
  }

  Future<void> _loadHospitals() async {
    setState(() {
      _isLoading = true;
    });

    try {
      var hospitals = await FirstWeightHospitalController.getHospitals(widget.zoneid);
      setState(() {
        _hospitals = hospitals;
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

  List<FirstWeightHospitalModel> get _filteredHospitals {
    if (_searchQuery.isEmpty) return _hospitals;
    
    return _hospitals.where((hospital) {
      return hospital.hospitalname?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
             hospital.onsitename?.toLowerCase().contains(_searchQuery.toLowerCase()) == true;
    }).toList();
  }

  void _selectHospital(FirstWeightHospitalModel hospital) {
    Navigator.pop(context, hospital);
  }

  Widget _buildSearchBar() {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: 'ค้นหาโรงพยาบาล...',
          prefixIcon: Icon(Icons.search),
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          filled: true,
          fillColor: Colors.grey[50],
        ),
        onChanged: (value) {
          setState(() {
            _searchQuery = value;
          });
        },
      ),
    );
  }

  Widget _buildHospitalList() {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูลโรงพยาบาล...'),
          ],
        ),
      );
    }

    if (_filteredHospitals.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.local_hospital, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              _searchQuery.isEmpty ? 'ไม่มีข้อมูลโรงพยาบาล' : 'ไม่พบโรงพยาบาลที่ค้นหา',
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
      itemCount: _filteredHospitals.length,
      itemBuilder: (context, index) {
        final hospital = _filteredHospitals[index];
        return Card(
          margin: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: Colors.blue[100],
              child: Icon(Icons.local_hospital, color: Colors.blue),
            ),
            title: Text(
              hospital.hospitalname ?? 'ไม่ระบุชื่อโรงพยาบาล',
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (hospital.onsitename != null)
                  Text('สถานที่: ${hospital.onsitename}'),
                if (hospital.zoneid != null)
                  Text('โซน: ${hospital.zoneid}'),
              ],
            ),
            trailing: Icon(Icons.arrow_forward_ios),
            onTap: () => _selectHospital(hospital),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('เลือกโรงพยาบาล'),
        backgroundColor: Colors.blue,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadHospitals,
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
              color: Colors.blue[50],
              border: Border(bottom: BorderSide(color: Colors.blue[200]!)),
            ),
            child: Column(
              children: [
                Icon(Icons.local_hospital, size: 48, color: Colors.blue),
                SizedBox(height: 8),
                Text(
                  'เลือกโรงพยาบาล',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.blue[800],
                  ),
                ),
                Text(
                  'โซน: ${widget.zoneid}',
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
          
          // Search Bar
          _buildSearchBar(),
          
          // Hospital List
          Expanded(
            child: _buildHospitalList(),
          ),
        ],
      ),
    );
  }
}