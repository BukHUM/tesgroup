# Request Change Position Module

ระบบขอเปลี่ยนตำแหน่งสำหรับ TES Group Mobile Application

## ไฟล์ในโมดูล

### 1. `reqchangepos.page.dart`
หน้าหลักสำหรับการขอเปลี่ยนตำแหน่ง

**ฟีเจอร์:**
- เลือกประเภทและข้อมูลต้นทาง
- เลือกประเภทและข้อมูลปลายทาง
- ระบุเหตุผลในการขอเปลี่ยนตำแหน่ง
- ส่งคำขอไปยังระบบ
- แสดงสถานะการโหลดและ error handling

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => ReqChangePosPage(),
  ),
);
```

### 2. `reqchangepos.controller.dart`
Controller สำหรับจัดการข้อมูลและ API calls

**ฟังก์ชันหลัก:**
- `getFromTypes()` - ดึงประเภทข้อมูลต้นทาง
- `getToTypes()` - ดึงประเภทข้อมูลปลายทาง
- `getFromData(type)` - ดึงข้อมูลต้นทางตามประเภท
- `getToData(type)` - ดึงข้อมูลปลายทางตามประเภท
- `submitRequest()` - ส่งคำขอเปลี่ยนตำแหน่ง
- `getRequestHistory()` - ดึงประวัติคำขอ
- `cancelRequest()` - ยกเลิกคำขอ
- `validateRequestData()` - ตรวจสอบข้อมูลคำขอ

**การใช้งาน:**
```dart
// ดึงประเภทข้อมูลต้นทาง
List<ReqChangePosAllNameModel> fromTypes = 
    await ReqChangePosController.getFromTypes();

// ส่งคำขอ
Map<String, dynamic> result = await ReqChangePosController.submitRequest(
  fromType: 'hospital',
  fromId: '1',
  toType: 'factory',
  toId: '2',
  reason: 'ย้ายไปโรงงานใหม่',
);
```

### 3. `reqchangepos.model.dart`
Models สำหรับข้อมูลขอเปลี่ยนตำแหน่ง

**Models:**
- `ReqChangePosAllNameModel` - ประเภทข้อมูล
- `ReqChangePosReqDataModel` - ข้อมูลรายการ

**การใช้งาน:**
```dart
// สร้าง model จาก JSON
ReqChangePosAllNameModel type = ReqChangePosAllNameModel.fromJson(jsonData);

// แปลงเป็น JSON
Map<String, dynamic> json = type.toJson();

// สร้าง list จาก JSON
List<ReqChangePosAllNameModel> types = 
    ReqChangePosAllNameModel.fromJsonList(jsonList);
```

### 4. `reqchangepos.component.dart`
UI Components สำหรับหน้าขอเปลี่ยนตำแหน่ง

**Components:**
- `buildTypeDropdown()` - Dropdown สำหรับเลือกประเภท
- `buildDataDropdown()` - Dropdown สำหรับเลือกข้อมูล
- `buildReasonField()` - TextField สำหรับเหตุผล
- `buildLoadingWidget()` - Widget แสดงการโหลด
- `buildErrorWidget()` - Widget แสดง error
- `buildSubmitButton()` - ปุ่มส่งคำขอ
- `buildHeader()` - Header ของหน้า
- `buildInfoCard()` - Card แสดงข้อมูล

**การใช้งาน:**
```dart
// สร้าง dropdown สำหรับประเภท
Widget typeDropdown = ReqChangePosComponent.buildTypeDropdown(
  label: 'จากประเภท',
  value: selectedType,
  items: typeList,
  onChanged: (value) => setState(() => selectedType = value),
);
```

## API Endpoints

### GET `/api/reqchangepos/from-types`
ดึงประเภทข้อมูลต้นทาง

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "name": "โรงพยาบาล",
      "type": "hospital"
    }
  ]
}
```

### GET `/api/reqchangepos/to-types`
ดึงประเภทข้อมูลปลายทาง

### GET `/api/reqchangepos/from-data?type={type}`
ดึงข้อมูลต้นทางตามประเภท

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "data_type": "hospital",
      "data_id": "1",
      "data_name": "โรงพยาบาลกรุงเทพ",
      "qrcode": "QR001"
    }
  ]
}
```

### GET `/api/reqchangepos/to-data?type={type}`
ดึงข้อมูลปลายทางตามประเภท

### POST `/api/reqchangepos/submit`
ส่งคำขอเปลี่ยนตำแหน่ง

**Request:**
```json
{
  "from_type": "hospital",
  "from_id": "1",
  "to_type": "factory",
  "to_id": "2",
  "reason": "ย้ายไปโรงงานใหม่",
  "request_date": "2024-01-01T00:00:00Z"
}
```

**Response:**
```json
{
  "fnsuccess": true,
  "message": "ส่งคำขอสำเร็จ",
  "data": {
    "request_id": "12345"
  }
}
```

### GET `/api/reqchangepos/history`
ดึงประวัติคำขอ

### POST `/api/reqchangepos/cancel`
ยกเลิกคำขอ

## การใช้งานในแอพ

1. **เพิ่ม import:**
```dart
import 'reqchangepos/reqchangepos.page.dart';
import 'reqchangepos/reqchangepos.controller.dart';
```

2. **เรียกใช้หน้า:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => ReqChangePosPage(),
  ),
);
```

3. **ใช้ Controller:**
```dart
// ดึงข้อมูล
List<ReqChangePosAllNameModel> types = 
    await ReqChangePosController.getFromTypes();

// ส่งคำขอ
Map<String, dynamic> result = await ReqChangePosController.submitRequest(
  fromType: fromType,
  fromId: fromId,
  toType: toType,
  toId: toId,
  reason: reason,
);
```

## การตั้งค่า

### Form Validation
```dart
Map<String, String> errors = ReqChangePosController.validateRequestData(
  fromType: fromType,
  fromId: fromId,
  toType: toType,
  toId: toId,
  reason: reason,
);
```

### Error Handling
```dart
try {
  var result = await ReqChangePosController.submitRequest(...);
  if (result['success']) {
    // สำเร็จ
  } else {
    // แสดง error
    print(result['message']);
  }
} catch (e) {
  // จัดการ error
  print('Error: $e');
}
```

## Best Practices

1. **ตรวจสอบข้อมูลก่อนส่ง** - ใช้ `validateRequestData()`
2. **แสดง loading state** - ใช้ `buildLoadingWidget()`
3. **จัดการ error** - ใช้ `buildErrorWidget()`
4. **ใช้ components** - ใช้ `ReqChangePosComponent` สำหรับ UI
5. **ตรวจสอบ response** - ตรวจสอบ `fnsuccess` ก่อนใช้งาน

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ไม่สามารถโหลดข้อมูลได้**
   - ตรวจสอบ API endpoint
   - ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต

2. **ส่งคำขอไม่สำเร็จ**
   - ตรวจสอบข้อมูลที่กรอก
   - ตรวจสอบ validation errors

3. **UI ไม่แสดงผล**
   - ตรวจสอบการ import components
   - ตรวจสอบ state management

## License

© 2024 TES Group. All rights reserved.
