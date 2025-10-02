import 'package:flutter/material.dart';
import 'hosptransaction.controller.dart';
import '../utils/services.dart';
import '../utils/app_colors.dart';
import '../utils/app_typography.dart';

class HospTransactionEnterData extends StatefulWidget {
  final Key? key;
  final dynamic datas;
  final dynamic posGPS;
  final dynamic btSevices;
  
  HospTransactionEnterData({this.key, required this.datas, required this.posGPS, required this.btSevices}) : super(key: key);

  @override
  _HospTransactionEnterDataState createState() => _HospTransactionEnterDataState();
}

class _HospTransactionEnterDataState extends State<HospTransactionEnterData> {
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
  
  bool _isLoading = false;
  bool _isSubmitting = false;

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
      var wasteTypes = await HospTransactionCtrl.getWasteTypes();
      setState(() {
        _wasteTypes = wasteTypes;
      });
    } catch (e) {
      print('Error loading waste types: $e');
    }
  }

  Future<void> _loadTanks() async {
    try {
      var tanks = await HospTransactionCtrl.getTanks();
      setState(() {
        _tanks = tanks;
      });
    } catch (e) {
      print('Error loading tanks: $e');
    }
  }

  Future<void> _submitData() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      var result = await HospTransactionCtrl.submitTransaction(
        wastetypeid: _selectedWasteType!,
        tankid: _selectedTank!,
        qrcode: _qrCode!,
        tankweight: _tankWeight!,
        wasteweight: _wasteWeight!,
        tankwasteweight: _tankWasteWeight!,
        moveto: _moveTo,
        tankcar: _tankCar,
        location: widget.posGPS?.toString(),
      );

      if (result['success']) {
        Services.showSuccessToast('บันทึกข้อมูลสำเร็จ');
        Navigator.pop(context, true);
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
            prefixIcon: Icon(Icons.category, color: AppColors.success),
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
            prefixIcon: Icon(Icons.local_drink, color: AppColors.success),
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
            prefixIcon: Icon(Icons.qr_code, color: AppColors.success),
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
            prefixIcon: Icon(Icons.scale, color: AppColors.success),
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(
          'กรอกข้อมูลธุรกรรม',
          style: AppTypography.titleLarge.copyWith(color: Colors.white),
        ),
        backgroundColor: AppColors.success,
        foregroundColor: Colors.white,
        elevation: 2,
        shadowColor: AppColors.shadow,
        actions: [
          IconButton(
            onPressed: _clearForm,
            icon: Icon(Icons.clear),
            tooltip: 'ล้างข้อมูล',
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
                    valueColor: AlwaysStoppedAnimation<Color>(AppColors.success),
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
                        gradient: AppColors.successGradient,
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
                              Icons.edit, 
                              size: 48, 
                              color: Colors.white,
                            ),
                          ),
                          SizedBox(height: 16),
                          Text(
                            'กรอกข้อมูลธุรกรรม',
                            style: AppTypography.headlineSmall.copyWith(
                              color: Colors.white,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          SizedBox(height: 8),
                          Text(
                            'กรอกข้อมูลธุรกรรมโรงพยาบาล',
                            style: AppTypography.bodyMedium.copyWith(
                              color: Colors.white.withOpacity(0.9),
                            ),
                            textAlign: TextAlign.center,
                          ),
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
                            prefixIcon: Icon(Icons.location_on, color: AppColors.success),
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
                            prefixIcon: Icon(Icons.local_shipping, color: AppColors.success),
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
                            onPressed: _isSubmitting ? null : _submitData,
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
                              backgroundColor: AppColors.success,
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
                  ],
                ),
              ),
            ),
    );
  }
}
