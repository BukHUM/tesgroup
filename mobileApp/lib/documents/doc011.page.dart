import 'package:flutter/material.dart';
import 'data.model.dart';
import '../utils/services.dart';
import '../utils/geolocate.services.dart';

class Doc011Page extends StatefulWidget {
  final dynamic parameters;
  final Key? key;
  
  Doc011Page({this.key, this.parameters}) : super(key: key);

  @override
  _Doc011PageState createState() => _Doc011PageState();
}

class _Doc011PageState extends State<Doc011Page> {
  List<DocA5URL> _documents = [];
  bool _isLoading = false;
  String _searchQuery = '';
  String? _currentLocation;
  String _selectedStatus = 'all';
  String _selectedFileType = 'all';

  @override
  void initState() {
    super.initState();
    _loadData();
    _getCurrentLocation();
  }

  Future<void> _loadData() async {
    setState(() {
      _isLoading = true;
    });

    try {
      // Load documents
      await _loadDocuments();
      
      setState(() {
        _isLoading = false;
      });
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาดในการโหลดข้อมูล: ${e.toString()}');
      setState(() {
        _isLoading = false;
      });
    }
  }


  Future<void> _loadDocuments() async {
    try {
      var response = await Services.getData('/documents/a5');
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          setState(() {
            _documents = data.map((item) => DocA5URL.fromJson(item)).toList();
          });
        }
      }
    } catch (e) {
      print('Error loading documents: $e');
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


  List<DocA5URL> get _filteredDocuments {
    var filtered = _documents;

    if (_searchQuery.isNotEmpty) {
      filtered = filtered.where((doc) {
        return doc.title?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               doc.doc?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               doc.description?.toLowerCase().contains(_searchQuery.toLowerCase()) == true;
      }).toList();
    }

    if (_selectedFileType != 'all') {
      filtered = filtered.where((doc) => doc.fileType == _selectedFileType).toList();
    }

    return filtered;
  }

  void _navigateToDocument(DocA5URL document) {
    // TODO: Navigate to document viewer
    Services.showToast('เปิดเอกสาร: ${document.displayTitle}');
  }

  void _printDocument(DocA5URL document) {
    // TODO: Implement print functionality
    Services.showToast('พิมพ์เอกสาร: ${document.displayTitle}');
  }

  void _downloadDocument(DocA5URL document) {
    // TODO: Implement download functionality
    Services.showToast('ดาวน์โหลดเอกสาร: ${document.displayTitle}');
  }

  Widget _buildSearchBar() {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: 'ค้นหาเอกสาร...',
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
          SizedBox(width: 16),
          Expanded(
            child: DropdownButtonFormField<String>(
              initialValue: _selectedFileType,
              decoration: InputDecoration(
                labelText: 'ประเภทไฟล์',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: [
                DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                DropdownMenuItem(value: 'pdf', child: Text('PDF')),
                DropdownMenuItem(value: 'doc', child: Text('DOC')),
                DropdownMenuItem(value: 'docx', child: Text('DOCX')),
                DropdownMenuItem(value: 'xls', child: Text('XLS')),
                DropdownMenuItem(value: 'xlsx', child: Text('XLSX')),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedFileType = value ?? 'all';
                });
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDocumentList() {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูลเอกสาร...'),
          ],
        ),
      );
    }

    if (_filteredDocuments.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.description, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              _searchQuery.isEmpty ? 'ไม่มีข้อมูลเอกสาร' : 'ไม่พบเอกสารที่ค้นหา',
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
      itemCount: _filteredDocuments.length,
      itemBuilder: (context, index) {
        final document = _filteredDocuments[index];
        return Card(
          margin: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: Colors.blue[100],
              child: Icon(Icons.description, color: Colors.blue),
            ),
            title: Text(
              document.displayTitle,
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('เอกสาร: ${document.displayDoc}'),
                if (document.description != null)
                  Text('คำอธิบาย: ${document.displayDescription}'),
                Text('ประเภท: ${document.displayFileType}'),
                Text('ขนาด: ${document.formattedFileSize}'),
                Text('วันที่สร้าง: ${document.formattedCreateDate}'),
              ],
            ),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                IconButton(
                  onPressed: () => _downloadDocument(document),
                  icon: Icon(Icons.download),
                  tooltip: 'ดาวน์โหลด',
                ),
                IconButton(
                  onPressed: () => _printDocument(document),
                  icon: Icon(Icons.print),
                  tooltip: 'พิมพ์',
                ),
                Icon(Icons.arrow_forward_ios, size: 16),
              ],
            ),
            onTap: () => _navigateToDocument(document),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('เอกสาร Doc 011'),
        backgroundColor: Colors.blue,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadData,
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
                Icon(Icons.description, size: 48, color: Colors.blue),
                SizedBox(height: 8),
                Text(
                  'เอกสาร Doc 011',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.blue[800],
                  ),
                ),
                Text(
                  'จัดการเอกสารในระบบ',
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
          
          // Filter Section
          _buildFilterSection(),
          
          // Document List
          Expanded(
            child: _buildDocumentList(),
          ),
        ],
      ),
    );
  }
}