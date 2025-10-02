# Hospitals Module

ระบบจัดการข้อมูลโรงพยาบาลสำหรับ TES Group Mobile Application

## ไฟล์ในโมดูล

### 1. `hospitals.page.dart`
หน้าหลักสำหรับการจัดการข้อมูลโรงพยาบาล

**ฟีเจอร์:**
- แสดงรายการโรงพยาบาล
- ค้นหาโรงพยาบาล
- เรียงลำดับข้อมูล
- แสดงรายละเอียดโรงพยาบาล
- เปิดแผนที่
- รีเฟรชข้อมูล
- แสดงตำแหน่งปัจจุบัน

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => HospitalsPage(),
  ),
);
```

### 2. `hospitals.controller.dart`
Controller สำหรับจัดการข้อมูลและ API calls

**ฟังก์ชันหลัก:**
- `getHospitals()` - ดึงรายการโรงพยาบาลทั้งหมด
- `getHospitalById()` - ดึงโรงพยาบาลตาม ID
- `searchHospitals()` - ค้นหาโรงพยาบาล
- `getHospitalsByFactory()` - ดึงโรงพยาบาลตามโรงงาน
- `getHospitalsByDateRange()` - ดึงโรงพยาบาลตามช่วงวันที่
- `getHospitalsNearLocation()` - ดึงโรงพยาบาลใกล้เคียง
- `createHospital()` - สร้างโรงพยาบาลใหม่
- `updateHospital()` - อัปเดตโรงพยาบาล
- `deleteHospital()` - ลบโรงพยาบาล
- `getHospitalStatistics()` - ดึงสถิติโรงพยาบาล
- `validateHospitalData()` - ตรวจสอบข้อมูลโรงพยาบาล
- `calculateDistance()` - คำนวณระยะทาง

**การใช้งาน:**
```dart
// ดึงรายการโรงพยาบาล
List<HospitalsModel> hospitals = await HospitalService.getHospitals();

// ค้นหาโรงพยาบาล
List<HospitalsModel> searchResults = await HospitalService.searchHospitals(
  query: 'โรงพยาบาล',
  factoryName: 'โรงงาน A',
);

// ดึงโรงพยาบาลใกล้เคียง
List<HospitalsModel> nearbyHospitals = await HospitalService.getHospitalsNearLocation(
  latitude: 13.7563,
  longitude: 100.5018,
  radiusKm: 10.0,
);

// สร้างโรงพยาบาลใหม่
Map<String, dynamic> result = await HospitalService.createHospital(
  hospitalName: 'โรงพยาบาล ABC',
  factoryName: 'โรงงาน XYZ',
  docDate: '2024-01-01',
  orderNo: 'ORD001',
  refNo: 'REF001',
  facLat: '13.7563',
  facLong: '100.5018',
);
```

### 3. `hospitals.model.dart`
Models สำหรับข้อมูลโรงพยาบาล

**Models:**
- `HospitalsModel` - ข้อมูลโรงพยาบาล

**Properties:**
- `hospitalname` - ชื่อโรงพยาบาล
- `docdate` - วันที่เอกสาร
- `orderno` - หมายเลขคำสั่ง
- `refno` - หมายเลขอ้างอิง
- `factoryname` - ชื่อโรงงาน
- `faclat` - ละติจูด
- `faclong` - ลองจิจูด

**Methods:**
- `toJson()` - แปลงเป็น JSON
- `fromJson()` - สร้างจาก JSON
- `toJsonList()` - แปลง list เป็น JSON
- `fromJsonList()` - สร้าง list จาก JSON
- `latitude` - ได้ละติจูดเป็น double
- `longitude` - ได้ลองจิจูดเป็น double
- `hasValidCoordinates` - ตรวจสอบว่ามีพิกัดที่ถูกต้อง
- `formattedDate` - วันที่ที่จัดรูปแบบแล้ว
- `displayName` - ชื่อที่แสดง
- `factoryDisplayName` - ชื่อโรงงานที่แสดง
- `orderDisplay` - หมายเลขคำสั่งที่แสดง
- `refDisplay` - หมายเลขอ้างอิงที่แสดง
- `coordinatesDisplay` - พิกัดที่แสดง

**การใช้งาน:**
```dart
// สร้าง model จาก JSON
HospitalsModel hospital = HospitalsModel.fromJson(jsonData);

// แปลงเป็น JSON
Map<String, dynamic> json = hospital.toJson();

// ตรวจสอบพิกัด
if (hospital.hasValidCoordinates) {
  print('พิกัด: ${hospital.coordinatesDisplay}');
}

// แสดงชื่อ
print('โรงพยาบาล: ${hospital.displayName}');
```

## API Endpoints

### GET `/api/hospitals`
ดึงรายการโรงพยาบาลทั้งหมด

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "hospitalname": "โรงพยาบาล ABC",
      "factoryname": "โรงงาน XYZ",
      "docdate": "2024-01-01",
      "orderno": "ORD001",
      "refno": "REF001",
      "faclat": "13.7563",
      "faclong": "100.5018"
    }
  ]
}
```

### GET `/api/hospitals/{id}`
ดึงโรงพยาบาลตาม ID

**Response:**
```json
{
  "fnsuccess": true,
  "data": {
    "hospitalname": "โรงพยาบาล ABC",
    "factoryname": "โรงงาน XYZ",
    "docdate": "2024-01-01",
    "orderno": "ORD001",
    "refno": "REF001",
    "faclat": "13.7563",
    "faclong": "100.5018"
  }
}
```

### GET `/api/hospitals/search`
ค้นหาโรงพยาบาล

**Query Parameters:**
- `q` - คำค้นหา
- `factory` - ชื่อโรงงาน
- `date_from` - วันที่เริ่มต้น
- `date_to` - วันที่สิ้นสุด

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "hospitalname": "โรงพยาบาล ABC",
      "factoryname": "โรงงาน XYZ",
      "docdate": "2024-01-01",
      "orderno": "ORD001",
      "refno": "REF001",
      "faclat": "13.7563",
      "faclong": "100.5018"
    }
  ]
}
```

### GET `/api/hospitals/factory/{factoryName}`
ดึงโรงพยาบาลตามโรงงาน

### GET `/api/hospitals/date-range`
ดึงโรงพยาบาลตามช่วงวันที่

**Query Parameters:**
- `date_from` - วันที่เริ่มต้น
- `date_to` - วันที่สิ้นสุด

### GET `/api/hospitals/nearby`
ดึงโรงพยาบาลใกล้เคียง

**Query Parameters:**
- `lat` - ละติจูด
- `lng` - ลองจิจูด
- `radius` - รัศมี (กิโลเมตร)

### POST `/api/hospitals`
สร้างโรงพยาบาลใหม่

**Request:**
```json
{
  "hospitalname": "โรงพยาบาล ABC",
  "factoryname": "โรงงาน XYZ",
  "docdate": "2024-01-01",
  "orderno": "ORD001",
  "refno": "REF001",
  "faclat": "13.7563",
  "faclong": "100.5018",
  "created_at": "2024-01-01T00:00:00Z"
}
```

**Response:**
```json
{
  "fnsuccess": true,
  "message": "สร้างโรงพยาบาลสำเร็จ",
  "data": {
    "id": "1"
  }
}
```

### PUT `/api/hospitals/{id}`
อัปเดตโรงพยาบาล

### DELETE `/api/hospitals/{id}`
ลบโรงพยาบาล

### GET `/api/hospitals/statistics`
ดึงสถิติโรงพยาบาล

## การใช้งานในแอพ

1. **เพิ่ม import:**
```dart
import 'hospitals/hospitals.page.dart';
import 'hospitals/hospitals.controller.dart';
import 'hospitals/hospitals.model.dart';
```

2. **เรียกใช้หน้า:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => HospitalsPage(),
  ),
);
```

3. **ใช้ Controller:**
```dart
// ดึงข้อมูล
List<HospitalsModel> hospitals = await HospitalService.getHospitals();

// ค้นหา
List<HospitalsModel> results = await HospitalService.searchHospitals(
  query: 'โรงพยาบาล',
);

// สร้างใหม่
Map<String, dynamic> result = await HospitalService.createHospital(
  hospitalName: 'โรงพยาบาล ABC',
  factoryName: 'โรงงาน XYZ',
);
```

## ฟีเจอร์พิเศษ

### การค้นหา
- ค้นหาตามชื่อโรงพยาบาล
- ค้นหาตามชื่อโรงงาน
- ค้นหาตามหมายเลขคำสั่ง
- ค้นหาตามหมายเลขอ้างอิง

### การเรียงลำดับ
- เรียงตามชื่อโรงพยาบาล
- เรียงตามวันที่
- เรียงตามหมายเลขคำสั่ง
- เรียงตามโรงงาน

### การแสดงผล
- แสดงรายการในรูปแบบ Card
- แสดงรายละเอียดใน Dialog
- แสดงตำแหน่งปัจจุบัน
- รองรับการรีเฟรช

### การจัดการข้อมูล
- รองรับการสร้างใหม่
- รองรับการอัปเดต
- รองรับการลบ
- รองรับการค้นหา

## การตั้งค่า

### Form Validation
```dart
Map<String, String> errors = HospitalService.validateHospitalData(
  hospitalName: hospitalName,
  factoryName: factoryName,
);
```

### Error Handling
```dart
try {
  List<HospitalsModel> hospitals = await HospitalService.getHospitals();
  // ใช้งานข้อมูล
} catch (e) {
  // จัดการ error
  print('Error: $e');
}
```

### Distance Calculation
```dart
double distance = HospitalService.calculateDistance(
  lat1: 13.7563,
  lng1: 100.5018,
  lat2: 13.7563,
  lng2: 100.5018,
);
```

## Best Practices

1. **ตรวจสอบข้อมูลก่อนส่ง** - ใช้ `validateHospitalData()`
2. **แสดง loading state** - ใช้ `CircularProgressIndicator`
3. **จัดการ error** - ใช้ `Services.showErrorToast()`
4. **ตรวจสอบ response** - ตรวจสอบ `fnsuccess` ก่อนใช้งาน
5. **ใช้ GPS** - ตรวจสอบตำแหน่งก่อนแสดงข้อมูล
6. **จัดการการค้นหา** - ใช้ debounce สำหรับการค้นหา
7. **จัดการการเรียงลำดับ** - เก็บ state ของการเรียงลำดับ

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ไม่สามารถโหลดข้อมูลได้**
   - ตรวจสอบ API endpoint
   - ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต

2. **ค้นหาไม่พบผลลัพธ์**
   - ตรวจสอบคำค้นหา
   - ตรวจสอบการกรองข้อมูล

3. **ไม่สามารถแสดงแผนที่ได้**
   - ตรวจสอบพิกัด
   - ตรวจสอบการตั้งค่าแผนที่

4. **GPS ไม่ทำงาน**
   - ตรวจสอบสิทธิ์ตำแหน่ง
   - ตรวจสอบการเปิด GPS

5. **การเรียงลำดับไม่ทำงาน**
   - ตรวจสอบข้อมูลที่เรียง
   - ตรวจสอบการอัปเดต state

## License

© 2024 TES Group. All rights reserved.
