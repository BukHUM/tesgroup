import 'package:flutter/material.dart';
import 'checkinprepare.model.dart';

class CheckInPrepareComponent {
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
                Icon(Icons.location_on, color: Colors.blue[600]),
                SizedBox(width: 8),
                Text(
                  'ตำแหน่งปัจจุบัน',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
            SizedBox(height: 8),
            Text(
              currentLocation ?? 'กำลังดึงตำแหน่ง...',
              style: TextStyle(
                fontSize: 14,
                color: Colors.grey[600],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // Build check-in form
  static Widget buildCheckInForm({
    required TextEditingController fullnameController,
    required TextEditingController locationController,
    required TextEditingController notesController,
    required List<SelectFactory> factories,
    required List<TankChangeServiceModel> tankChangeServices,
    required String selectedFactoryId,
    required String selectedServiceId,
    required ValueChanged<String?> onFactoryChanged,
    required ValueChanged<String?> onServiceChanged,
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
              'Check In Form',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
              ),
            ),
            SizedBox(height: 16),
            
            // Fullname field
            TextFormField(
              controller: fullnameController,
              decoration: InputDecoration(
                labelText: 'ชื่อ-นามสกุล',
                border: OutlineInputBorder(),
                prefixIcon: Icon(Icons.person),
              ),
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
                return DropdownMenuItem(
                  value: factory.id,
                  child: Text(factory.displayName),
                );
              }).toList(),
              onChanged: onFactoryChanged,
            ),
            SizedBox(height: 16),
            
            // Tank Change Service dropdown
            DropdownButtonFormField<String>(
              initialValue: selectedServiceId.isEmpty ? null : selectedServiceId,
              decoration: InputDecoration(
                labelText: 'เลือกบริการเปลี่ยนถัง',
                border: OutlineInputBorder(),
                prefixIcon: Icon(Icons.build),
              ),
              items: tankChangeServices.map((service) {
                return DropdownMenuItem(
                  value: service.id,
                  child: Text(service.displayName),
                );
              }).toList(),
              onChanged: onServiceChanged,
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
                        : Icon(Icons.check),
                    label: Text('Check In'),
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

  // Build search bar
  static Widget buildSearchBar({
    required String searchQuery,
    required ValueChanged<String> onChanged,
  }) {
    return TextField(
      decoration: InputDecoration(
        hintText: 'ค้นหา Check In...',
        prefixIcon: Icon(Icons.search),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
        ),
        filled: true,
        fillColor: Colors.grey[100],
      ),
      onChanged: onChanged,
    );
  }

  // Build check-in list
  static Widget buildCheckInList({
    required List<MapDataLocalCheckIN> checkIns,
    required Function(MapDataLocalCheckIN) onTap,
    required VoidCallback onRefresh,
  }) {
    if (checkIns.isEmpty) {
      return Card(
        child: Padding(
          padding: EdgeInsets.all(32),
          child: Column(
            children: [
              Icon(
                Icons.check_circle_outline,
                size: 64,
                color: Colors.grey[400],
              ),
              SizedBox(height: 16),
              Text(
                'ไม่มีข้อมูล Check In',
                style: TextStyle(
                  fontSize: 16,
                  color: Colors.grey[600],
                ),
              ),
              SizedBox(height: 8),
              Text(
                'กรุณา Check In เพื่อดูข้อมูล',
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
        itemCount: checkIns.length,
        itemBuilder: (context, index) {
          final checkIn = checkIns[index];
          return buildCheckInCard(
            checkIn: checkIn,
            onTap: () => onTap(checkIn),
          );
        },
      ),
    );
  }

  // Build check-in card
  static Widget buildCheckInCard({
    required MapDataLocalCheckIN checkIn,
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
                      checkIn.displayFullname,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  Container(
                    padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: Colors.green[100],
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      'Check In',
                      style: TextStyle(
                        color: Colors.green[700],
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
              
              SizedBox(height: 8),
              
              // Check In info
              Row(
                children: [
                  Icon(Icons.check_circle, size: 16, color: Colors.green),
                  SizedBox(width: 4),
                  Text(
                    checkIn.displayCheckin,
                    style: TextStyle(fontSize: 14),
                  ),
                ],
              ),
              
              SizedBox(height: 4),
              
              // Location
              Row(
                children: [
                  Icon(Icons.location_on, size: 16, color: Colors.grey),
                  SizedBox(width: 4),
                  Expanded(
                    child: Text(
                      checkIn.displayLocation,
                      style: TextStyle(fontSize: 14, color: Colors.grey[600]),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
              
              SizedBox(height: 4),
              
              // Time
              Row(
                children: [
                  Icon(Icons.access_time, size: 16, color: Colors.grey),
                  SizedBox(width: 4),
                  Text(
                    checkIn.displayCheckinTime,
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
    required int totalCheckIns,
    required int todayCheckIns,
    required int thisWeekCheckIns,
  }) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'สถิติ Check In',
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
                    totalCheckIns.toString(),
                    Colors.blue,
                    Icons.check_circle,
                  ),
                ),
                Expanded(
                  child: _buildStatItem(
                    'วันนี้',
                    todayCheckIns.toString(),
                    Colors.green,
                    Icons.today,
                  ),
                ),
                Expanded(
                  child: _buildStatItem(
                    'สัปดาห์นี้',
                    thisWeekCheckIns.toString(),
                    Colors.orange,
                    Icons.date_range,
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