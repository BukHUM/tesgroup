import 'package:flutter/material.dart';
import 'reqchangepos.model.dart';

class ReqChangePosComponent {
  // Build type dropdown widget
  static Widget buildTypeDropdown({
    required String label,
    required String? value,
    required List<ReqChangePosAllNameModel> items,
    required Function(String?) onChanged,
    String? errorText,
  }) {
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
            errorText: errorText,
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

  // Build data dropdown widget
  static Widget buildDataDropdown({
    required String label,
    required String? value,
    required List<ReqChangePosReqDataModel> items,
    required Function(String?) onChanged,
    String? errorText,
  }) {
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
            errorText: errorText,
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

  // Build reason text field
  static Widget buildReasonField({
    required String? value,
    required Function(String) onChanged,
    String? errorText,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'เหตุผล',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          maxLines: 3,
          initialValue: value,
          decoration: InputDecoration(
            hintText: 'กรุณาระบุเหตุผลในการขอเปลี่ยนตำแหน่ง',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            errorText: errorText,
          ),
          onChanged: onChanged,
          validator: (value) {
            if (value == null || value.trim().isEmpty) {
              return 'กรุณาระบุเหตุผล';
            }
            return null;
          },
        ),
      ],
    );
  }

  // Build loading widget
  static Widget buildLoadingWidget({String message = 'กำลังโหลดข้อมูล...'}) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          CircularProgressIndicator(),
          SizedBox(height: 16),
          Text(message),
        ],
      ),
    );
  }

  // Build error widget
  static Widget buildErrorWidget({
    required String message,
    required VoidCallback onRetry,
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
            child: Text('ลองใหม่'),
          ),
        ],
      ),
    );
  }

  // Build empty state widget
  static Widget buildEmptyWidget({String message = 'ไม่มีข้อมูล'}) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.inbox, size: 64, color: Colors.grey),
          SizedBox(height: 16),
          Text(
            message,
            style: TextStyle(fontSize: 16, color: Colors.grey),
          ),
        ],
      ),
    );
  }

  // Build submit button
  static Widget buildSubmitButton({
    required bool isLoading,
    required VoidCallback onPressed,
    String loadingText = 'กำลังส่ง...',
    String buttonText = 'ส่งคำขอ',
  }) {
    return SizedBox(
      height: 50,
      child: ElevatedButton.icon(
        onPressed: isLoading ? null : onPressed,
        icon: isLoading
            ? SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                ),
              )
            : Icon(Icons.send),
        label: Text(isLoading ? loadingText : buttonText),
        style: ElevatedButton.styleFrom(
          backgroundColor: Colors.green,
          foregroundColor: Colors.white,
        ),
      ),
    );
  }

  // Build header widget
  static Widget buildHeader({
    required String title,
    required String subtitle,
    IconData icon = Icons.swap_horiz,
    Color? iconColor,
  }) {
    return Container(
      padding: EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.blue[50],
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.blue[200]!),
      ),
      child: Column(
        children: [
          Icon(icon, size: 48, color: iconColor ?? Colors.blue),
          SizedBox(height: 8),
          Text(
            title,
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: Colors.blue[800],
            ),
          ),
          Text(
            subtitle,
            style: TextStyle(
              fontSize: 14,
              color: Colors.blue[600],
            ),
          ),
        ],
      ),
    );
  }

  // Build info card
  static Widget buildInfoCard({
    required String title,
    required String content,
    IconData? icon,
    Color? backgroundColor,
    Color? textColor,
  }) {
    return Container(
      padding: EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: backgroundColor ?? Colors.grey[100],
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey[300]!),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (icon != null) ...[
            Row(
              children: [
                Icon(icon, color: textColor ?? Colors.grey[600]),
                SizedBox(width: 8),
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: textColor ?? Colors.grey[800],
                  ),
                ),
              ],
            ),
            SizedBox(height: 8),
          ] else ...[
            Text(
              title,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: textColor ?? Colors.grey[800],
              ),
            ),
            SizedBox(height: 4),
          ],
          Text(
            content,
            style: TextStyle(
              fontSize: 14,
              color: textColor ?? Colors.grey[700],
            ),
          ),
        ],
      ),
    );
  }
}
