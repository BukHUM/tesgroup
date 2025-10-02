# Factory Module

โมดูลสำหรับจัดการข้อมูลโรงงานในระบบ TES Group

## ภาพรวม

โมดูล Factory ใช้สำหรับจัดการข้อมูลโรงงานในระบบ รวมถึงการแสดงรายการ ค้นหา ดูรายละเอียด และจัดการข้อมูลโรงงานต่างๆ

## โครงสร้างไฟล์

```
factory/
├── factory.page.dart              # หน้าหลักสำหรับแสดงรายการโรงงาน
├── factory.controller.dart        # Controller สำหรับจัดการ API calls
├── factory.model.dart             # Data model สำหรับโรงงาน
├── factory.component.dart         # Reusable UI components
├── factorydtl/                    # โฟลเดอร์สำหรับรายละเอียดโรงงาน
│   └── factorydtl.page.dart       # หน้ารายละเอียดโรงงาน
└── README.md                      # เอกสารนี้
```

## ฟีเจอร์หลัก

### 1. แสดงรายการโรงงาน
- แสดงรายการโรงงานทั้งหมด
- ค้นหาโรงงานตามชื่อ รหัส หรือที่อยู่
- กรองตามโซนและสถานะ
- แสดงสถานะการใช้งาน

### 2. รายละเอียดโรงงาน
- แสดงข้อมูลโรงงานแบบละเอียด
- ข้อมูลการติดต่อ
- ข้อมูลตำแหน่งและพิกัด
- เปิดในแผนที่ (ถ้ามีพิกัด)

### 3. การจัดการข้อมูล
- เพิ่มโรงงานใหม่
- แก้ไขข้อมูลโรงงาน
- ลบโรงงาน
- ตรวจสอบรหัสโรงงานซ้ำ

## การใช้งาน

### 1. เรียกใช้หน้าหลัก

```dart
import 'package:your_app/factory/factory.page.dart';

// เรียกใช้หน้าหลัก
FactoryPage()
```

### 2. ใช้ Controller

```dart
import 'package:your_app/factory/factory.controller.dart';

// ดึงข้อมูลโรงงานทั้งหมด
var factories = await FactoryController.getFactories();

// ดึงข้อมูลโรงงานตาม ID
var factory = await FactoryController.getFactoryById('FACTORY001');

// ค้นหาโรงงาน
var searchResults = await FactoryController.searchFactories(
  query: 'โรงงาน A',
  zoneid: 'ZONE001',
  status: 'active',
);

// สร้างโรงงานใหม่
var result = await FactoryController.createFactory(
  factoryName: 'โรงงาน A',
  factoryCode: 'FACTORY001',
  address: '123 ถนน ABC',
  phone: '02-123-4567',
  email: 'contact@factory.com',
  contactPerson: 'นาย ก',
  zoneid: 'ZONE001',
);
```

### 3. ใช้ Model

```dart
import 'package:your_app/factory/factory.model.dart';

// สร้าง model จาก JSON
var factory = FactoryModel.fromJson(jsonData);

// แปลงเป็น JSON
var json = factory.toJson();

// ตรวจสอบความถูกต้อง
if (factory.isValid) {
  // ข้อมูลถูกต้อง
}

// ตรวจสอบพิกัด
if (factory.hasCoordinates) {
  // มีพิกัด
  var lat = factory.latitudeAsDouble;
  var lng = factory.longitudeAsDouble;
}
```

## API Endpoints

### Factories
- `GET /factories` - ดึงข้อมูลโรงงานทั้งหมด
- `GET /factories/{id}` - ดึงข้อมูลโรงงานตาม ID
- `GET /factories/zone/{zoneid}` - ดึงข้อมูลโรงงานตามโซน
- `GET /factories/search` - ค้นหาโรงงาน
- `POST /factories` - สร้างโรงงานใหม่
- `PUT /factories/{id}` - อัปเดตโรงงาน
- `DELETE /factories/{id}` - ลบโรงงาน
- `GET /factories/statistics` - สถิติโรงงาน
- `GET /factories/nearby` - โรงงานใกล้เคียง
- `GET /factories/check-code/{code}` - ตรวจสอบรหัสโรงงาน
- `GET /factories/code/{code}` - ดึงข้อมูลโรงงานตามรหัส

## Data Models

### FactoryModel
```dart
class FactoryModel {
  String? id;              // ID โรงงาน
  String? factoryName;     // ชื่อโรงงาน
  String? factoryCode;     // รหัสโรงงาน
  String? address;         // ที่อยู่
  String? phone;           // เบอร์โทร
  String? email;           // อีเมล
  String? contactPerson;   // ผู้ติดต่อ
  String? status;          // สถานะ
  String? createdate;      // วันที่สร้าง
  String? updatedate;      // วันที่อัปเดต
  String? zoneid;          // ID โซน
  String? latitude;        // ละติจูด
  String? longitude;       // ลองจิจูด
  String? description;     // คำอธิบาย
}
```

## UI Components

### FactoryComponent
- `buildFactoryListItem()` - สร้างรายการโรงงาน
- `buildFactoryList()` - สร้างรายการโรงงานทั้งหมด
- `buildSearchBar()` - สร้างช่องค้นหา
- `buildFilterSection()` - สร้างส่วนกรองข้อมูล
- `buildHeader()` - สร้างส่วนหัว
- `buildLoadingWidget()` - สร้าง widget โหลดข้อมูล
- `buildErrorWidget()` - สร้าง widget แสดงข้อผิดพลาด
- `buildEmptyWidget()` - สร้าง widget เมื่อไม่มีข้อมูล
- `buildFactoryDetailCard()` - สร้างการ์ดรายละเอียดโรงงาน
- `buildInfoRow()` - สร้างแถวข้อมูล
- `buildStatisticsCard()` - สร้างการ์ดสถิติ
- `buildActionButtons()` - สร้างปุ่มดำเนินการ

## การตรวจสอบข้อมูล

### FactoryController.validateFactoryData()
```dart
var errors = FactoryController.validateFactoryData(
  factoryName: 'โรงงาน A',
  factoryCode: 'FACTORY001',
  email: 'contact@factory.com',
  phone: '02-123-4567',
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
  var result = await FactoryController.createFactory(
    factoryName: 'โรงงาน A',
    factoryCode: 'FACTORY001',
  );
  
  if (result['success']) {
    // สร้างสำเร็จ
    Services.showSuccessToast('สร้างโรงงานสำเร็จ');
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
- ใช้ `FactoryComponent` สำหรับ UI ที่ซ้ำกัน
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

4. **Map ไม่เปิด**
   - ตรวจสอบพิกัดของโรงงาน
   - ตรวจสอบ map launcher package
   - ตรวจสอบ device map apps

### การ Debug

```dart
// เปิด debug mode
debugPrint('Factory Data: ${factory.toJson()}');

// ตรวจสอบ API response
print('API Response: ${response.body}');

// ตรวจสอบ location
print('Current Location: $_currentLocation');

// ตรวจสอบพิกัด
print('Factory Coordinates: ${factory.latitude}, ${factory.longitude}');
```

## การอัปเดต

### Version 1.0.0
- เพิ่มฟีเจอร์แสดงรายการโรงงาน
- เพิ่มฟีเจอร์รายละเอียดโรงงาน
- เพิ่มฟีเจอร์ค้นหาและกรองข้อมูล
- เพิ่ม UI components
- เพิ่ม API integration

### การอัปเดตในอนาคต
- เพิ่มฟีเจอร์เพิ่ม/แก้ไข/ลบโรงงาน
- เพิ่มฟีเจอร์ map integration
- เพิ่มฟีเจอร์ offline support
- เพิ่มฟีเจอร์ data synchronization
- เพิ่มฟีเจอร์ advanced search
- เพิ่มฟีเจอร์ export functionality

## การสนับสนุน

หากพบปัญหาหรือต้องการความช่วยเหลือ กรุณาติดต่อทีมพัฒนา หรือสร้าง issue ใน repository
