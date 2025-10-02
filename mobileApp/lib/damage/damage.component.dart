import 'package:flutter/material.dart';
import 'damage.model.dart';

class DamageComponents {
  // Build damage level indicator
  static Widget buildDamageLevelIndicator(String? level) {
    Color color;
    IconData icon;
    String text;

    switch (level?.toLowerCase()) {
      case 'low':
        color = Colors.green;
        icon = Icons.check_circle;
        text = 'ต่ำ';
        break;
      case 'medium':
        color = Colors.orange;
        icon = Icons.warning;
        text = 'ปานกลาง';
        break;
      case 'high':
        color = Colors.red;
        icon = Icons.error;
        text = 'สูง';
        break;
      case 'critical':
        color = Colors.purple;
        icon = Icons.dangerous;
        text = 'วิกฤต';
        break;
      default:
        color = Colors.grey;
        icon = Icons.help;
        text = 'ไม่ระบุ';
    }

    return Container(
      padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 16, color: color),
          SizedBox(width: 4),
          Text(
            text,
            style: TextStyle(
              color: color,
              fontSize: 12,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }

  // Build damage type chip
  static Widget buildDamageTypeChip(String? type) {
    String displayType;
    IconData icon;

    switch (type?.toLowerCase()) {
      case 'crack':
        displayType = 'ร้าว';
        icon = Icons.crop_free;
        break;
      case 'dent':
        displayType = 'บุบ';
        icon = Icons.remove_circle;
        break;
      case 'rust':
        displayType = 'สนิม';
        icon = Icons.warning;
        break;
      case 'leak':
        displayType = 'รั่ว';
        icon = Icons.water_drop;
        break;
      case 'other':
        displayType = 'อื่นๆ';
        icon = Icons.more_horiz;
        break;
      default:
        displayType = 'ไม่ระบุ';
        icon = Icons.help;
    }

    return Chip(
      avatar: Icon(icon, size: 16),
      label: Text(displayType),
      backgroundColor: Colors.blue[50],
    );
  }

  // Build status chip
  static Widget buildStatusChip(String? status) {
    Color color;
    IconData icon;
    String text;

    switch (status?.toLowerCase()) {
      case 'reported':
        color = Colors.orange;
        icon = Icons.report;
        text = 'รายงานแล้ว';
        break;
      case 'pending':
        color = Colors.yellow[700]!;
        icon = Icons.pending;
        text = 'รอดำเนินการ';
        break;
      case 'fixed':
        color = Colors.green;
        icon = Icons.check_circle;
        text = 'แก้ไขแล้ว';
        break;
      case 'cancelled':
        color = Colors.red;
        icon = Icons.cancel;
        text = 'ยกเลิก';
        break;
      default:
        color = Colors.grey;
        icon = Icons.help;
        text = 'ไม่ระบุ';
    }

    return Container(
      padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 16, color: color),
          SizedBox(width: 4),
          Text(
            text,
            style: TextStyle(
              color: color,
              fontSize: 12,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }

  // Build damage card
  static Widget buildDamageCard({
    required DamageModel damage,
    required VoidCallback onTap,
    VoidCallback? onFix,
    VoidCallback? onDelete,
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
                      'QR Code: ${damage.displayQrcode}',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  buildDamageLevelIndicator(damage.damageLevel),
                ],
              ),
              
              SizedBox(height: 8),
              
              // Damage Type and Status
              Row(
                children: [
                  buildDamageTypeChip(damage.damageType),
                  SizedBox(width: 8),
                  buildStatusChip(damage.status),
                ],
              ),
              
              SizedBox(height: 8),
              
              // Description
              if (damage.damageDescription != null) ...[
                Text(
                  'คำอธิบาย: ${damage.displayDamageDescription}',
                  style: TextStyle(fontSize: 14),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                SizedBox(height: 8),
              ],
              
              // Location
              if (damage.location != null) ...[
                Row(
                  children: [
                    Icon(Icons.location_on, size: 16, color: Colors.grey),
                    SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        damage.displayLocation,
                        style: TextStyle(fontSize: 12, color: Colors.grey),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
                SizedBox(height: 8),
              ],
              
              // Date and Actions
              Row(
                children: [
                  Expanded(
                    child: Text(
                      'วันที่รายงาน: ${damage.formattedReportedDate}',
                      style: TextStyle(fontSize: 12, color: Colors.grey),
                    ),
                  ),
                  if (onFix != null && !damage.isFixed) ...[
                    IconButton(
                      onPressed: onFix,
                      icon: Icon(Icons.build, size: 20),
                      tooltip: 'แก้ไข',
                    ),
                  ],
                  if (onDelete != null) ...[
                    IconButton(
                      onPressed: onDelete,
                      icon: Icon(Icons.delete, size: 20, color: Colors.red),
                      tooltip: 'ลบ',
                    ),
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  // Build damage statistics card
  static Widget buildStatisticsCard({
    required int totalDamages,
    required int pendingDamages,
    required int fixedDamages,
    required int criticalDamages,
  }) {
    return Card(
      child: Padding(
        padding: EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'สถิติความเสียหาย',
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
                    totalDamages.toString(),
                    Colors.blue,
                    Icons.warning,
                  ),
                ),
                Expanded(
                  child: _buildStatItem(
                    'รอดำเนินการ',
                    pendingDamages.toString(),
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
                    'แก้ไขแล้ว',
                    fixedDamages.toString(),
                    Colors.green,
                    Icons.check_circle,
                  ),
                ),
                Expanded(
                  child: _buildStatItem(
                    'วิกฤต',
                    criticalDamages.toString(),
                    Colors.red,
                    Icons.dangerous,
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

  // Build damage form field
  static Widget buildDamageFormField({
    required String label,
    required String? value,
    required ValueChanged<String> onChanged,
    String? Function(String?)? validator,
    TextInputType? keyboardType,
    int? maxLines,
    List<String>? options,
  }) {
    if (options != null) {
      return DropdownButtonFormField<String>(
        initialValue: value,
        decoration: InputDecoration(
          labelText: label,
          border: OutlineInputBorder(),
        ),
        items: options.map((option) {
          return DropdownMenuItem(
            value: option,
            child: Text(option),
          );
        }).toList(),
        onChanged: (value) => onChanged(value ?? ''),
        validator: validator,
      );
    } else {
      return TextFormField(
        initialValue: value,
        decoration: InputDecoration(
          labelText: label,
          border: OutlineInputBorder(),
        ),
        onChanged: onChanged,
        validator: validator,
        keyboardType: keyboardType,
        maxLines: maxLines,
      );
    }
  }
}