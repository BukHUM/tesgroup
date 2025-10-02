# Employee Scan Module

โมดูลสำหรับจัดการการสแกนพนักงานในระบบ TES Group

## ภาพรวม

โมดูล Employee Scan ใช้สำหรับสแกน QR Code ของพนักงาน บันทึกข้อมูลการสแกน และจัดการข้อมูลพนักงานในระบบ

## โครงสร้างไฟล์

```
empscan/
├── empscan.page.dart              # หน้าหลักสำหรับแสดงรายการการสแกนพนักงาน
├── empscan.controller.dart        # Controller สำหรับจัดการ API calls
├── empscan.model.dart             # Data model สำหรับการสแกนพนักงาน
├── scanQrEmp.dart                 # หน้าสแกน QR Code พนักงาน
└── README.md                      # เอกสารนี้
```

## ฟีเจอร์หลัก

### 1. สแกน QR Code พนักงาน
- สแกน QR Code ด้วยกล้อง
- กรอกรหัสพนักงานด้วยตนเอง
- เปิด/ปิดไฟฉาย
- สลับกล้องหน้า/หลัง

### 2. แสดงรายการการสแกน
- แสดงรายการการสแกนพนักงานทั้งหมด
- ค้นหาตามชื่อ รหัส หรือแผนก
- กรองตามแผนกและสถานะ
- แสดงสถานะการสแกน

### 3. จัดการข้อมูลพนักงาน
- บันทึกข้อมูลการสแกน
- ตรวจสอบข้อมูลพนักงาน
- บันทึกตำแหน่งปัจจุบัน
- จัดการลายเซ็น

## การใช้งาน

### 1. เรียกใช้หน้าหลัก

```dart
import 'package:your_app/empscan/empscan.page.dart';

// เรียกใช้หน้าหลัก
EmpScan(parameters: {'userId': 'USER001'})
```

### 2. ใช้ Controller

```dart
import 'package:your_app/empscan/empscan.controller.dart';

// ดึงข้อมูลการสแกนพนักงานทั้งหมด
var empScans = await EmpScanController.getEmpScans();

// สแกนพนักงาน
var result = await EmpScanController.submitEmpScan(
  empId: 'EMP001',
  location: 'ตำแหน่งปัจจุบัน',
  notes: 'สแกนจาก QR Code',
);

// ค้นหาการสแกนพนักงาน
var searchResults = await EmpScanController.searchEmpScans(
  query: 'นาย ก',
  department: 'IT',
  status: 'scanned',
);
```

### 3. ใช้ Model

```dart
import 'package:your_app/empscan/empscan.model.dart';

// สร้าง model จาก JSON
var empScan = EmpScanModel.fromJson(jsonData);

// แปลงเป็น JSON
var json = empScan.toJson();

// ตรวจสอบความถูกต้อง
if (empScan.isValid) {
  // ข้อมูลถูกต้อง
}

// ดูชื่อเต็ม
print(empScan.fullName);

// ดูสถานะลายเซ็น
print(empScan.signatureStatus);
```

## API Endpoints

### Employee Scans
- `GET /empscan` - ดึงข้อมูลการสแกนพนักงานทั้งหมด
- `GET /empscan/{id}` - ดึงข้อมูลการสแกนพนักงานตาม ID
- `GET /empscan/employee/{empId}` - ดึงข้อมูลการสแกนพนักงานตามรหัสพนักงาน
- `GET /empscan/search` - ค้นหาการสแกนพนักงาน
- `POST /empscan` - ส่งข้อมูลการสแกนพนักงาน
- `PUT /empscan/{id}` - อัปเดตการสแกนพนักงาน
- `DELETE /empscan/{id}` - ลบการสแกนพนักงาน
- `GET /empscan/statistics` - สถิติการสแกนพนักงาน
- `GET /empscan/qr/{qrCode}` - ดึงข้อมูลพนักงานตาม QR Code
- `GET /empscan/check-employee/{empId}` - ตรวจสอบพนักงาน
- `GET /empscan/recent` - การสแกนล่าสุด
- `GET /empscan/date-range` - การสแกนตามช่วงวันที่

## Data Models

### EmpScanModel
```dart
class EmpScanModel {
  String? prename;           // คำนำหน้า
  String? localname;         // ชื่อ
  String? scandate;          // วันที่สแกน
  String? tessignname;       // ลายเซ็น TES
  String? hossignname;       // ลายเซ็น HOS
  String? facsignname;       // ลายเซ็น FAC
  String? empid;             // รหัสพนักงาน
  String? empname;           // ชื่อพนักงาน
  String? empcode;           // รหัสพนักงาน
  String? department;        // แผนก
  String? position;          // ตำแหน่ง
  String? status;            // สถานะ
  String? createdate;        // วันที่สร้าง
  String? updatedate;        // วันที่อัปเดต
  String? location;          // ตำแหน่ง
  String? notes;             // หมายเหตุ
}
```

### ResultTransectionEMP
```dart
class ResultTransectionEMP {
  String? transactionId;     // ID การทำรายการ
  String? empId;             // รหัสพนักงาน
  String? empName;           // ชื่อพนักงาน
  String? scanDate;          // วันที่สแกน
  String? status;            // สถานะ
  String? message;           // ข้อความ
  Map<String, dynamic>? data; // ข้อมูลเพิ่มเติม
}
```

## การใช้งาน QR Scanner

### 1. เรียกใช้หน้าสแกน

```dart
import 'package:your_app/empscan/scanQrEmp.dart';

// เรียกใช้หน้าสแกน
ScanQrEmp(parameters: {'userId': 'USER001'})
```

### 2. ตั้งค่า Permissions

```xml
<!-- android/app/src/main/AndroidManifest.xml -->
<uses-permission android:name="android.permission.CAMERA" />
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.ACCESS_FINE_LOCATION" />
<uses-permission android:name="android.permission.ACCESS_COARSE_LOCATION" />
```

### 3. ตั้งค่า Dependencies

```yaml
dependencies:
  flutter:
    sdk: flutter
  mobile_scanner: ^3.5.6
  http: ^1.1.0
  shared_preferences: ^2.2.2
  geolocator: ^10.1.0
  geocoding: ^2.1.1
  fluttertoast: ^8.2.4
```

## การตรวจสอบข้อมูล

### EmpScanController.validateEmpScanData()
```dart
var errors = EmpScanController.validateEmpScanData(
  empId: 'EMP001',
  location: 'ตำแหน่งปัจจุบัน',
  notes: 'หมายเหตุ',
);

if (errors.isEmpty) {
  // ข้อมูลถูกต้อง
} else {
  // แสดงข้อผิดพลาด
  print(errors);
}
```

## การจัดการข้อผิดพลาด

### Error Handling
```dart
try {
  var result = await EmpScanController.submitEmpScan(
    empId: 'EMP001',
    location: 'ตำแหน่งปัจจุบัน',
  );
  
  if (result.isSuccess) {
    // สแกนสำเร็จ
    Services.showSuccessToast('สแกนพนักงานสำเร็จ');
  } else {
    // แสดงข้อผิดพลาด
    Services.showErrorToast(result.message);
  }
} catch (e) {
  // จัดการข้อผิดพลาด
  Services.showErrorToast('เกิดข้อผิดพลาด: ${e.toString()}');
}
```

## การตั้งค่า

### 1. เพิ่ม Dependencies
```yaml
dependencies:
  flutter:
    sdk: flutter
  mobile_scanner: ^3.5.6
  http: ^1.1.0
  shared_preferences: ^2.2.2
  geolocator: ^10.1.0
  geocoding: ^2.1.1
  fluttertoast: ^8.2.4
```

### 2. ตั้งค่า Permissions
```xml
<!-- android/app/src/main/AndroidManifest.xml -->
<uses-permission android:name="android.permission.CAMERA" />
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.ACCESS_FINE_LOCATION" />
<uses-permission android:name="android.permission.ACCESS_COARSE_LOCATION" />
```

### 3. ตั้งค่า iOS
```xml
<!-- ios/Runner/Info.plist -->
<key>NSCameraUsageDescription</key>
<string>This app needs camera access to scan QR codes</string>
<key>NSLocationWhenInUseUsageDescription</key>
<string>This app needs location access to record scan location</string>
```

## Best Practices

### 1. การจัดการ State
- ใช้ `setState()` สำหรับการอัปเดต UI
- ใช้ `isLoading` และ `isProcessing` สำหรับแสดงสถานะ
- ใช้ `dispose()` สำหรับทำความสะอาด resources

### 2. การจัดการข้อมูล
- ตรวจสอบข้อมูลก่อนส่งไปยัง API
- ใช้ try-catch สำหรับจัดการข้อผิดพลาด
- ใช้ null safety อย่างถูกต้อง

### 3. การออกแบบ UI
- ใช้ Material Design 3
- ใช้ `CircularProgressIndicator` สำหรับแสดงการโหลด
- ใช้ `SnackBar` หรือ `Toast` สำหรับแสดงข้อความ
- ใช้ overlay สำหรับแสดงการสแกน

### 4. การจัดการ Camera
- ตรวจสอบ camera permissions
- ใช้ `MobileScannerController` สำหรับควบคุมกล้อง
- ใช้ `dispose()` สำหรับปิดกล้อง
- ใช้ overlay สำหรับแสดงพื้นที่สแกน

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ไม่สามารถเชื่อมต่อ API ได้**
   - ตรวจสอบ network connection
   - ตรวจสอบ API endpoint
   - ตรวจสอบ authentication

2. **กล้องไม่ทำงาน**
   - ตรวจสอบ camera permissions
   - ตรวจสอบ device camera
   - ตรวจสอบ mobile_scanner package

3. **QR Code ไม่สแกนได้**
   - ตรวจสอบแสงสว่าง
   - ตรวจสอบระยะห่าง
   - ตรวจสอบคุณภาพ QR Code

4. **Location ไม่ทำงาน**
   - ตรวจสอบ permissions
   - ตรวจสอบ GPS settings
   - ตรวจสอบ device location services

### การ Debug

```dart
// เปิด debug mode
debugPrint('Emp Scan Data: ${empScan.toJson()}');

// ตรวจสอบ API response
print('API Response: ${response.body}');

// ตรวจสอบ location
print('Current Location: $_currentLocation');

// ตรวจสอบ QR Code
print('Scanned QR Code: $qrCode');
```

## การอัปเดต

### Version 1.0.0
- เพิ่มฟีเจอร์สแกน QR Code พนักงาน
- เพิ่มฟีเจอร์แสดงรายการการสแกน
- เพิ่มฟีเจอร์ค้นหาและกรองข้อมูล
- เพิ่มฟีเจอร์บันทึกตำแหน่ง
- เพิ่ม UI components
- เพิ่ม API integration

### การอัปเดตในอนาคต
- เพิ่มฟีเจอร์ offline support
- เพิ่มฟีเจอร์ data synchronization
- เพิ่มฟีเจอร์ advanced search
- เพิ่มฟีเจอร์ export functionality
- เพิ่มฟีเจอร์ batch scanning
- เพิ่มฟีเจอร์ analytics

## การสนับสนุน

หากพบปัญหาหรือต้องการความช่วยเหลือ กรุณาติดต่อทีมพัฒนา หรือสร้าง issue ใน repository
