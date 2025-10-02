# First Weight Module

โมดูลสำหรับจัดการน้ำหนักแรกของถังขยะในระบบ TES Group

## ภาพรวม

โมดูล First Weight ใช้สำหรับบันทึกน้ำหนักแรกของถังขยะเมื่อมีการใช้งานครั้งแรก โดยมีการเชื่อมต่อกับ API backend และรองรับการทำงานแบบ offline

## โครงสร้างไฟล์

```
firstweight/
├── firstweight.page.dart              # หน้าหลักสำหรับบันทึกน้ำหนักแรก
├── firstweight.controller.dart        # Controller สำหรับจัดการ API calls
├── firstweight.model.dart             # Data model สำหรับน้ำหนักแรก
├── firstweight.component.dart         # Reusable UI components
├── hospitals/                         # โฟลเดอร์สำหรับจัดการโรงพยาบาล
│   ├── firstweight.hospital.page.dart
│   ├── firstweight.hospital.controller.dart
│   └── firstweight.hospital.model.dart
└── README.md                          # เอกสารนี้
```

## ฟีเจอร์หลัก

### 1. บันทึกน้ำหนักแรก
- กรอก QR Code ของถังขยะ
- กรอกน้ำหนักถัง (กิโลกรัม)
- บันทึกตำแหน่งปัจจุบัน
- ตรวจสอบความถูกต้องของข้อมูล

### 2. จัดการโรงพยาบาล
- แสดงรายการโรงพยาบาลในโซน
- ค้นหาโรงพยาบาล
- เลือกโรงพยาบาลสำหรับบันทึกข้อมูล

### 3. ดูประวัติ
- แสดงรายการน้ำหนักแรกที่บันทึกไว้
- ค้นหาตาม QR Code
- กรองตามวันที่

## การใช้งาน

### 1. เรียกใช้หน้าหลัก

```dart
import 'package:your_app/firstweight/firstweight.page.dart';

// เรียกใช้หน้าหลัก
FirstWeightPage(zoneid: 'ZONE001')
```

### 2. ใช้ Controller

```dart
import 'package:your_app/firstweight/firstweight.controller.dart';

// ดึงข้อมูลน้ำหนักแรก
var firstWeights = await FirstWeightController.getFirstWeights('ZONE001');

// บันทึกน้ำหนักแรก
var result = await FirstWeightController.submitFirstWeight(
  zoneid: 'ZONE001',
  qrcode: 'QR123456',
  tankweight: '50.5',
  location: 'ตำแหน่งปัจจุบัน',
);
```

### 3. ใช้ Model

```dart
import 'package:your_app/firstweight/firstweight.model.dart';

// สร้าง model จาก JSON
var firstWeight = FirstWeightModel.fromJson(jsonData);

// แปลงเป็น JSON
var json = firstWeight.toJson();

// ตรวจสอบความถูกต้อง
if (firstWeight.isValid) {
  // ข้อมูลถูกต้อง
}
```

## API Endpoints

### First Weight
- `GET /firstweight/zone/{zoneid}` - ดึงข้อมูลน้ำหนักแรกตามโซน
- `GET /firstweight/{id}` - ดึงข้อมูลน้ำหนักแรกตาม ID
- `POST /firstweight` - บันทึกน้ำหนักแรกใหม่
- `PUT /firstweight/{id}` - อัปเดตน้ำหนักแรก
- `DELETE /firstweight/{id}` - ลบน้ำหนักแรก
- `GET /firstweight/search` - ค้นหาน้ำหนักแรก
- `GET /firstweight/statistics/{zoneid}` - สถิติน้ำหนักแรก

### Hospitals
- `GET /firstweight/hospitals/zone/{zoneid}` - ดึงข้อมูลโรงพยาบาลตามโซน
- `GET /firstweight/hospitals/{id}` - ดึงข้อมูลโรงพยาบาลตาม ID
- `POST /firstweight/hospitals` - สร้างโรงพยาบาลใหม่
- `PUT /firstweight/hospitals/{id}` - อัปเดตโรงพยาบาล
- `DELETE /firstweight/hospitals/{id}` - ลบโรงพยาบาล
- `GET /firstweight/hospitals/search` - ค้นหาโรงพยาบาล
- `GET /firstweight/hospitals/nearby` - โรงพยาบาลใกล้เคียง

## Data Models

### FirstWeightModel
```dart
class FirstWeightModel {
  String? qrid;           // ID ของ QR Code
  String? seq;            // ลำดับ
  String? qrcode;         // QR Code
  String? tankweight;     // น้ำหนักถัง
  String? createdate;     // วันที่สร้าง
  String? zoneid;         // ID โซน
  String? location;       // ตำแหน่ง
  String? status;         // สถานะ
  String? updatedate;     // วันที่อัปเดต
}
```

### FirstWeightHospitalModel
```dart
class FirstWeightHospitalModel {
  String? onsiteid;       // ID สถานที่
  String? onsitename;     // ชื่อสถานที่
  String? zoneid;         // ID โซน
  String? hospitalname;   // ชื่อโรงพยาบาล
  String? id;             // ID
  String? address;        // ที่อยู่
  String? phone;          // เบอร์โทร
  String? email;          // อีเมล
  String? status;         // สถานะ
  String? createdate;     // วันที่สร้าง
  String? updatedate;     // วันที่อัปเดต
}
```

## UI Components

### FirstWeightComponent
- `buildQrCodeField()` - สร้างช่องกรอก QR Code
- `buildTankWeightField()` - สร้างช่องกรอกน้ำหนักถัง
- `buildFirstWeightListItem()` - สร้างรายการน้ำหนักแรก
- `buildFirstWeightList()` - สร้างรายการน้ำหนักแรกทั้งหมด
- `buildActionButtons()` - สร้างปุ่มดำเนินการ
- `buildHeader()` - สร้างส่วนหัว
- `buildLoadingWidget()` - สร้าง widget โหลดข้อมูล
- `buildErrorWidget()` - สร้าง widget แสดงข้อผิดพลาด
- `buildEmptyWidget()` - สร้าง widget เมื่อไม่มีข้อมูล
- `buildStatisticsCard()` - สร้างการ์ดสถิติ
- `buildSearchBar()` - สร้างช่องค้นหา

## การตรวจสอบข้อมูล

### FirstWeightController.validateFirstWeightData()
```dart
var errors = FirstWeightController.validateFirstWeightData(
  qrcode: 'QR123456',
  tankweight: '50.5',
);

if (errors.isEmpty) {
  // ข้อมูลถูกต้อง
} else {
  // แสดงข้อผิดพลาด
  print(errors);
}
```

### FirstWeightHospitalController.validateHospitalData()
```dart
var errors = FirstWeightHospitalController.validateHospitalData(
  onsiteid: 'SITE001',
  onsitename: 'โรงพยาบาล A',
  zoneid: 'ZONE001',
  hospitalname: 'โรงพยาบาล A',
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
  var result = await FirstWeightController.submitFirstWeight(
    zoneid: 'ZONE001',
    qrcode: 'QR123456',
    tankweight: '50.5',
  );
  
  if (result['success']) {
    // บันทึกสำเร็จ
    Services.showSuccessToast('บันทึกสำเร็จ');
  } else {
    // แสดงข้อผิดพลาด
    Services.showErrorToast(result['message']);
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
  http: ^1.1.0
  shared_preferences: ^2.2.2
  geolocator: ^10.1.0
  geocoding: ^2.1.1
  fluttertoast: ^8.2.4
```

### 2. ตั้งค่า Permissions
```xml
<!-- android/app/src/main/AndroidManifest.xml -->
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.ACCESS_FINE_LOCATION" />
<uses-permission android:name="android.permission.ACCESS_COARSE_LOCATION" />
```

## Best Practices

### 1. การจัดการ State
- ใช้ `setState()` สำหรับการอัปเดต UI
- ใช้ `isLoading` และ `errorMessage` สำหรับแสดงสถานะ
- ใช้ `dispose()` สำหรับทำความสะอาด resources

### 2. การจัดการข้อมูล
- ตรวจสอบข้อมูลก่อนส่งไปยัง API
- ใช้ try-catch สำหรับจัดการข้อผิดพลาด
- ใช้ null safety อย่างถูกต้อง

### 3. การออกแบบ UI
- ใช้ Material Design 3
- ใช้ `FirstWeightComponent` สำหรับ UI ที่ซ้ำกัน
- ใช้ `CircularProgressIndicator` สำหรับแสดงการโหลด
- ใช้ `SnackBar` หรือ `Toast` สำหรับแสดงข้อความ

### 4. การจัดการ API
- ใช้ `Services` class สำหรับ API calls
- ตรวจสอบ response status ก่อนใช้งาน
- ใช้ proper error handling

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ไม่สามารถเชื่อมต่อ API ได้**
   - ตรวจสอบ network connection
   - ตรวจสอบ API endpoint
   - ตรวจสอบ authentication

2. **ข้อมูลไม่แสดง**
   - ตรวจสอบ API response
   - ตรวจสอบ data parsing
   - ตรวจสอบ UI state

3. **Location ไม่ทำงาน**
   - ตรวจสอบ permissions
   - ตรวจสอบ GPS settings
   - ตรวจสอบ device location services

4. **QR Code Scanner ไม่ทำงาน**
   - ตรวจสอบ camera permissions
   - ตรวจสอบ mobile_scanner package
   - ตรวจสอบ device camera

### การ Debug

```dart
// เปิด debug mode
debugPrint('First Weight Data: ${firstWeight.toJson()}');

// ตรวจสอบ API response
print('API Response: ${response.body}');

// ตรวจสอบ location
print('Current Location: $_currentLocation');
```

## การอัปเดต

### Version 1.0.0
- เพิ่มฟีเจอร์บันทึกน้ำหนักแรก
- เพิ่มฟีเจอร์จัดการโรงพยาบาล
- เพิ่ม UI components
- เพิ่ม API integration

### การอัปเดตในอนาคต
- เพิ่ม QR Code scanner
- เพิ่ม offline support
- เพิ่ม data synchronization
- เพิ่ม advanced search
- เพิ่ม export functionality

## การสนับสนุน

หากพบปัญหาหรือต้องการความช่วยเหลือ กรุณาติดต่อทีมพัฒนา หรือสร้าง issue ใน repository
