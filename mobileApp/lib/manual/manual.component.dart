import 'package:flutter/material.dart';
import 'manual.model.dart';

class ManualComponent {
  // Build POS dropdown widget
  static Widget buildPOSDropdown({
    required String? value,
    required List<ManualAllPOSModel> items,
    required Function(String?) onChanged,
    String? errorText,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'เลือก POS',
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
            prefixIcon: Icon(Icons.location_on),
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
              return 'กรุณาเลือก POS';
            }
            return null;
          },
        ),
      ],
    );
  }

  // Build QR Code field widget
  static Widget buildQrCodeField({
    required String? value,
    required Function(String) onChanged,
    String? errorText,
    VoidCallback? onScan,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'QR Code',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          initialValue: value,
          decoration: InputDecoration(
            hintText: 'กรุณากรอก QR Code',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.qr_code),
            suffixIcon: onScan != null
                ? IconButton(
                    onPressed: onScan,
                    icon: Icon(Icons.qr_code_scanner),
                    tooltip: 'สแกน QR Code',
                  )
                : null,
            errorText: errorText,
          ),
          onChanged: onChanged,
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

  // Build tank weight field widget
  static Widget buildTankWeightField({
    required String? value,
    required Function(String) onChanged,
    String? errorText,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'น้ำหนักถัง (กก.)',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        TextFormField(
          initialValue: value,
          keyboardType: TextInputType.number,
          decoration: InputDecoration(
            hintText: 'กรุณากรอกน้ำหนักถัง',
            border: OutlineInputBorder(),
            filled: true,
            fillColor: Colors.grey[50],
            prefixIcon: Icon(Icons.scale),
            suffixText: 'กก.',
            errorText: errorText,
          ),
          onChanged: onChanged,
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

  // Build type dropdown widget
  static Widget buildTypeDropdown({
    required String? value,
    required Function(String?) onChanged,
    String? errorText,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'ประเภทข้อมูล',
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
            prefixIcon: Icon(Icons.category),
          ),
          items: [
            DropdownMenuItem(value: 'hospital', child: Text('โรงพยาบาล')),
            DropdownMenuItem(value: 'factory', child: Text('โรงงาน')),
            DropdownMenuItem(value: 'tank', child: Text('ถัง')),
          ],
          onChanged: onChanged,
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

  // Build data dropdown widget
  static Widget buildDataDropdown({
    required String? value,
    required List<ManualDataModel> items,
    required Function(String?) onChanged,
    String? errorText,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'ข้อมูลรายการ',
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
            prefixIcon: Icon(Icons.list),
          ),
          items: items.map((item) {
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
          onChanged: onChanged,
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
    String loadingText = 'กำลังบันทึก...',
    String buttonText = 'บันทึก',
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
            : Icon(Icons.save),
        label: Text(isLoading ? loadingText : buttonText),
        style: ElevatedButton.styleFrom(
          backgroundColor: Colors.orange,
          foregroundColor: Colors.white,
        ),
      ),
    );
  }

  // Build clear button
  static Widget buildClearButton({
    required VoidCallback onPressed,
    bool isEnabled = true,
  }) {
    return SizedBox(
      height: 50,
      child: OutlinedButton.icon(
        onPressed: isEnabled ? onPressed : null,
        icon: Icon(Icons.clear),
        label: Text('ล้างข้อมูล'),
        style: OutlinedButton.styleFrom(
          foregroundColor: Colors.red,
          side: BorderSide(color: Colors.red),
        ),
      ),
    );
  }

  // Build header widget
  static Widget buildHeader({
    required String title,
    required String subtitle,
    IconData icon = Icons.settings,
    Color? iconColor,
  }) {
    return Container(
      padding: EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.orange[50],
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.orange[200]!),
      ),
      child: Column(
        children: [
          Icon(icon, size: 48, color: iconColor ?? Colors.orange),
          SizedBox(height: 8),
          Text(
            title,
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: Colors.orange[800],
            ),
          ),
          Text(
            subtitle,
            style: TextStyle(
              fontSize: 14,
              color: Colors.orange[600],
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

  // Build QR Code scanner button
  static Widget buildQrScannerButton({
    required VoidCallback onPressed,
    bool isEnabled = true,
  }) {
    return IconButton(
      onPressed: isEnabled ? onPressed : null,
      icon: Icon(Icons.qr_code_scanner),
      tooltip: 'สแกน QR Code',
      color: isEnabled ? Colors.blue : Colors.grey,
    );
  }

  // Build form section
  static Widget buildFormSection({
    required String title,
    required List<Widget> children,
    bool isRequired = false,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(
              title,
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            if (isRequired) ...[
              SizedBox(width: 4),
              Text(
                '*',
                style: TextStyle(fontSize: 18, color: Colors.red),
              ),
            ],
          ],
        ),
        SizedBox(height: 16),
        ...children,
      ],
    );
  }
}
