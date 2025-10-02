import 'package:flutter/material.dart';
import 'factory.model.dart';

class FactoryComponent {
  // Build factory list item
  static Widget buildFactoryListItem({
    required FactoryModel factory,
    required VoidCallback onTap,
    Widget? trailing,
  }) {
    return Card(
      margin: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: Colors.orange[100],
          child: Icon(Icons.factory, color: Colors.orange),
        ),
        title: Text(
          factory.displayFactoryName,
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('รหัส: ${factory.displayFactoryCode}'),
            if (factory.address != null)
              Text('ที่อยู่: ${factory.displayAddress}'),
            if (factory.contactPerson != null)
              Text('ผู้ติดต่อ: ${factory.displayContactPerson}'),
            if (factory.zoneid != null)
              Text('โซน: ${factory.displayZoneId}'),
          ],
        ),
        trailing: trailing ?? Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.arrow_forward_ios, size: 16),
            if (factory.status != null)
              Container(
                padding: EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: factory.status == 'active' ? Colors.green : Colors.red,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  factory.status == 'active' ? 'ใช้งาน' : 'ไม่ใช้งาน',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 10,
                  ),
                ),
              ),
          ],
        ),
        onTap: onTap,
      ),
    );
  }

  // Build factory list
  static Widget buildFactoryList({
    required List<FactoryModel> factories,
    required Function(FactoryModel) onItemTap,
    Widget? emptyWidget,
    Widget? trailing,
  }) {
    if (factories.isEmpty) {
      return emptyWidget ??
          Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.factory, size: 64, color: Colors.grey),
                SizedBox(height: 16),
                Text('ไม่มีข้อมูลโรงงาน'),
              ],
            ),
          );
    }

    return ListView.builder(
      itemCount: factories.length,
      itemBuilder: (context, index) {
        final factory = factories[index];
        return buildFactoryListItem(
          factory: factory,
          onTap: () => onItemTap(factory),
          trailing: trailing,
        );
      },
    );
  }

  // Build search bar
  static Widget buildSearchBar({
    required String hintText,
    required ValueChanged<String> onChanged,
    String? value,
    Widget? suffixIcon,
  }) {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: hintText,
          prefixIcon: Icon(Icons.search),
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          filled: true,
          fillColor: Colors.grey[50],
          suffixIcon: suffixIcon,
        ),
        onChanged: onChanged,
        controller: value != null ? TextEditingController(text: value) : null,
      ),
    );
  }

  // Build filter section
  static Widget buildFilterSection({
    required String selectedZone,
    required String selectedStatus,
    required ValueChanged<String> onZoneChanged,
    required ValueChanged<String> onStatusChanged,
    List<String>? zoneOptions,
    List<String>? statusOptions,
  }) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        children: [
          Expanded(
            child: DropdownButtonFormField<String>(
              initialValue: selectedZone,
              decoration: InputDecoration(
                labelText: 'โซน',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: (zoneOptions ?? ['all', 'ZONE001', 'ZONE002', 'ZONE003'])
                  .map((zone) => DropdownMenuItem(
                        value: zone,
                        child: Text(zone == 'all' ? 'ทั้งหมด' : zone),
                      ))
                  .toList(),
              onChanged: (value) => onZoneChanged(value ?? 'all'),
            ),
          ),
          SizedBox(width: 16),
          Expanded(
            child: DropdownButtonFormField<String>(
              initialValue: selectedStatus,
              decoration: InputDecoration(
                labelText: 'สถานะ',
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              ),
              items: (statusOptions ?? ['all', 'active', 'inactive'])
                  .map((status) => DropdownMenuItem(
                        value: status,
                        child: Text(status == 'all' ? 'ทั้งหมด' : 
                                   status == 'active' ? 'ใช้งาน' : 'ไม่ใช้งาน'),
                      ))
                  .toList(),
              onChanged: (value) => onStatusChanged(value ?? 'all'),
            ),
          ),
        ],
      ),
    );
  }

  // Build header section
  static Widget buildHeader({
    required String title,
    required String subtitle,
    String? location,
    IconData? icon,
    Color? color,
  }) {
    return Container(
      padding: EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: (color ?? Colors.orange).withValues(alpha: 0.1),
        border: Border(bottom: BorderSide(color: (color ?? Colors.orange).withValues(alpha: 0.3))),
      ),
      child: Column(
        children: [
          Icon(icon ?? Icons.factory, size: 48, color: color ?? Colors.orange),
          SizedBox(height: 8),
          Text(
            title,
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: (color ?? Colors.orange).withValues(alpha: 0.8),
            ),
          ),
          Text(
            subtitle,
            style: TextStyle(
              fontSize: 14,
              color: (color ?? Colors.orange).withValues(alpha: 0.6),
            ),
          ),
          if (location != null) ...[
            SizedBox(height: 8),
            Text(
              'ตำแหน่ง: $location',
              style: TextStyle(
                fontSize: 12,
                color: (color ?? Colors.orange).withValues(alpha: 0.6),
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ],
      ),
    );
  }

  // Build loading widget
  static Widget buildLoadingWidget({
    String? message,
    Color? color,
  }) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          CircularProgressIndicator(color: color),
          SizedBox(height: 16),
          Text(
            message ?? 'กำลังโหลดข้อมูลโรงงาน...',
            style: TextStyle(color: color),
          ),
        ],
      ),
    );
  }

  // Build error widget
  static Widget buildErrorWidget({
    required String message,
    required VoidCallback onRetry,
    String? retryText,
  }) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.error_outline, size: 64, color: Colors.red),
          SizedBox(height: 16),
          Text(
            message,
            style: TextStyle(fontSize: 16, color: Colors.red),
            textAlign: TextAlign.center,
          ),
          SizedBox(height: 16),
          ElevatedButton(
            onPressed: onRetry,
            child: Text(retryText ?? 'ลองใหม่'),
          ),
        ],
      ),
    );
  }

  // Build empty widget
  static Widget buildEmptyWidget({
    String? message,
    IconData? icon,
    Color? color,
    Widget? action,
  }) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon ?? Icons.factory, size: 64, color: color ?? Colors.grey),
          SizedBox(height: 16),
          Text(
            message ?? 'ไม่มีข้อมูลโรงงาน',
            style: TextStyle(fontSize: 16, color: color ?? Colors.grey),
          ),
          if (action != null) ...[
            SizedBox(height: 16),
            action,
          ],
        ],
      ),
    );
  }

  // Build factory detail card
  static Widget buildFactoryDetailCard({
    required FactoryModel factory,
    VoidCallback? onMapPressed,
  }) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          children: [
            Icon(Icons.factory, size: 64, color: Colors.orange),
            SizedBox(height: 16),
            Text(
              factory.displayFactoryName,
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
              ),
              textAlign: TextAlign.center,
            ),
            SizedBox(height: 8),
            Text(
              'รหัส: ${factory.displayFactoryCode}',
              style: TextStyle(
                fontSize: 16,
                color: Colors.grey[600],
              ),
            ),
            if (factory.status != null) ...[
              SizedBox(height: 8),
              Container(
                padding: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                decoration: BoxDecoration(
                  color: factory.status == 'active' ? Colors.green : Colors.red,
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Text(
                  factory.status == 'active' ? 'ใช้งาน' : 'ไม่ใช้งาน',
                  style: TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // Build info row
  static Widget buildInfoRow(IconData icon, String label, String? value) {
    return Padding(
      padding: EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 20, color: Colors.grey[600]),
          SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontWeight: FontWeight.bold,
                    color: Colors.grey[700],
                  ),
                ),
                Text(
                  value ?? 'ไม่ระบุ',
                  style: TextStyle(
                    color: Colors.grey[600],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // Build statistics card
  static Widget buildStatisticsCard({
    required String title,
    required String value,
    required IconData icon,
    Color? color,
    String? subtitle,
  }) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          children: [
            Icon(icon, size: 32, color: color ?? Colors.orange),
            SizedBox(height: 8),
            Text(
              value,
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: color ?? Colors.orange,
              ),
            ),
            Text(
              title,
              style: TextStyle(
                fontSize: 14,
                color: Colors.grey[600],
              ),
              textAlign: TextAlign.center,
            ),
            if (subtitle != null) ...[
              SizedBox(height: 4),
              Text(
                subtitle,
                style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey[500],
                ),
                textAlign: TextAlign.center,
              ),
            ],
          ],
        ),
      ),
    );
  }

  // Build action buttons
  static Widget buildActionButtons({
    required VoidCallback onRefresh,
    VoidCallback? onAdd,
    VoidCallback? onFilter,
    bool isRefreshing = false,
  }) {
    return Row(
      children: [
        IconButton(
          onPressed: isRefreshing ? null : onRefresh,
          icon: isRefreshing
              ? SizedBox(
                  width: 20,
                  height: 20,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : Icon(Icons.refresh),
          tooltip: 'รีเฟรช',
        ),
        if (onAdd != null)
          IconButton(
            onPressed: onAdd,
            icon: Icon(Icons.add),
            tooltip: 'เพิ่มโรงงาน',
          ),
        if (onFilter != null)
          IconButton(
            onPressed: onFilter,
            icon: Icon(Icons.filter_list),
            tooltip: 'กรองข้อมูล',
          ),
      ],
    );
  }
}
