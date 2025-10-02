# Manual Module

ระบบโหมดแมนนวลสำหรับ TES Group Mobile Application

## ไฟล์ในโมดูล

### 1. `manual.page.dart`
หน้าหลักสำหรับการกรอกข้อมูลแมนนวล

**ฟีเจอร์:**
- เลือก POS
- กรอก QR Code
- กรอกน้ำหนักถัง
- เลือกประเภทข้อมูล
- เลือกข้อมูลรายการ
- บันทึกข้อมูลแมนนวล
- ล้างข้อมูลฟอร์ม

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => ManualPage(),
  ),
);
```

### 2. `manual.controller.dart`
Controller สำหรับจัดการข้อมูลและ API calls

**ฟังก์ชันหลัก:**
- `getPOSList()` - ดึงรายการ POS
- `getQrCodeList()` - ดึงรายการ QR Code
- `getDataList(type)` - ดึงข้อมูลรายการตามประเภท
- `submitManualData()` - ส่งข้อมูลแมนนวล
- `getManualDataHistory()` - ดึงประวัติข้อมูลแมนนวล
- `validateManualData()` - ตรวจสอบข้อมูลแมนนวล
- `searchQrCode()` - ค้นหา QR Code
- `getTankWeightByQrCode()` - ดึงน้ำหนักถังจาก QR Code

**การใช้งาน:**
```dart
// ดึงรายการ POS
List<ManualAllPOSModel> posList = 
    await ManualController.getPOSList();

// ส่งข้อมูลแมนนวล
Map<String, dynamic> result = await ManualController.submitManualData(
  posId: '1',
  qrCode: 'QR001',
  tankWeight: '50.5',
  type: 'hospital',
  dataId: '2',
);
```

### 3. `manual.model.dart`
Models สำหรับข้อมูลแมนนวล

**Models:**
- `ManualAllPOSModel` - ข้อมูล POS
- `ManualQrCodeModel` - ข้อมูล QR Code
- `ManualDataModel` - ข้อมูลรายการ

**การใช้งาน:**
```dart
// สร้าง model จาก JSON
ManualAllPOSModel pos = ManualAllPOSModel.fromJson(jsonData);

// แปลงเป็น JSON
Map<String, dynamic> json = pos.toJson();

// สร้าง list จาก JSON
List<ManualAllPOSModel> posList = 
    ManualAllPOSModel.fromJsonList(jsonList);
```

### 4. `manual.component.dart`
UI Components สำหรับหน้าข้อมูลแมนนวล

**Components:**
- `buildPOSDropdown()` - Dropdown สำหรับเลือก POS
- `buildQrCodeField()` - TextField สำหรับ QR Code
- `buildTankWeightField()` - TextField สำหรับน้ำหนักถัง
- `buildTypeDropdown()` - Dropdown สำหรับประเภทข้อมูล
- `buildDataDropdown()` - Dropdown สำหรับข้อมูลรายการ
- `buildSubmitButton()` - ปุ่มบันทึก
- `buildClearButton()` - ปุ่มล้างข้อมูล
- `buildHeader()` - Header ของหน้า
- `buildFormSection()` - ส่วนของฟอร์ม

**การใช้งาน:**
```dart
// สร้าง dropdown สำหรับ POS
Widget posDropdown = ManualComponent.buildPOSDropdown(
  value: selectedPOS,
  items: posList,
  onChanged: (value) => setState(() => selectedPOS = value),
);
```

## API Endpoints

### GET `/api/manual/pos-list`
ดึงรายการ POS

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "name": "POS 001",
      "type": "hospital"
    }
  ]
}
```

### GET `/api/manual/qrcode-list`
ดึงรายการ QR Code

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "qrcode": "QR001",
      "tankweight": "50.5"
    }
  ]
}
```

### GET `/api/manual/data-list?type={type}`
ดึงข้อมูลรายการตามประเภท

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "no": "001",
      "tp": "hospital",
      "qid": "QR001",
      "wg": "50.5"
    }
  ]
}
```

### POST `/api/manual/submit`
ส่งข้อมูลแมนนวล

**Request:**
```json
{
  "pos_id": "1",
  "qrcode": "QR001",
  "tank_weight": "50.5",
  "type": "hospital",
  "data_id": "2",
  "submit_date": "2024-01-01T00:00:00Z"
}
```

**Response:**
```json
{
  "fnsuccess": true,
  "message": "บันทึกข้อมูลสำเร็จ",
  "data": {
    "manual_id": "12345"
  }
}
```

### GET `/api/manual/history`
ดึงประวัติข้อมูลแมนนวล

### GET `/api/manual/search-qrcode?qrcode={qrcode}`
ค้นหา QR Code

## การใช้งานในแอพ

1. **เพิ่ม import:**
```dart
import 'manual/manual.page.dart';
import 'manual/manual.controller.dart';
```

2. **เรียกใช้หน้า:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => ManualPage(),
  ),
);
```

3. **ใช้ Controller:**
```dart
// ดึงข้อมูล
List<ManualAllPOSModel> posList = 
    await ManualController.getPOSList();

// ส่งข้อมูล
Map<String, dynamic> result = await ManualController.submitManualData(
  posId: posId,
  qrCode: qrCode,
  tankWeight: tankWeight,
  type: type,
  dataId: dataId,
);
```

## การตั้งค่า

### Form Validation
```dart
Map<String, String> errors = ManualController.validateManualData(
  posId: posId,
  qrCode: qrCode,
  tankWeight: tankWeight,
  type: type,
  dataId: dataId,
);
```

### Error Handling
```dart
try {
  var result = await ManualController.submitManualData(...);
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

1. **ตรวจสอบข้อมูลก่อนส่ง** - ใช้ `validateManualData()`
2. **แสดง loading state** - ใช้ `buildLoadingWidget()`
3. **จัดการ error** - ใช้ `buildErrorWidget()`
4. **ใช้ components** - ใช้ `ManualComponent` สำหรับ UI
5. **ตรวจสอบ response** - ตรวจสอบ `fnsuccess` ก่อนใช้งาน

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ไม่สามารถโหลดข้อมูลได้**
   - ตรวจสอบ API endpoint
   - ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต

2. **ส่งข้อมูลไม่สำเร็จ**
   - ตรวจสอบข้อมูลที่กรอก
   - ตรวจสอบ validation errors

3. **UI ไม่แสดงผล**
   - ตรวจสอบการ import components
   - ตรวจสอบ state management

## License

© 2024 TES Group. All rights reserved.
