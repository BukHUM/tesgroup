import 'package:flutter/material.dart';
import 'hosptransaction.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';
import '../utils/app_colors.dart';
import '../utils/app_typography.dart';
import 'hosptransactionenterdata.page.dart';
import 'scanQrBin.dart';

class HospTransaction extends StatefulWidget {
  final dynamic parameters;
  final dynamic resultTransactionEMP;
  final String signatureType;
  
  HospTransaction({Key? key, required this.parameters, this.resultTransactionEMP, required this.signatureType}) : super(key: key);

  @override
  _HospTransactionState createState() => _HospTransactionState();
}

class _HospTransactionState extends State<HospTransaction> {
  final _formKey = GlobalKey<FormState>();
  
  // Form fields
  String? _selectedWasteType;
  String? _selectedTank;
  String? _qrCode;
  String? _tankWeight;
  String? _wasteWeight;
  String? _tankWasteWeight;
  String? _moveTo;
  String? _tankCar;
  
  // Data lists
  List<Map<String, dynamic>> _wasteTypes = [];
  List<Map<String, dynamic>> _tanks = [];
  List<HospTransactionModel> _transactions = [];
  
  bool _isLoading = false;
  bool _isSubmitting = false;
  String? _currentLocation;

  @override
  void initState() {
    super.initState();
    _loadInitialData();
  }

  Future<void> _loadInitialData() async {
    setState(() {
      _isLoading = true;
    });

    try {
      await _loadWasteTypes();
      await _loadTanks();
      await _getCurrentLocation();
      await _loadTransactions();
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดข้อมูล: ${e.toString()}');
    } finally {
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _loadWasteTypes() async {
    try {
      var response = await Services.getData('/hosptransaction/waste-types');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _wasteTypes = data.cast<Map<String, dynamic>>();
          });
        }
      }
    } catch (e) {
      print('Error loading waste types: $e');
    }
  }

  Future<void> _loadTanks() async {
    try {
      var response = await Services.getData('/hosptransaction/tanks');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _tanks = data.cast<Map<String, dynamic>>();
          });
        }
      }
    } catch (e) {
      print('Error loading tanks: $e');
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

  Future<void> _loadTransactions() async {
    try {
      var response = await Services.getData('/hosptransaction/transactions');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _transactions = data.map((item) => HospTransactionModel.fromJson(item)).toList();
          });
        }
      }
    } catch (e) {
      print('Error loading transactions: $e');
    }
  }

  Future<void> _submitTransaction() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      var transactionData = {
        'wastetypeid': _selectedWasteType,
        'tankid': _selectedTank,
        'qrcode': _qrCode,
        'tankweight': _tankWeight,
        'wasteweight': _wasteWeight,
        'tankwasteweight': _tankWasteWeight,
        'moveto': _moveTo,
        'tankcar': _tankCar,
        'location': _currentLocation,
        'submit_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(transactionData, endpoint: '/hosptransaction/submit');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          Services.showSuccessToast('บันทึกข้อมูลธุรกรรมโรงพยาบาลสำเร็จ');
          _clearForm();
          await _loadTransactions();
        } else {
          Services.showErrorToast(responseData['message'] ?? 'บันทึกข้อมูลไม่สำเร็จ');
        }
      } else {
        Services.showErrorToast('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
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
    setState(() {
      _selectedWasteType = null;
      _selectedTank = null;
      _qrCode = null;
      _tankWeight = null;
      _wasteWeight = null;
      _tankWasteWeight = null;
      _moveTo = null;
      _tankCar = null;
    });
  }

  void _navigateToEnterData() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => HospTransactionEnterData(
          datas: widget.parameters,
          posGPS: _currentLocation,
          btSevices: null,
        ),
      ),
    );
  }

  void _navigateToScanQrBin() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => ScanQrBin(
          parameters: widget.parameters,
        ),
      ),
    );
  }

  Widget _buildWasteTypeDropdown() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'ประเภทขยะ',
          style: AppTypography.inputLabel,
        ),
        SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: _selectedWasteType,
          decoration: InputDecoration(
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
              borderSide: BorderSide(color: AppColors.borderFocus, width: 2),
            ),
            filled: true,
            fillColor: AppColors.surfaceVariant,
            prefixIcon: Icon(Icons.category, color: AppColors.primary600),
            contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
          ),
          dropdownColor: AppColors.surface,
          items: _wasteTypes.map((item) {
            return DropdownMenuItem<String>(
              value: item['id']?.toString(),
              child: Text(
                item['name']?.toString() ?? 'ไม่ระบุ',
                style: AppTypography.bodyMedium,
              ),
            );
          }).toList(),
          onChanged: (value) {
            setState(() {
              _selectedWasteType = value;
            });
          },
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'กรุณาเลือกประเภทขยะ';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildTankDropdown() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'ถัง',
          style: AppTypography.inputLabel,
        ),
        SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: _selectedTank,
          decoration: InputDecoration(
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
              borderSide: BorderSide(color: AppColors.borderFocus, width: 2),
            ),
            filled: true,
            fillColor: AppColors.surfaceVariant,
            prefixIcon: Icon(Icons.local_drink, color: AppColors.primary600),
            contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
          ),
          dropdownColor: AppColors.surface,
          items: _tanks.map((item) {
            return DropdownMenuItem<String>(
              value: item['id']?.toString(),
              child: Text(
                item['name']?.toString() ?? 'ไม่ระบุ',
                style: AppTypography.bodyMedium,
              ),
            );
          }).toList(),
          onChanged: (value) {
            setState(() {
              _selectedTank = value;
            });
          },
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'กรุณาเลือกถัง';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildQrCodeField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'QR Code',
          style: AppTypography.inputLabel,
        ),
        SizedBox(height: 8),
        TextFormField(
          decoration: InputDecoration(
            hintText: 'กรุณากรอก QR Code',
            hintStyle: AppTypography.inputHint,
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
              borderSide: BorderSide(color: AppColors.borderFocus, width: 2),
            ),
            filled: true,
            fillColor: AppColors.surfaceVariant,
            prefixIcon: Icon(Icons.qr_code, color: AppColors.primary600),
            suffixIcon: Container(
              margin: EdgeInsets.only(right: 8),
              decoration: BoxDecoration(
                color: AppColors.primary600,
                borderRadius: BorderRadius.circular(8),
              ),
              child: IconButton(
                onPressed: _navigateToScanQrBin,
                icon: Icon(Icons.qr_code_scanner, color: Colors.white),
                tooltip: 'สแกน QR Code',
              ),
            ),
            contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
          ),
          onChanged: (value) {
            _qrCode = value;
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

  Widget _buildWeightField(String label, String? value, Function(String) onChanged, String? Function(String?) validator) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: AppTypography.inputLabel,
        ),
        SizedBox(height: 8),
        TextFormField(
          initialValue: value,
          keyboardType: TextInputType.number,
          decoration: InputDecoration(
            hintText: 'กรุณากรอก$label',
            hintStyle: AppTypography.inputHint,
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
              borderSide: BorderSide(color: AppColors.borderFocus, width: 2),
            ),
            filled: true,
            fillColor: AppColors.surfaceVariant,
            prefixIcon: Icon(Icons.scale, color: AppColors.primary600),
            suffixText: 'กก.',
            suffixStyle: AppTypography.bodyMedium.copyWith(color: AppColors.textSecondary),
            contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
          ),
          onChanged: onChanged,
          validator: validator,
        ),
      ],
    );
  }

  Widget _buildTransactionList() {
    if (_transactions.isEmpty) {
      return Container(
        padding: EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppColors.gray100,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Icon(
                Icons.inbox, 
                size: 48, 
                color: AppColors.textTertiary,
              ),
            ),
            SizedBox(height: 16),
            Text(
              'ไม่มีข้อมูลธุรกรรม',
              style: AppTypography.bodyLarge.copyWith(color: AppColors.textSecondary),
            ),
            SizedBox(height: 8),
            Text(
              'เริ่มต้นด้วยการกรอกข้อมูลธุรกรรมใหม่',
              style: AppTypography.bodySmall.copyWith(color: AppColors.textTertiary),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      shrinkWrap: true,
      physics: NeverScrollableScrollPhysics(),
      itemCount: _transactions.length,
      itemBuilder: (context, index) {
        final transaction = _transactions[index];
        return Container(
          margin: EdgeInsets.symmetric(vertical: 6),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: AppColors.border),
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.shadow,
                            blurRadius: 4,
                            offset: Offset(0, 2),
                          ),
                        ],
          ),
          child: ListTile(
            contentPadding: EdgeInsets.all(16),
            leading: Container(
              padding: EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: AppColors.primary100,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(
                Icons.local_hospital, 
                color: AppColors.primary600,
                size: 20,
              ),
            ),
            title: Text(
              'ธุรกรรม #${transaction.transactionid ?? 'N/A'}',
              style: AppTypography.titleMedium,
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(height: 4),
                Text(
                  'QR Code: ${transaction.qrcode ?? 'N/A'}',
                  style: AppTypography.bodySmall.copyWith(color: AppColors.textSecondary),
                ),
                Text(
                  'น้ำหนักถัง: ${transaction.tankweight ?? 'N/A'} กก.',
                  style: AppTypography.bodySmall.copyWith(color: AppColors.textSecondary),
                ),
                Text(
                  'น้ำหนักขยะ: ${transaction.wasteweight ?? 'N/A'} กก.',
                  style: AppTypography.bodySmall.copyWith(color: AppColors.textSecondary),
                ),
              ],
            ),
            trailing: Icon(
              Icons.arrow_forward_ios,
              color: AppColors.textTertiary,
              size: 16,
            ),
            onTap: () {
              // Handle transaction tap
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
        title: Text(
          'ธุรกรรมโรงพยาบาล',
          style: AppTypography.titleLarge.copyWith(color: Colors.white),
        ),
        backgroundColor: AppColors.primary600,
        foregroundColor: Colors.white,
        elevation: 2,
        shadowColor: AppColors.shadow,
        actions: [
          IconButton(
            onPressed: _navigateToEnterData,
            icon: Icon(Icons.edit),
            tooltip: 'กรอกข้อมูล',
            color: Colors.white,
          ),
        ],
      ),
      body: _isLoading
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  CircularProgressIndicator(
                    valueColor: AlwaysStoppedAnimation<Color>(AppColors.primary600),
                  ),
                  SizedBox(height: 16),
                  Text(
                    'กำลังโหลดข้อมูล...',
                    style: AppTypography.bodyLarge.copyWith(color: AppColors.textSecondary),
                  ),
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
                      padding: EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        gradient: AppColors.primaryGradient,
                        borderRadius: BorderRadius.circular(16),
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.shadow,
                            blurRadius: 8,
                            offset: Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Column(
                        children: [
                          Container(
                            padding: EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.white.withOpacity(0.2),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Icon(
                              Icons.local_hospital, 
                              size: 48, 
                              color: Colors.white,
                            ),
                          ),
                          SizedBox(height: 16),
                          Text(
                            'ธุรกรรมโรงพยาบาล',
                            style: AppTypography.headlineSmall.copyWith(
                              color: Colors.white,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          SizedBox(height: 8),
                          Text(
                            'จัดการข้อมูลขยะจากโรงพยาบาล',
                            style: AppTypography.bodyMedium.copyWith(
                              color: Colors.white.withOpacity(0.9),
                            ),
                            textAlign: TextAlign.center,
                          ),
                          if (_currentLocation != null) ...[
                            SizedBox(height: 12),
                            Container(
                              padding: EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                              decoration: BoxDecoration(
                                color: Colors.white.withOpacity(0.2),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    Icons.location_on,
                                    size: 16,
                                    color: Colors.white,
                                  ),
                                  SizedBox(width: 6),
                                  Text(
                                    _currentLocation!,
                                    style: AppTypography.caption.copyWith(
                                      color: Colors.white,
                                      fontWeight: FontWeight.w500,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    
                    SizedBox(height: 24),
                    
                    // Waste Type
                    _buildWasteTypeDropdown(),
                    
                    SizedBox(height: 16),
                    
                    // Tank
                    _buildTankDropdown(),
                    
                    SizedBox(height: 16),
                    
                    // QR Code
                    _buildQrCodeField(),
                    
                    SizedBox(height: 16),
                    
                    // Tank Weight
                    _buildWeightField(
                      'น้ำหนักถัง (กก.)',
                      _tankWeight,
                      (value) => _tankWeight = value,
                      (value) {
                        if (value == null || value.trim().isEmpty) {
                          return 'กรุณากรอกน้ำหนักถัง';
                        }
                        if (double.tryParse(value) == null) {
                          return 'กรุณากรอกตัวเลขที่ถูกต้อง';
                        }
                        return null;
                      },
                    ),
                    
                    SizedBox(height: 16),
                    
                    // Waste Weight
                    _buildWeightField(
                      'น้ำหนักขยะ (กก.)',
                      _wasteWeight,
                      (value) => _wasteWeight = value,
                      (value) {
                        if (value == null || value.trim().isEmpty) {
                          return 'กรุณากรอกน้ำหนักขยะ';
                        }
                        if (double.tryParse(value) == null) {
                          return 'กรุณากรอกตัวเลขที่ถูกต้อง';
                        }
                        return null;
                      },
                    ),
                    
                    SizedBox(height: 16),
                    
                    // Tank Waste Weight
                    _buildWeightField(
                      'น้ำหนักถัง+ขยะ (กก.)',
                      _tankWasteWeight,
                      (value) => _tankWasteWeight = value,
                      (value) {
                        if (value == null || value.trim().isEmpty) {
                          return 'กรุณากรอกน้ำหนักถัง+ขยะ';
                        }
                        if (double.tryParse(value) == null) {
                          return 'กรุณากรอกตัวเลขที่ถูกต้อง';
                        }
                        return null;
                      },
                    ),
                    
                    SizedBox(height: 16),
                    
                    // Move To
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'ย้ายไปยัง',
                          style: AppTypography.inputLabel,
                        ),
                        SizedBox(height: 8),
                        TextFormField(
                          decoration: InputDecoration(
                            hintText: 'กรุณากรอกสถานที่ย้ายไป',
                            hintStyle: AppTypography.inputHint,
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
                              borderSide: BorderSide(color: AppColors.borderFocus, width: 2),
                            ),
                            filled: true,
                            fillColor: AppColors.surfaceVariant,
                            prefixIcon: Icon(Icons.location_on, color: AppColors.primary600),
                            contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                          ),
                          onChanged: (value) {
                            _moveTo = value;
                          },
                        ),
                      ],
                    ),
                    
                    SizedBox(height: 16),
                    
                    // Tank Car
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'รถถัง',
                          style: AppTypography.inputLabel,
                        ),
                        SizedBox(height: 8),
                        TextFormField(
                          decoration: InputDecoration(
                            hintText: 'กรุณากรอกหมายเลขรถถัง',
                            hintStyle: AppTypography.inputHint,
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
                              borderSide: BorderSide(color: AppColors.borderFocus, width: 2),
                            ),
                            filled: true,
                            fillColor: AppColors.surfaceVariant,
                            prefixIcon: Icon(Icons.local_shipping, color: AppColors.primary600),
                            contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                          ),
                          onChanged: (value) {
                            _tankCar = value;
                          },
                        ),
                      ],
                    ),
                    
                    SizedBox(height: 32),
                    
                    // Action Buttons
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _isSubmitting ? null : _clearForm,
                            icon: Icon(Icons.clear),
                            label: Text(
                              'ล้างข้อมูล',
                              style: AppTypography.buttonText.copyWith(color: AppColors.error),
                            ),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: AppColors.error,
                              side: BorderSide(color: AppColors.error),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              padding: EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                            ),
                          ),
                        ),
                        SizedBox(width: 16),
                        Expanded(
                          child: ElevatedButton.icon(
                            onPressed: _isSubmitting ? null : _submitTransaction,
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
                            label: Text(
                              _isSubmitting ? 'กำลังบันทึก...' : 'บันทึก',
                              style: AppTypography.buttonText,
                            ),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: AppColors.primary600,
                              foregroundColor: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              padding: EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                              elevation: 2,
                              shadowColor: AppColors.shadow,
                            ),
                          ),
                        ),
                      ],
                    ),
                    
                    SizedBox(height: 24),
                    
                    // Transaction List
                    Text(
                      'รายการธุรกรรม',
                      style: AppTypography.headlineSmall.copyWith(color: AppColors.textPrimary),
                    ),
                    SizedBox(height: 16),
                    _buildTransactionList(),
                  ],
                ),
              ),
            ),
    );
  }
}
