import 'package:flutter/material.dart';
import 'reqchangepos.model.dart';
import '../utils/services.dart';

class ReqChangePosPage extends StatefulWidget {
  @override
  _ReqChangePosPageState createState() => _ReqChangePosPageState();
}

class _ReqChangePosPageState extends State<ReqChangePosPage> {
  final _formKey = GlobalKey<FormState>();
  
  // Form fields
  String? _selectedFromType;
  String? _selectedFromId;
  String? _selectedToType;
  String? _selectedToId;
  String? _reason;
  
  // Data lists
  List<ReqChangePosAllNameModel> _fromTypes = [];
  List<ReqChangePosAllNameModel> _toTypes = [];
  List<ReqChangePosReqDataModel> _fromData = [];
  List<ReqChangePosReqDataModel> _toData = [];
  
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
      // Load from types
      await _loadFromTypes();
      // Load to types
      await _loadToTypes();
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดข้อมูล: ${e.toString()}');
    } finally {
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _loadFromTypes() async {
    try {
      var response = await Services.getData('/reqchangepos/from-types');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _fromTypes = data.map((item) => ReqChangePosAllNameModel.fromJsonToList(item)).toList();
          });
        }
      }
    } catch (e) {
      print('Error loading from types: $e');
    }
  }

  Future<void> _loadToTypes() async {
    try {
      var response = await Services.getData('/reqchangepos/to-types');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _toTypes = data.map((item) => ReqChangePosAllNameModel.fromJsonToList(item)).toList();
          });
        }
      }
    } catch (e) {
      print('Error loading to types: $e');
    }
  }

  Future<void> _loadFromData() async {
    if (_selectedFromType == null) return;

    setState(() {
      _isLoading = true;
    });

    try {
      var response = await Services.getData('/reqchangepos/from-data', 
        queryParams: {'type': _selectedFromType!});
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _fromData = data.map((item) => ReqChangePosReqDataModel.fromJsonToList(item)).toList();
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

  Future<void> _loadToData() async {
    if (_selectedToType == null) return;

    setState(() {
      _isLoading = true;
    });

    try {
      var response = await Services.getData('/reqchangepos/to-data', 
        queryParams: {'type': _selectedToType!});
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _toData = data.map((item) => ReqChangePosReqDataModel.fromJsonToList(item)).toList();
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

  Future<void> _submitRequest() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isSubmitting = true;
    });

    try {
      var requestData = {
        'from_type': _selectedFromType,
        'from_id': _selectedFromId,
        'to_type': _selectedToType,
        'to_id': _selectedToId,
        'reason': _reason,
        'request_date': DateTime.now().toIso8601String(),
      };

      var response = await Services.postData(requestData, endpoint: '/reqchangepos/submit');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          Services.showSuccessToast('ส่งคำขอเปลี่ยนตำแหน่งสำเร็จ');
          Navigator.pop(context);
        } else {
          Services.showErrorToast(responseData['message'] ?? 'ส่งคำขอไม่สำเร็จ');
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

  Widget _buildTypeDropdown(
    String label,
    String? value,
    List<ReqChangePosAllNameModel> items,
    Function(String?) onChanged,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: value,
          decoration: InputDecoration(
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
          ),
          items: items.map((item) {
            return DropdownMenuItem<String>(
              value: item.id,
              child: Text(item.name ?? 'ไม่ระบุ'),
            );
          }).toList(),
          onChanged: onChanged,
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'กรุณาเลือก$label';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildDataDropdown(
    String label,
    String? value,
    List<ReqChangePosReqDataModel> items,
    Function(String?) onChanged,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: value,
          decoration: InputDecoration(
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
          ),
          items: items.map((item) {
            return DropdownMenuItem<String>(
              value: item.id,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(item.dataname ?? 'ไม่ระบุ'),
                  if (item.qrcode != null && item.qrcode!.isNotEmpty)
                    Text(
                      'QR: ${item.qrcode}',
                      style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                    ),
                ],
              ),
            );
          }).toList(),
          onChanged: onChanged,
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'กรุณาเลือก$label';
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
        title: Text('ขอเปลี่ยนตำแหน่ง'),
        backgroundColor: Colors.green,
        foregroundColor: Colors.white,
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
                        color: Colors.blue[50],
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: Colors.blue[200]!),
                      ),
                      child: Column(
                        children: [
                          Icon(Icons.swap_horiz, size: 48, color: Colors.blue),
                          SizedBox(height: 8),
                          Text(
                            'ขอเปลี่ยนตำแหน่ง',
                            style: TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.bold,
                              color: Colors.blue[800],
                            ),
                          ),
                          Text(
                            'กรุณากรอกข้อมูลเพื่อขอเปลี่ยนตำแหน่ง',
                            style: TextStyle(
                              fontSize: 14,
                              color: Colors.blue[600],
                            ),
                          ),
                        ],
                      ),
                    ),
                    
                    SizedBox(height: 24),
                    
                    // From Type
                    _buildTypeDropdown(
                      'จากประเภท',
                      _selectedFromType,
                      _fromTypes,
                      (value) {
                        setState(() {
                          _selectedFromType = value;
                          _selectedFromId = null;
                          _fromData.clear();
                        });
                        if (value != null) {
                          _loadFromData();
                        }
                      },
                    ),
                    
                    SizedBox(height: 16),
                    
                    // From Data
                    if (_selectedFromType != null)
                      _buildDataDropdown(
                        'จากข้อมูล',
                        _selectedFromId,
                        _fromData,
                        (value) {
                          setState(() {
                            _selectedFromId = value;
                          });
                        },
                      ),
                    
                    SizedBox(height: 24),
                    
                    // To Type
                    _buildTypeDropdown(
                      'ไปยังประเภท',
                      _selectedToType,
                      _toTypes,
                      (value) {
                        setState(() {
                          _selectedToType = value;
                          _selectedToId = null;
                          _toData.clear();
                        });
                        if (value != null) {
                          _loadToData();
                        }
                      },
                    ),
                    
                    SizedBox(height: 16),
                    
                    // To Data
                    if (_selectedToType != null)
                      _buildDataDropdown(
                        'ไปยังข้อมูล',
                        _selectedToId,
                        _toData,
                        (value) {
                          setState(() {
                            _selectedToId = value;
                          });
                        },
                      ),
                    
                    SizedBox(height: 24),
                    
                    // Reason
                    Text(
                      'เหตุผล',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                    ),
                    SizedBox(height: 8),
                    TextFormField(
                      maxLines: 3,
                      decoration: InputDecoration(
                        hintText: 'กรุณาระบุเหตุผลในการขอเปลี่ยนตำแหน่ง',
                        border: OutlineInputBorder(),
                        filled: true,
                        fillColor: Colors.grey[50],
                      ),
                      onChanged: (value) {
                        _reason = value;
                      },
                      validator: (value) {
                        if (value == null || value.trim().isEmpty) {
                          return 'กรุณาระบุเหตุผล';
                        }
                        return null;
                      },
                    ),
                    
                    SizedBox(height: 32),
                    
                    // Submit Button
                    SizedBox(
                      height: 50,
                      child: ElevatedButton.icon(
                        onPressed: _isSubmitting ? null : _submitRequest,
                        icon: _isSubmitting
                            ? SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                ),
                              )
                            : Icon(Icons.send),
                        label: Text(_isSubmitting ? 'กำลังส่ง...' : 'ส่งคำขอ'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.green,
                          foregroundColor: Colors.white,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }
}