import 'package:flutter/material.dart';
import 'change.model.dart';

class ChangeComponent {
  // Build header with location info
  static Widget buildHeader({String? currentLocation}) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(Icons.swap_horiz, color: Colors.blue[600]),
                SizedBox(width: 8),
                Text(
                  'การเปลี่ยนถัง',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
            SizedBox(height: 8),
            Row(
              children: [
                Icon(Icons.location_on, size: 16, color: Colors.grey),
                SizedBox(width: 4),
                Text(
                  'ตำแหน่งปัจจุบัน: ${currentLocation ?? 'กำลังดึงตำแหน่ง...'}',
                  style: TextStyle(
                    fontSize: 14,
                    color: Colors.grey[600],
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  // Build tank change form
  static Widget buildTankChangeForm({
    required TextEditingController qrController,
    required TextEditingController tankWeightController,
    required TextEditingController qtyScanController,
    required TextEditingController locationController,
    required TextEditingController notesController,
    required List<Map<String, dynamic>> factories,
    required String selectedFactoryId,
    required ValueChanged<String?> onFactoryChanged,
    required VoidCallback onSubmit,
    required VoidCallback onClear,
    required bool isLoading,
  }) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'ฟอร์มการเปลี่ยนถัง',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
              ),
            ),
            SizedBox(height: 16),
            
            // QR Code field
            TextFormField(
              controller: qrController,
              decoration: InputDecoration(
                labelText: 'QR Code',
                border: OutlineInputBorder(),
                prefixIcon: Icon(Icons.qr_code),
              ),
            ),
            SizedBox(height: 16),
            
            // Tank Weight and Qty Scan row
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: tankWeightController,
                    decoration: InputDecoration(
                      labelText: 'น้ำหนักถัง (กก.)',
                      border: OutlineInputBorder(),
                      prefixIcon: Icon(Icons.scale),
                    ),
                    keyboardType: TextInputType.number,
                  ),
                ),
                SizedBox(width: 12),
                Expanded(
                  child: TextFormField(
                    controller: qtyScanController,
                    decoration: InputDecoration(
                      labelText: 'จำนวนการสแกน',
                      border: OutlineInputBorder(),
                      prefixIcon: Icon(Icons.repeat),
                    ),
                    keyboardType: TextInputType.number,
                  ),
                ),
              ],
            ),
            SizedBox(height: 16),
            
            // Factory dropdown
            DropdownButtonFormField<String>(
              initialValue: selectedFactoryId.isEmpty ? null : selectedFactoryId,
              decoration: InputDecoration(
                labelText: 'เลือกโรงงาน',
                border: OutlineInputBorder(),
                prefixIcon: Icon(Icons.factory),
              ),
              items: factories.map((factory) {
                return DropdownMenuItem<String>(
                  value: factory['id'],
                  child: Text(factory['name'] ?? 'ไม่ระบุ'),
                );
              }).toList(),
              onChanged: onFactoryChanged,
            ),
            SizedBox(height: 16),
            
            // Location field
            TextFormField(
              controller: locationController,
              decoration: InputDecoration(
                labelText: 'ตำแหน่ง',
                border: OutlineInputBorder(),
                prefixIcon: Icon(Icons.location_on),
              ),
            ),
            SizedBox(height: 16),
            
            // Notes field
            TextFormField(
              controller: notesController,
              decoration: InputDecoration(
                labelText: 'หมายเหตุ (ไม่บังคับ)',
                border: OutlineInputBorder(),
                prefixIcon: Icon(Icons.note),
              ),
              maxLines: 3,
            ),
            SizedBox(height: 20),
            
            // Action buttons
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: isLoading ? null : onSubmit,
                    icon: isLoading 
                        ? SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Icon(Icons.add),
                    label: Text('สร้างการเปลี่ยนถัง'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.green,
                      foregroundColor: Colors.white,
                      padding: EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ),
                SizedBox(width: 12),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: isLoading ? null : onClear,
                    icon: Icon(Icons.clear),
                    label: Text('ล้างข้อมูล'),
                    style: OutlinedButton.styleFrom(
                      padding: EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  // Build search and filter
  static Widget buildSearchAndFilter({
    required String searchQuery,
    required String selectedStatus,
    required String selectedFactoryId,
    required ValueChanged<String> onSearchChanged,
    required ValueChanged<String?> onStatusChanged,
    required ValueChanged<String?> onFactoryChanged,
  }) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'ค้นหาและกรอง',
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
              ),
            ),
            SizedBox(height: 12),
            
            // Search bar
            TextField(
              decoration: InputDecoration(
                hintText: 'ค้นหาการเปลี่ยนถัง...',
                prefixIcon: Icon(Icons.search),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
                filled: true,
                fillColor: Colors.grey[100],
              ),
              onChanged: onSearchChanged,
            ),
            SizedBox(height: 12),
            
            // Filter dropdowns
            Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: selectedStatus.isEmpty ? null : selectedStatus,
                    decoration: InputDecoration(
                      labelText: 'สถานะ',
                      border: OutlineInputBorder(),
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    ),
                    items: [
                      DropdownMenuItem(value: 'pending', child: Text('รอดำเนินการ')),
                      DropdownMenuItem(value: 'approved', child: Text('อนุมัติแล้ว')),
                      DropdownMenuItem(value: 'rejected', child: Text('ปฏิเสธ')),
                      DropdownMenuItem(value: 'completed', child: Text('เสร็จสิ้น')),
                    ],
                    onChanged: onStatusChanged,
                  ),
                ),
                SizedBox(width: 12),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: selectedFactoryId.isEmpty ? null : selectedFactoryId,
                    decoration: InputDecoration(
                      labelText: 'โรงงาน',
                      border: OutlineInputBorder(),
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    ),
                    items: [
                      DropdownMenuItem(value: 'all', child: Text('ทั้งหมด')),
                    ],
                    onChanged: onFactoryChanged,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  // Build tank changes list
  static Widget buildTankChangesList({
    required List<TankChangeModel> tankChanges,
    required Function(TankChangeModel) onTap,
    required VoidCallback onRefresh,
  }) {
    if (tankChanges.isEmpty) {
      return Card(
        child: Padding(
          padding: EdgeInsets.all(32),
          child: Column(
            children: [
              Icon(
                Icons.swap_horiz,
                size: 64,
                color: Colors.grey[400],
              ),
              SizedBox(height: 16),
              Text(
                'ไม่มีข้อมูลการเปลี่ยนถัง',
                style: TextStyle(
                  fontSize: 16,
                  color: Colors.grey[600],
                ),
              ),
              SizedBox(height: 8),
              Text(
                'กรุณาสร้างการเปลี่ยนถังเพื่อดูข้อมูล',
                style: TextStyle(
                  fontSize: 14,
                  color: Colors.grey[500],
                ),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: () async => onRefresh(),
      child: ListView.builder(
        shrinkWrap: true,
        physics: NeverScrollableScrollPhysics(),
        itemCount: tankChanges.length,
        itemBuilder: (context, index) {
          final tankChange = tankChanges[index];
          return buildTankChangeCard(
            tankChange: tankChange,
            onTap: () => onTap(tankChange),
          );
        },
      ),
    );
  }

  // Build tank change card
  static Widget buildTankChangeCard({
    required TankChangeModel tankChange,
    required VoidCallback onTap,
  }) {
    return Card(
      margin: EdgeInsets.symmetric(vertical: 4),
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Header
              Row(
                children: [
                  Expanded(
                    child: Text(
                      'QR: ${tankChange.displayQr}',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  Container(
                    padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: tankChange.statusColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: tankChange.statusColor.withValues(alpha: 0.3)),
                    ),
                    child: Text(
                      tankChange.displayStatus,
                      style: TextStyle(
                        color: tankChange.statusColor,
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
              
              SizedBox(height: 8),
              
              // Weight info
              Row(
                children: [
                  Icon(Icons.scale, size: 16, color: Colors.blue),
                  SizedBox(width: 4),
                  Text(
                    'น้ำหนัก: ${tankChange.displayTankWeight} กก.',
                    style: TextStyle(fontSize: 14),
                  ),
                  SizedBox(width: 16),
                  Icon(Icons.repeat, size: 16, color: Colors.green),
                  SizedBox(width: 4),
                  Text(
                    'จำนวน: ${tankChange.displayQtyScan}',
                    style: TextStyle(fontSize: 14),
                  ),
                ],
              ),
              
              SizedBox(height: 4),
              
              // Total weight
              Row(
                children: [
                  Icon(Icons.calculate, size: 16, color: Colors.orange),
                  SizedBox(width: 4),
                  Text(
                    'น้ำหนักรวม: ${tankChange.totalWeight.toStringAsFixed(2)} กก.',
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
              
              SizedBox(height: 4),
              
              // Factory
              Row(
                children: [
                  Icon(Icons.factory, size: 16, color: Colors.grey),
                  SizedBox(width: 4),
                  Expanded(
                    child: Text(
                      'โรงงาน: ${tankChange.displayFactoryName}',
                      style: TextStyle(fontSize: 14, color: Colors.grey[600]),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
              
              SizedBox(height: 4),
              
              // Date
              Row(
                children: [
                  Icon(Icons.access_time, size: 16, color: Colors.grey),
                  SizedBox(width: 4),
                  Text(
                    'วันที่: ${tankChange.displayChangeDate}',
                    style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  // Build statistics card
  static Widget buildStatisticsCard({
    required int totalChanges,
    required int pendingChanges,
    required int completedChanges,
    required double totalWeight,
  }) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'สถิติการเปลี่ยนถัง',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
              ),
            ),
            SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: _buildStatItem(
                    'ทั้งหมด',
                    totalChanges.toString(),
                    Colors.blue,
                    Icons.swap_horiz,
                  ),
                ),
                Expanded(
                  child: _buildStatItem(
                    'รอดำเนินการ',
                    pendingChanges.toString(),
                    Colors.orange,
                    Icons.pending,
                  ),
                ),
              ],
            ),
            SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: _buildStatItem(
                    'เสร็จสิ้น',
                    completedChanges.toString(),
                    Colors.green,
                    Icons.check_circle,
                  ),
                ),
                Expanded(
                  child: _buildStatItem(
                    'น้ำหนักรวม',
                    '${totalWeight.toStringAsFixed(1)} กก.',
                    Colors.purple,
                    Icons.scale,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  static Widget _buildStatItem(String label, String value, Color color, IconData icon) {
    return Container(
      padding: EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Column(
        children: [
          Icon(icon, color: color, size: 24),
          SizedBox(height: 4),
          Text(
            value,
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: color,
            ),
          ),
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}
