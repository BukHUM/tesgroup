import 'package:flutter/material.dart';
import '../utils/services.dart' hide MapDataLocalCheckIN;
import '../utils/geolocate.services.dart';
import 'checkinprepare.controller.dart';
import 'checkinprepare.model.dart';
import 'checkinprepare.component.dart';

class CheckInPreparePage extends StatefulWidget {
  @override
  _CheckInPreparePageState createState() => _CheckInPreparePageState();
}

class _CheckInPreparePageState extends State<CheckInPreparePage> {
  List<MapDataLocalCheckIN> _checkIns = [];
  List<SelectFactory> _factories = [];
  List<TankChangeServiceModel> _tankChangeServices = [];
  bool _isLoading = false;
  String? _currentLocation;
  String _searchQuery = '';
  String _selectedFactoryId = '';
  String _selectedServiceId = '';

  // Form controllers
  final _fullnameController = TextEditingController();
  final _locationController = TextEditingController();
  final _notesController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadData();
    _getCurrentLocation();
  }

  @override
  void dispose() {
    _fullnameController.dispose();
    _locationController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() {
      _isLoading = true;
    });

    try {
      final futures = await Future.wait([
        CheckInPrepareController.getCheckInData(),
        CheckInPrepareController.getFactories(),
        CheckInPrepareController.getTankChangeServices(),
      ]);

      setState(() {
        _checkIns = futures[0] as List<MapDataLocalCheckIN>;
        _factories = futures[1] as List<SelectFactory>;
        _tankChangeServices = futures[2] as List<TankChangeServiceModel>;
        _isLoading = false;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
      });
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดข้อมูล: ${e.toString()}');
    }
  }

  Future<void> _getCurrentLocation() async {
    try {
      final location = await GeoLocateServices.getCurrentPosition();
      if (location != null) {
        setState(() {
          _currentLocation = '${location.latitude}, ${location.longitude}';
        });
        _locationController.text = _currentLocation!;
      }
    } catch (e) {
      print('Error getting location: $e');
    }
  }

  List<MapDataLocalCheckIN> get _filteredCheckIns {
    if (_searchQuery.isEmpty) return _checkIns;
    
    return _checkIns.where((checkIn) {
      return checkIn.displayFullname.toLowerCase().contains(_searchQuery.toLowerCase()) ||
             checkIn.displayCheckin.toLowerCase().contains(_searchQuery.toLowerCase()) ||
             checkIn.displayLocation.toLowerCase().contains(_searchQuery.toLowerCase());
    }).toList();
  }

  Future<void> _submitCheckIn() async {
    // Validate form
    final errors = CheckInPrepareController.validateCheckInData(
      fullname: _fullnameController.text,
      factoryId: _selectedFactoryId,
      location: _locationController.text,
    );

    if (errors.isNotEmpty) {
      Services.showErrorToast(errors.values.first);
      return;
    }

    setState(() {
      _isLoading = true;
    });

    try {
      final result = await CheckInPrepareController.submitCheckIn(
        fullname: _fullnameController.text,
        factoryId: _selectedFactoryId,
        location: _locationController.text,
        notes: _notesController.text,
      );

      if (result['success']) {
        Services.showSuccessToast('บันทึกข้อมูล Check In สำเร็จ');
        _clearForm();
        _loadData();
      } else {
        Services.showErrorToast(result['message']);
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
    } finally {
      setState(() {
        _isLoading = false;
      });
    }
  }

  void _clearForm() {
    _fullnameController.clear();
    _locationController.clear();
    _notesController.clear();
    setState(() {
      _selectedFactoryId = '';
      _selectedServiceId = '';
    });
  }

  void _showCheckInDetails(MapDataLocalCheckIN checkIn) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('รายละเอียด Check In'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('ชื่อ: ${checkIn.displayFullname}'),
            SizedBox(height: 8),
            Text('Check In: ${checkIn.displayCheckin}'),
            SizedBox(height: 8),
            Text('ตำแหน่ง: ${checkIn.displayLocation}'),
            if (checkIn.notes != null) ...[
              SizedBox(height: 8),
              Text('หมายเหตุ: ${checkIn.notes}'),
            ],
            SizedBox(height: 8),
            Text('เวลา: ${checkIn.displayCheckinTime}'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('ปิด'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Check In Prepare'),
        backgroundColor: Colors.blue[600],
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadData,
            icon: Icon(Icons.refresh),
          ),
        ],
      ),
      body: _isLoading
          ? Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Header with location
                  CheckInPrepareComponent.buildHeader(
                    currentLocation: _currentLocation,
                  ),
                  
                  SizedBox(height: 20),
                  
                  // Check In Form
                  CheckInPrepareComponent.buildCheckInForm(
                    fullnameController: _fullnameController,
                    locationController: _locationController,
                    notesController: _notesController,
                    factories: _factories,
                    tankChangeServices: _tankChangeServices,
                    selectedFactoryId: _selectedFactoryId,
                    selectedServiceId: _selectedServiceId,
                    onFactoryChanged: (value) {
                      setState(() {
                        _selectedFactoryId = value ?? '';
                      });
                    },
                    onServiceChanged: (value) {
                      setState(() {
                        _selectedServiceId = value ?? '';
                      });
                    },
                    onSubmit: _submitCheckIn,
                    onClear: _clearForm,
                    isLoading: _isLoading,
                  ),
                  
                  SizedBox(height: 20),
                  
                  // Search Bar
                  CheckInPrepareComponent.buildSearchBar(
                    searchQuery: _searchQuery,
                    onChanged: (value) {
                      setState(() {
                        _searchQuery = value;
                      });
                    },
                  ),
                  
                  SizedBox(height: 16),
                  
                  // Check In List
                  CheckInPrepareComponent.buildCheckInList(
                    checkIns: _filteredCheckIns,
                    onTap: _showCheckInDetails,
                    onRefresh: _loadData,
                  ),
                ],
              ),
            ),
    );
  }
}