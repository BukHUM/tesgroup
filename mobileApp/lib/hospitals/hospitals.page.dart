import 'package:flutter/material.dart';
import 'hospitals.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';
import '../change/change.page.dart';
import '../empscan/empscan.page.dart';
import '../utils/app_colors.dart';
import '../utils/app_typography.dart';

class HospitalsPage extends StatefulWidget {
  @override
  _HospitalsState createState() => _HospitalsState();
}

class _HospitalsState extends State<HospitalsPage> {
  List<HospitalsModel> _hospitals = [];
  List<HospitalsModel> _filteredHospitals = [];
  bool _isLoading = false;
  String _searchQuery = '';
  String? _currentLocation;
  String? _selectedSortBy;
  
  final TextEditingController _searchController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadHospitals();
    _getCurrentLocation();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadHospitals() async {
    setState(() {
      _isLoading = true;
    });

    try {
      // ใช้ API เดียวกับเวอร์ชั่นเก่า
      var response = await Services.postData({"id": ""}, endpoint: '/mobiletransaction/hos');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (Services.isApiSuccess(responseData)) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _hospitals = data.map((item) => HospitalsModel.fromJson(item)).toList();
            _filteredHospitals = _hospitals;
          });
        } else {
          Services.showErrorToast('ไม่สามารถโหลดข้อมูลได้: ${responseData['message'] ?? 'Unknown error'}');
        }
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดรายการเก็บขน: ${e.toString()}');
    } finally {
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

  void _filterHospitals(String query) {
    setState(() {
      _searchQuery = query;
      if (query.isEmpty) {
        _filteredHospitals = _hospitals;
      } else {
        _filteredHospitals = _hospitals.where((hospital) {
          return hospital.hospitalname?.toLowerCase().contains(query.toLowerCase()) == true ||
                 hospital.factoryname?.toLowerCase().contains(query.toLowerCase()) == true ||
                 hospital.orderno?.toLowerCase().contains(query.toLowerCase()) == true ||
                 hospital.refno?.toLowerCase().contains(query.toLowerCase()) == true;
        }).toList();
      }
    });
  }

  void _sortHospitals(String? sortBy) {
    setState(() {
      _selectedSortBy = sortBy;
      if (sortBy == null) return;

      switch (sortBy) {
        case 'name':
          _filteredHospitals.sort((a, b) => 
            (a.hospitalname ?? '').compareTo(b.hospitalname ?? ''));
          break;
        case 'date':
          _filteredHospitals.sort((a, b) => 
            (b.docdate ?? '').compareTo(a.docdate ?? ''));
          break;
        case 'order':
          _filteredHospitals.sort((a, b) => 
            (b.orderno ?? '').compareTo(a.orderno ?? ''));
          break;
        case 'factory':
          _filteredHospitals.sort((a, b) => 
            (a.factoryname ?? '').compareTo(b.factoryname ?? ''));
          break;
      }
    });
  }

  void _clearSearch() {
    _searchController.clear();
    _filterHospitals('');
  }

  Widget _buildSearchBar() {
    return Container(
      margin: EdgeInsets.all(16),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: AppColors.shadow.withOpacity(0.1),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: TextField(
        controller: _searchController,
        style: AppTypography.bodyMedium,
        decoration: InputDecoration(
          hintText: 'ค้นหารายการเก็บขน...',
          hintStyle: AppTypography.inputHint,
          prefixIcon: Icon(
            Icons.search_rounded,
            color: AppColors.textSecondary,
          ),
          suffixIcon: _searchQuery.isNotEmpty
              ? IconButton(
                  onPressed: _clearSearch,
                  icon: Icon(
                    Icons.clear_rounded,
                    color: AppColors.textSecondary,
                  ),
                )
              : null,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.border),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.border),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.primary600, width: 2),
          ),
          filled: true,
          fillColor: AppColors.surfaceVariant,
        ),
        onChanged: _filterHospitals,
      ),
    );
  }

  Widget _buildSortDropdown() {
    return Container(
      margin: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: AppColors.shadow.withOpacity(0.1),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: DropdownButtonFormField<String>(
        initialValue: _selectedSortBy,
        style: AppTypography.bodyMedium,
        decoration: InputDecoration(
          labelText: 'เรียงตาม',
          labelStyle: AppTypography.inputLabel,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.border),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.border),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.primary600, width: 2),
          ),
          filled: true,
          fillColor: AppColors.surfaceVariant,
        ),
        items: [
          DropdownMenuItem(value: null, child: Text('ไม่เรียง', style: AppTypography.bodyMedium)),
          DropdownMenuItem(value: 'name', child: Text('ชื่อโรงพยาบาล', style: AppTypography.bodyMedium)),
          DropdownMenuItem(value: 'date', child: Text('วันที่', style: AppTypography.bodyMedium)),
          DropdownMenuItem(value: 'order', child: Text('หมายเลขคำสั่ง', style: AppTypography.bodyMedium)),
          DropdownMenuItem(value: 'factory', child: Text('โรงงาน', style: AppTypography.bodyMedium)),
        ],
        onChanged: _sortHospitals,
      ),
    );
  }

  Widget _buildHospitalCard(HospitalsModel hospital) {
    return Container(
      margin: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        color: AppColors.surface,
        boxShadow: [
          BoxShadow(
            color: AppColors.shadow.withOpacity(0.1),
            blurRadius: 12,
            offset: Offset(0, 4),
          ),
        ],
      ),
      child: ExpansionTile(
        tilePadding: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        childrenPadding: EdgeInsets.fromLTRB(16, 0, 16, 16),
        leading: Container(
          width: 48,
          height: 48,
          decoration: BoxDecoration(
            gradient: AppColors.primaryGradient,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Icon(
            Icons.local_hospital_rounded,
            color: Colors.white,
            size: 24,
          ),
        ),
        title: Text(
          hospital.hospitalname ?? 'ไม่ระบุ',
          style: AppTypography.titleMedium.copyWith(
            color: AppColors.textPrimary,
            fontWeight: FontWeight.w600,
          ),
        ),
        subtitle: Padding(
          padding: EdgeInsets.only(top: 4),
          child: Text(
            'วันที่: ${hospital.docdate ?? ''}   #${hospital.orderno ?? ''}    Ref.${hospital.refno ?? ''}',
            style: AppTypography.bodySmall.copyWith(
              color: AppColors.textSecondary,
            ),
          ),
        ),
        children: [
          Container(
            padding: EdgeInsets.symmetric(vertical: 8),
            child: Row(
              children: [
                // ปุ่มแผนที่
                Expanded(
                  child: Container(
                    height: 80,
                    margin: EdgeInsets.only(right: 8),
                    child: ElevatedButton.icon(
                      onPressed: () => _openInMaps(hospital.hosptlat ?? '0', hospital.hostlong ?? '0'),
                      icon: Icon(Icons.map_rounded, color: Colors.white, size: 20),
                      label: Text(
                        'แผนที่',
                        style: AppTypography.buttonText.copyWith(color: Colors.white),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.success,
                        elevation: 4,
                        shadowColor: AppColors.shadow.withOpacity(0.3),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ),
                ),
                
                // ปุ่มนำถังลง
                Expanded(
                  child: Container(
                    height: 80,
                    margin: EdgeInsets.symmetric(horizontal: 4),
                    child: ElevatedButton.icon(
                      onPressed: () => _navigateToChange(hospital),
                      icon: Icon(Icons.inventory_2_rounded, color: Colors.white, size: 20),
                      label: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            'นำถังลง',
                            style: AppTypography.buttonText.copyWith(color: Colors.white),
                          ),
                          Text(
                            '${hospital.tankhos ?? '0'}/${hospital.qty ?? '0'} ถัง',
                            style: AppTypography.caption.copyWith(color: Colors.white),
                          ),
                        ],
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.warning,
                        elevation: 4,
                        shadowColor: AppColors.shadow.withOpacity(0.3),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ),
                ),
                
                // ปุ่มเก็บขน
                Expanded(
                  child: Container(
                    height: 80,
                    margin: EdgeInsets.only(left: 8),
                    child: ElevatedButton.icon(
                      onPressed: () => _navigateToEmpScan(hospital),
                      icon: Icon(Icons.local_shipping_rounded, color: Colors.white, size: 20),
                      label: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            'เก็บขน',
                            style: AppTypography.buttonText.copyWith(color: Colors.white),
                          ),
                          Text(
                            '${_formatWeight(hospital.sumwg ?? '0')} กก',
                            style: AppTypography.caption.copyWith(color: Colors.white),
                          ),
                        ],
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primary600,
                        elevation: 4,
                        shadowColor: AppColors.shadow.withOpacity(0.3),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }


  void _openInMaps(String lat, String lng) {
    // This would typically open the device's map app
    Services.showToast('เปิดแผนที่: $lat, $lng');
  }

  void _navigateToChange(HospitalsModel hospital) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => Change(
          parameters: hospital.toJson(),
        ),
      ),
    );
  }

  void _navigateToEmpScan(HospitalsModel hospital) {
    // ตรวจสอบว่าลงถังครบแล้วหรือไม่
    bool tanksCompleted = _checkTanksCompleted(hospital);
    
    if (!tanksCompleted) {
      Services.showErrorToast('ลงถังไม่ครบ!!! โปรดลงถังให้ครบก่อนเก็บขน (${hospital.tankhos ?? '0'}/${hospital.qty ?? '0'} ถัง)');
      return;
    }

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => EmpScan(
          parameters: hospital.toJson(),
        ),
      ),
    );
  }

  bool _checkTanksCompleted(HospitalsModel hospital) {
    // ตรวจสอบว่าลงถังครบแล้วหรือไม่ (เหมือนเวอร์ชั่นเก่า)
    int tankhos = int.tryParse(hospital.tankhos ?? '0') ?? 0;
    int qty = int.tryParse(hospital.qty ?? '0') ?? 0;
    return tankhos >= qty;
  }

  String _formatWeight(String weight) {
    // จัดรูปแบบน้ำหนักให้มีทศนิยม 2 ตำแหน่ง
    double w = double.tryParse(weight) ?? 0.0;
    return w.toStringAsFixed(2);
  }

  Widget _buildEmptyState() {
    return Center(
      child: Container(
        padding: EdgeInsets.all(32),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [
            BoxShadow(
              color: AppColors.shadow.withOpacity(0.1),
              blurRadius: 12,
              offset: Offset(0, 4),
            ),
          ],
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: AppColors.primaryGradient.withOpacity(0.1),
                borderRadius: BorderRadius.circular(50),
              ),
              child: Icon(
                Icons.local_hospital_rounded,
                size: 64,
                color: AppColors.textSecondary,
              ),
            ),
            SizedBox(height: 24),
            Text(
              _searchQuery.isEmpty ? 'ไม่มีรายการเก็บขน' : 'ไม่พบผลการค้นหา',
              style: AppTypography.headlineSmall.copyWith(
                color: AppColors.textPrimary,
                fontWeight: FontWeight.w600,
              ),
              textAlign: TextAlign.center,
            ),
            if (_searchQuery.isNotEmpty) ...[
              SizedBox(height: 12),
              Text(
                'ลองค้นหาด้วยคำอื่น',
                style: AppTypography.bodyMedium.copyWith(
                  color: AppColors.textSecondary,
                ),
                textAlign: TextAlign.center,
              ),
            ],
            SizedBox(height: 24),
            ElevatedButton.icon(
              onPressed: _loadHospitals,
              icon: Icon(Icons.refresh_rounded),
              label: Text('รีเฟรช'),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.primary600,
                foregroundColor: Colors.white,
                elevation: 4,
                shadowColor: AppColors.shadow.withOpacity(0.3),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(
          'รายการเก็บขน',
          style: AppTypography.titleLarge.copyWith(color: Colors.white),
        ),
        backgroundColor: AppColors.primary600,
        foregroundColor: Colors.white,
        elevation: 0,
        actions: [
          IconButton(
            onPressed: _loadHospitals,
            icon: Icon(Icons.refresh_rounded),
            tooltip: 'รีเฟรช',
            color: Colors.white,
          ),
        ],
      ),
      body: Column(
        children: [
          // Search Bar
          _buildSearchBar(),
          
          // Sort Dropdown
          _buildSortDropdown(),
          
          // Location Info
          if (_currentLocation != null)
            Container(
              width: double.infinity,
              margin: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              padding: EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: AppColors.primaryGradient.withOpacity(0.1),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.primary100),
              ),
              child: Row(
                children: [
                  Container(
                    padding: EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: AppColors.primary600,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      Icons.location_on_rounded,
                      color: Colors.white,
                      size: 16,
                    ),
                  ),
                  SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'ตำแหน่งปัจจุบัน: $_currentLocation',
                      style: AppTypography.bodySmall.copyWith(
                        color: AppColors.primary700,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          
          // Content
          Expanded(
            child: _isLoading
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Container(
                          padding: EdgeInsets.all(20),
                          decoration: BoxDecoration(
                            color: AppColors.surface,
                            borderRadius: BorderRadius.circular(16),
                            boxShadow: [
                              BoxShadow(
                                color: AppColors.shadow.withOpacity(0.1),
                                blurRadius: 12,
                                offset: Offset(0, 4),
                              ),
                            ],
                          ),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              CircularProgressIndicator(
                                valueColor: AlwaysStoppedAnimation<Color>(AppColors.primary600),
                                strokeWidth: 3,
                              ),
                              SizedBox(height: 16),
                              Text(
                                'กำลังโหลดรายการเก็บขน...',
                                style: AppTypography.bodyLarge.copyWith(
                                  color: AppColors.textPrimary,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  )
                : _filteredHospitals.isEmpty
                    ? _buildEmptyState()
                    : RefreshIndicator(
                        onRefresh: _loadHospitals,
                        child: ListView.builder(
                          itemCount: _filteredHospitals.length,
                          itemBuilder: (context, index) {
                            return _buildHospitalCard(_filteredHospitals[index]);
                          },
                        ),
                      ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: _loadHospitals,
        backgroundColor: AppColors.primary600,
        foregroundColor: Colors.white,
        elevation: 6,
        child: Icon(Icons.refresh_rounded),
        tooltip: 'รีเฟรชข้อมูล',
      ),
    );
  }
}