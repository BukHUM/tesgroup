import 'package:flutter/material.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';
import 'change.controller.dart';
import 'change.model.dart';
import 'change.component.dart';

class Change extends StatefulWidget {
  final dynamic parameters;
  final Key? key;
  
  Change({this.key, required this.parameters}) : super(key: key);

  @override
  _ChangeState createState() => _ChangeState();
}

class _ChangeState extends State<Change> {
  List<TankChangeModel> _tankChanges = [];
  List<Map<String, dynamic>> _factories = [];
  bool _isLoading = false;
  String? _currentLocation;
  String _searchQuery = '';
  String _selectedStatus = '';
  String _selectedFactoryId = '';

  // Form controllers
  final _qrController = TextEditingController();
  final _tankWeightController = TextEditingController();
  final _qtyScanController = TextEditingController();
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
    _qrController.dispose();
    _tankWeightController.dispose();
    _qtyScanController.dispose();
    _locationController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() {
      _isLoading = true;
    });

    try {
      final tankChanges = await ChangeController.getTankChanges();
      setState(() {
        _tankChanges = tankChanges;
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

  List<TankChangeModel> get _filteredTankChanges {
    List<TankChangeModel> filtered = _tankChanges;

    if (_searchQuery.isNotEmpty) {
      filtered = filtered.where((change) {
        return change.displayQr.toLowerCase().contains(_searchQuery.toLowerCase()) ||
               change.displayFactoryName.toLowerCase().contains(_searchQuery.toLowerCase()) ||
               change.displayChangeType.toLowerCase().contains(_searchQuery.toLowerCase());
      }).toList();
    }

    if (_selectedStatus.isNotEmpty) {
      filtered = filtered.where((change) => change.status == _selectedStatus).toList();
    }

    if (_selectedFactoryId.isNotEmpty) {
      filtered = filtered.where((change) => change.factoryId == _selectedFactoryId).toList();
    }

    return filtered;
  }

  Future<void> _createTankChange() async {
    // Validate form
    final errors = ChangeController.validateTankChangeData(
      qr: _qrController.text,
      tankWeight: _tankWeightController.text,
      qtyScan: _qtyScanController.text,
      factoryId: _selectedFactoryId,
    );

    if (errors.isNotEmpty) {
      Services.showErrorToast(errors.values.first);
      return;
    }

    setState(() {
      _isLoading = true;
    });

    try {
      final result = await ChangeController.createTankChange(
        qr: _qrController.text,
        tankWeight: _tankWeightController.text,
        qtyScan: _qtyScanController.text,
        factoryId: _selectedFactoryId,
        location: _locationController.text,
        notes: _notesController.text,
      );

      if (result['success']) {
        Services.showSuccessToast('สร้างข้อมูลการเปลี่ยนถังสำเร็จ');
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
    _qrController.clear();
    _tankWeightController.clear();
    _qtyScanController.clear();
    _locationController.clear();
    _notesController.clear();
    setState(() {
      _selectedFactoryId = '';
    });
  }

  void _showTankChangeDetails(TankChangeModel tankChange) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('รายละเอียดการเปลี่ยนถัง'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('QR Code: ${tankChange.displayQr}'),
            SizedBox(height: 8),
            Text('น้ำหนักถัง: ${tankChange.displayTankWeight} กก.'),
            SizedBox(height: 8),
            Text('จำนวนการสแกน: ${tankChange.displayQtyScan}'),
            SizedBox(height: 8),
            Text('น้ำหนักรวม: ${tankChange.totalWeight.toStringAsFixed(2)} กก.'),
            SizedBox(height: 8),
            Text('โรงงาน: ${tankChange.displayFactoryName}'),
            SizedBox(height: 8),
            Text('สถานะ: ${tankChange.displayStatus}'),
            if (tankChange.location != null) ...[
              SizedBox(height: 8),
              Text('ตำแหน่ง: ${tankChange.displayLocation}'),
            ],
            if (tankChange.notes != null) ...[
              SizedBox(height: 8),
              Text('หมายเหตุ: ${tankChange.notes}'),
            ],
            SizedBox(height: 8),
            Text('วันที่: ${tankChange.displayChangeDate}'),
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
        title: Text('การเปลี่ยนถัง'),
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
                  ChangeComponent.buildHeader(
                    currentLocation: _currentLocation,
                  ),
                  
                  SizedBox(height: 20),
                  
                  // Tank Change Form
                  ChangeComponent.buildTankChangeForm(
                    qrController: _qrController,
                    tankWeightController: _tankWeightController,
                    qtyScanController: _qtyScanController,
                    locationController: _locationController,
                    notesController: _notesController,
                    factories: _factories,
                    selectedFactoryId: _selectedFactoryId,
                    onFactoryChanged: (value) {
                      setState(() {
                        _selectedFactoryId = value ?? '';
                      });
                    },
                    onSubmit: _createTankChange,
                    onClear: _clearForm,
                    isLoading: _isLoading,
                  ),
                  
                  SizedBox(height: 20),
                  
                  // Search and Filter
                  ChangeComponent.buildSearchAndFilter(
                    searchQuery: _searchQuery,
                    selectedStatus: _selectedStatus,
                    selectedFactoryId: _selectedFactoryId,
                    onSearchChanged: (value) {
                      setState(() {
                        _searchQuery = value;
                      });
                    },
                    onStatusChanged: (value) {
                      setState(() {
                        _selectedStatus = value ?? '';
                      });
                    },
                    onFactoryChanged: (value) {
                      setState(() {
                        _selectedFactoryId = value ?? '';
                      });
                    },
                  ),
                  
                  SizedBox(height: 16),
                  
                  // Tank Changes List
                  ChangeComponent.buildTankChangesList(
                    tankChanges: _filteredTankChanges,
                    onTap: _showTankChangeDetails,
                    onRefresh: _loadData,
                  ),
                ],
              ),
            ),
    );
  }
}