import 'package:flutter/material.dart';
import 'imagesdoca5.controller.dart';
import 'imagesdoca5.model.dart';
import '../../utils/services.dart';
import '../../utils/geolocate.services.dart';

class ImagesDocA5Page extends StatefulWidget {
  final Key? key;
  final String docname;
  
  ImagesDocA5Page({this.key, required this.docname}) : super(key: key);

  @override
  _ImagesDocA5PageState createState() => _ImagesDocA5PageState();
}

class _ImagesDocA5PageState extends State<ImagesDocA5Page> {
  List<ImagesDocA5Model> _images = [];
  bool _isLoading = false;
  String _searchQuery = '';
  String? _currentLocation;
  String _selectedImageType = 'all';
  String _selectedStatus = 'all';

  @override
  void initState() {
    super.initState();
    _loadImages();
    _getCurrentLocation();
  }

  Future<void> _loadImages() async {
    setState(() {
      _isLoading = true;
    });

    try {
      var images = await ImageDocA5Controller.getImagesByDocumentId(widget.docname);
      setState(() {
        _images = images;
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

  List<ImagesDocA5Model> get _filteredImages {
    var filtered = _images;

    if (_searchQuery.isNotEmpty) {
      filtered = filtered.where((image) {
        return image.imageName?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               image.description?.toLowerCase().contains(_searchQuery.toLowerCase()) == true ||
               image.tags?.toLowerCase().contains(_searchQuery.toLowerCase()) == true;
      }).toList();
    }

    if (_selectedImageType != 'all') {
      filtered = filtered.where((image) => image.imageType == _selectedImageType).toList();
    }

    if (_selectedStatus != 'all') {
      filtered = filtered.where((image) => image.status == _selectedStatus).toList();
    }

    return filtered;
  }

  void _navigateToImage(ImagesDocA5Model image) {
    // TODO: Navigate to image viewer
    Services.showToast('เปิดรูปภาพ: ${image.displayImageName}');
  }

  void _downloadImage(ImagesDocA5Model image) {
    // TODO: Implement download functionality
    Services.showToast('ดาวน์โหลดรูปภาพ: ${image.displayImageName}');
  }

  void _deleteImage(ImagesDocA5Model image) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('ยืนยันการลบ'),
        content: Text('คุณต้องการลบรูปภาพ "${image.displayImageName}" หรือไม่?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('ยกเลิก'),
          ),
          TextButton(
            onPressed: () async {
              Navigator.pop(context);
              await _confirmDeleteImage(image);
            },
            child: Text('ลบ'),
          ),
        ],
      ),
    );
  }

  Future<void> _confirmDeleteImage(ImagesDocA5Model image) async {
    try {
      var result = await ImageDocA5Controller.deleteImage(image.id ?? '');
      if (result['success']) {
        Services.showSuccessToast('ลบรูปภาพสำเร็จ');
        await _loadImages();
      } else {
        Services.showErrorToast(result['message']);
      }
    } catch (e) {
      Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
    }
  }

  Widget _buildSearchBar() {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: 'ค้นหารูปภาพ...',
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
              initialValue: _selectedImageType,
              decoration: InputDecoration(
                labelText: 'ประเภทไฟล์',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: [
                DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                DropdownMenuItem(value: 'jpg', child: Text('JPG')),
                DropdownMenuItem(value: 'jpeg', child: Text('JPEG')),
                DropdownMenuItem(value: 'png', child: Text('PNG')),
                DropdownMenuItem(value: 'gif', child: Text('GIF')),
                DropdownMenuItem(value: 'bmp', child: Text('BMP')),
                DropdownMenuItem(value: 'webp', child: Text('WEBP')),
              ],
              onChanged: (value) {
                setState(() {
                  _selectedImageType = value ?? 'all';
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

  Widget _buildImageGrid() {
    if (_isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูลรูปภาพ...'),
          ],
        ),
      );
    }

    if (_filteredImages.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.image, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              _searchQuery.isEmpty ? 'ไม่มีข้อมูลรูปภาพ' : 'ไม่พบรูปภาพที่ค้นหา',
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

    return GridView.builder(
      padding: EdgeInsets.all(16),
      gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: 16,
        mainAxisSpacing: 16,
        childAspectRatio: 0.8,
      ),
      itemCount: _filteredImages.length,
      itemBuilder: (context, index) {
        final image = _filteredImages[index];
        return Card(
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: () => _navigateToImage(image),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Image thumbnail
                Expanded(
                  flex: 3,
                  child: Container(
                    width: double.infinity,
                    decoration: BoxDecoration(
                      color: Colors.grey[200],
                    ),
                    child: image.hasThumbnail
                        ? Image.network(
                            image.thumbnailUrl!,
                            fit: BoxFit.cover,
                            errorBuilder: (context, error, stackTrace) {
                              return Icon(Icons.broken_image, size: 48, color: Colors.grey);
                            },
                          )
                        : Icon(Icons.image, size: 48, color: Colors.grey),
                  ),
                ),
                
                // Image info
                Expanded(
                  flex: 2,
                  child: Padding(
                    padding: EdgeInsets.all(8),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          image.displayImageName,
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 12,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        SizedBox(height: 4),
                        Text(
                          '${image.displayImageType} • ${image.formattedImageSize}',
                          style: TextStyle(
                            fontSize: 10,
                            color: Colors.grey[600],
                          ),
                        ),
                        if (image.description != null) ...[
                          SizedBox(height: 2),
                          Text(
                            image.displayDescription,
                            style: TextStyle(
                              fontSize: 10,
                              color: Colors.grey[600],
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ],
                        Spacer(),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            IconButton(
                              onPressed: () => _downloadImage(image),
                              icon: Icon(Icons.download, size: 16),
                              tooltip: 'ดาวน์โหลด',
                            ),
                            IconButton(
                              onPressed: () => _deleteImage(image),
                              icon: Icon(Icons.delete, size: 16, color: Colors.red),
                              tooltip: 'ลบ',
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('รูปภาพ Doc A5'),
        backgroundColor: Colors.orange,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            onPressed: _loadImages,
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
                Icon(Icons.image, size: 48, color: Colors.orange),
                SizedBox(height: 8),
                Text(
                  'รูปภาพ Doc A5',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.orange[800],
                  ),
                ),
                Text(
                  'เอกสาร: ${widget.docname}',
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
          
          // Image Grid
          Expanded(
            child: _buildImageGrid(),
          ),
        ],
      ),
    );
  }
}