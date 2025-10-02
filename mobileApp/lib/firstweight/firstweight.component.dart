import 'package:flutter/material.dart';
import 'firstweight.model.dart';

class FirstWeightComponent {
  // Build QR Code input field
  static Widget buildQrCodeField({
    required TextEditingController controller,
    required String label,
    String? hintText,
    String? Function(String?)? validator,
    VoidCallback? onScanPressed,
    ValueChanged<String>? onChanged,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          controller: controller,
          decoration: InputDecoration(
            hintText: hintText ?? 'กรุณากรอก QR Code',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.qr_code),
            suffixIcon: onScanPressed != null
                ? IconButton(
                    onPressed: onScanPressed,
                    icon: Icon(Icons.qr_code_scanner),
                    tooltip: 'สแกน QR Code',
                  )
                : null,
          ),
          onChanged: onChanged,
          validator: validator,
        ),
      ],
    );
  }

  // Build tank weight input field
  static Widget buildTankWeightField({
    required TextEditingController controller,
    required String label,
    String? hintText,
    String? Function(String?)? validator,
    ValueChanged<String>? onChanged,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          controller: controller,
          keyboardType: TextInputType.number,
          decoration: InputDecoration(
            hintText: hintText ?? 'กรุณากรอกน้ำหนักถัง',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.scale),
            suffixText: 'กก.',
          ),
          onChanged: onChanged,
          validator: validator,
        ),
      ],
    );
  }

  // Build first weight list item
  static Widget buildFirstWeightListItem({
    required FirstWeightModel firstWeight,
    required VoidCallback onTap,
    Widget? trailing,
  }) {
    return Card(
      margin: EdgeInsets.symmetric(vertical: 4),
      child: ListTile(
        leading: CircleAvatar(
          backgroundColor: Colors.blue[100],
          child: Icon(Icons.scale, color: Colors.blue),
        ),
        title: Text(
          'QR Code: ${firstWeight.displayQrCode}',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        subtitle: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('น้ำหนัก: ${firstWeight.displayTankWeight}'),
            Text('วันที่: ${firstWeight.formattedDate}'),
            if (firstWeight.location != null)
              Text('ตำแหน่ง: ${firstWeight.displayLocation}'),
          ],
        ),
        trailing: trailing ?? Icon(Icons.arrow_forward_ios),
        onTap: onTap,
      ),
    );
  }

  // Build first weight list
  static Widget buildFirstWeightList({
    required List<FirstWeightModel> firstWeights,
    required Function(FirstWeightModel) onItemTap,
    Widget? emptyWidget,
    Widget? trailing,
  }) {
    if (firstWeights.isEmpty) {
      return emptyWidget ??
          Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.inbox, size: 64, color: Colors.grey),
                SizedBox(height: 16),
                Text('ไม่มีข้อมูลน้ำหนักแรก'),
              ],
            ),
          );
    }

    return ListView.builder(
      shrinkWrap: true,
      physics: NeverScrollableScrollPhysics(),
      itemCount: firstWeights.length,
      itemBuilder: (context, index) {
        final firstWeight = firstWeights[index];
        return buildFirstWeightListItem(
          firstWeight: firstWeight,
          onTap: () => onItemTap(firstWeight),
          trailing: trailing,
        );
      },
    );
  }

  // Build action buttons
  static Widget buildActionButtons({
    required VoidCallback onClear,
    required VoidCallback onSave,
    bool isSubmitting = false,
    String? clearText,
    String? saveText,
  }) {
    return Row(
      children: [
        Expanded(
          child: OutlinedButton.icon(
            onPressed: isSubmitting ? null : onClear,
            icon: Icon(Icons.clear),
            label: Text(clearText ?? 'ล้างข้อมูล'),
            style: OutlinedButton.styleFrom(
              foregroundColor: Colors.red,
              side: BorderSide(color: Colors.red),
            ),
          ),
        ),
        SizedBox(width: 16),
        Expanded(
          child: ElevatedButton.icon(
            onPressed: isSubmitting ? null : onSave,
            icon: isSubmitting
                ? SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                    ),
                  )
                : Icon(Icons.save),
            label: Text(isSubmitting ? 'กำลังบันทึก...' : (saveText ?? 'บันทึก')),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.blue,
              foregroundColor: Colors.white,
            ),
          ),
        ),
      ],
    );
  }

  // Build header section
  static Widget buildHeader({
    required String title,
    required String subtitle,
    String? zoneId,
    String? location,
    IconData? icon,
    Color? color,
  }) {
    return Container(
      padding: EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: (color ?? Colors.blue).withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: (color ?? Colors.blue).withValues(alpha: 0.3)),
      ),
      child: Column(
        children: [
          Icon(icon ?? Icons.scale, size: 48, color: color ?? Colors.blue),
          SizedBox(height: 8),
          Text(
            title,
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: (color ?? Colors.blue).withValues(alpha: 0.8),
            ),
          ),
          Text(
            subtitle,
            style: TextStyle(
              fontSize: 14,
              color: (color ?? Colors.blue).withValues(alpha: 0.6),
            ),
          ),
          if (zoneId != null) ...[
            SizedBox(height: 4),
            Text(
              'โซน: $zoneId',
              style: TextStyle(
                fontSize: 12,
                color: (color ?? Colors.blue).withValues(alpha: 0.6),
              ),
            ),
          ],
          if (location != null) ...[
            SizedBox(height: 8),
            Text(
              'ตำแหน่ง: $location',
              style: TextStyle(
                fontSize: 12,
                color: (color ?? Colors.blue).withValues(alpha: 0.6),
              ),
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
            message ?? 'กำลังโหลดข้อมูล...',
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
  }) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon ?? Icons.inbox, size: 64, color: color ?? Colors.grey),
          SizedBox(height: 16),
          Text(
            message ?? 'ไม่มีข้อมูล',
            style: TextStyle(fontSize: 16, color: color ?? Colors.grey),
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
            Icon(icon, size: 32, color: color ?? Colors.blue),
            SizedBox(height: 8),
            Text(
              value,
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: color ?? Colors.blue,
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

  // Build search bar
  static Widget buildSearchBar({
    required String hintText,
    required ValueChanged<String> onChanged,
    Widget? prefixIcon,
    Widget? suffixIcon,
  }) {
    return Container(
      padding: EdgeInsets.all(16),
      child: TextField(
        decoration: InputDecoration(
          hintText: hintText,
          prefixIcon: prefixIcon ?? Icon(Icons.search),
          suffixIcon: suffixIcon,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          filled: true,
          fillColor: Colors.grey[50],
        ),
        onChanged: onChanged,
      ),
    );
  }
}