import 'package:flutter/material.dart';
import 'manual.model.dart';
import '../utils/services.dart';

class ManualPage extends StatefulWidget {
  @override
  _ManualPageState createState() => _ManualPageState();
}

class _ManualPageState extends State<ManualPage> {
  final _formKey = GlobalKey<FormState>();
  
  // Form fields
  String? _selectedPOS;
  String? _qrCode;
  String? _tankWeight;
  String? _selectedType;
  String? _selectedData;
  
  // Data lists
  List<ManualAllPOSModel> _posList = [];
  List<ManualDataModel> _dataList = [];
  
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
      await _loadPOSList();
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดข้อมูล: ${e.toString()}');
    } finally {
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _loadPOSList() async {
    try {
      var response = await Services.getData('/manual/pos-list');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _posList = data.map((item) => ManualAllPOSModel.fromJson(item)).toList();
          });
        }
      }
    } catch (e) {
      print('Error loading POS list: $e');
    }
  }


  Future<void> _loadDataList() async {
    if (_selectedType == null) return;

    setState(() {
      _isLoading = true;
    });

    try {
      var response = await Services.getData('/manual/data-list', 
        queryParams: {'type': _selectedType!});
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _dataList = data.map((item) => ManualDataModel.fromJson(item)).toList();
          });
        }
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดข้อมูล: ${e.toString()}');
    } finally {
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _submitManualData() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      var manualData = {
        'pos_id': _selectedPOS,
        'qrcode': _qrCode,
        'tank_weight': _tankWeight,
        'type': _selectedType,
        'data_id': _selectedData,
        'submit_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(manualData, endpoint: '/manual/submit');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          Services.showSuccessToast('บันทึกข้อมูลแมนนวลสำเร็จ');
          _clearForm();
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
      _selectedPOS = null;
      _qrCode = null;
      _tankWeight = null;
      _selectedType = null;
      _selectedData = null;
      _dataList.clear();
    });
  }

  Widget _buildPOSDropdown() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'เลือก POS',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: _selectedPOS,
          decoration: InputDecoration(
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
          ),
          items: _posList.map((item) {
            return DropdownMenuItem<String>(
              value: item.id,
              child: Text(item.name ?? 'ไม่ระบุ'),
            );
          }).toList(),
          onChanged: (value) {
            setState(() {
              _selectedPOS = value;
            });
          },
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'กรุณาเลือก POS';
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
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          decoration: InputDecoration(
            hintText: 'กรุณากรอก QR Code',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.qr_code),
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

  Widget _buildTankWeightField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'น้ำหนักถัง (กก.)',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          keyboardType: TextInputType.number,
          decoration: InputDecoration(
            hintText: 'กรุณากรอกน้ำหนักถัง',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.scale),
            suffixText: 'กก.',
          ),
          onChanged: (value) {
            _tankWeight = value;
          },
          validator: (value) {
            if (value == null || value.trim().isEmpty) {
              return 'กรุณากรอกน้ำหนักถัง';
            }
            if (double.tryParse(value) == null) {
              return 'กรุณากรอกตัวเลขที่ถูกต้อง';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildTypeDropdown() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'ประเภทข้อมูล',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: _selectedType,
          decoration: InputDecoration(
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
          ),
          items: [
            DropdownMenuItem(value: 'hospital', child: Text('โรงพยาบาล')),
            DropdownMenuItem(value: 'factory', child: Text('โรงงาน')),
            DropdownMenuItem(value: 'tank', child: Text('ถัง')),
          ],
          onChanged: (value) {
            setState(() {
              _selectedType = value;
              _selectedData = null;
              _dataList.clear();
            });
            if (value != null) {
              _loadDataList();
            }
          },
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'กรุณาเลือกประเภทข้อมูล';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildDataDropdown() {
    if (_selectedType == null) return SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'ข้อมูลรายการ',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: _selectedData,
          decoration: InputDecoration(
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
          ),
          items: _dataList.map((item) {
            return DropdownMenuItem<String>(
              value: item.id,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(item.no ?? 'ไม่ระบุ'),
                  if (item.tp != null)
                    Text(
                      'ประเภท: ${item.tp}',
                      style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                    ),
                ],
              ),
            );
          }).toList(),
          onChanged: (value) {
            setState(() {
              _selectedData = value;
            });
          },
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'กรุณาเลือกข้อมูลรายการ';
            }
            return null;
          },
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('โหมดแมนนวล'),
        backgroundColor: Colors.orange,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _clearForm,
            icon: Icon(Icons.clear),
            tooltip: 'ล้างข้อมูล',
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
                  Text('กำลังโหลดข้อมูล...'),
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
                      padding: EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.orange[50],
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: Colors.orange[200]!),
                      ),
                      child: Column(
                        children: [
                          Icon(Icons.settings, size: 48, color: Colors.orange),
                          SizedBox(height: 8),
                          Text(
                            'โหมดแมนนวล',
                            style: TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.bold,
                              color: Colors.orange[800],
                            ),
                          ),
                          Text(
                            'กรอกข้อมูลด้วยตนเอง',
                            style: TextStyle(
                              fontSize: 14,
                              color: Colors.orange[600],
                            ),
                          ),
                        ],
                      ),
                    ),
                    
                    SizedBox(height: 24),
                    
                    // POS Selection
                    _buildPOSDropdown(),
                    
                    SizedBox(height: 16),
                    
                    // QR Code
                    _buildQrCodeField(),
                    
                    SizedBox(height: 16),
                    
                    // Tank Weight
                    _buildTankWeightField(),
                    
                    SizedBox(height: 16),
                    
                    // Type Selection
                    _buildTypeDropdown(),
                    
                    SizedBox(height: 16),
                    
                    // Data Selection
                    _buildDataDropdown(),
                    
                    SizedBox(height: 32),
                    
                    // Action Buttons
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _isSubmitting ? null : _clearForm,
                            icon: Icon(Icons.clear),
                            label: Text('ล้างข้อมูล'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: Colors.red,
                              side: BorderSide(color: Colors.red),
                            ),
                          ),
                        ),
                        SizedBox(width: 16),
                        Expanded(
                          child: ElevatedButton.icon(
                            onPressed: _isSubmitting ? null : _submitManualData,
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
                            label: Text(_isSubmitting ? 'กำลังบันทึก...' : 'บันทึก'),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: Colors.orange,
                              foregroundColor: Colors.white,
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