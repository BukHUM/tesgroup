# Change Module

โมดูลจัดการการเปลี่ยนถังขยะและอุปกรณ์ต่างๆ

## ไฟล์หลัก

### Models
- `change.model.dart` - โมเดลข้อมูลการเปลี่ยนถัง

### Controllers
- `change.controller.dart` - ควบคุมการจัดการข้อมูลการเปลี่ยนถัง

### Pages
- `change.page.dart` - หน้าจัดการการเปลี่ยนถัง

### Components
- `change.component.dart` - คอมโพเนนต์ UI สำหรับการเปลี่ยนถัง

## ฟีเจอร์หลัก

### การจัดการการเปลี่ยนถัง
- สร้างการเปลี่ยนถังใหม่
- ดูรายการการเปลี่ยนถัง
- ค้นหาและกรองข้อมูล
- แก้ไขและลบข้อมูลการเปลี่ยนถัง

### การแสดงผล
- แสดงฟอร์มการเปลี่ยนถัง
- แสดงรายการการเปลี่ยนถังพร้อมข้อมูลครบถ้วน
- แสดงสถิติการเปลี่ยนถัง
- แสดงสถานะการเปลี่ยนถังด้วยสี

### การคำนวณ
- คำนวณน้ำหนักรวม (น้ำหนักถัง × จำนวนการสแกน)
- แสดงข้อมูลน้ำหนักและจำนวนการสแกน
- แสดงข้อมูลโรงงานและตำแหน่ง

## API Endpoints

### Tank Change Management
- `GET /change/tank-changes` - ดึงรายการการเปลี่ยนถัง
- `GET /change/tank-changes/{id}` - ดึงข้อมูลการเปลี่ยนถังตาม ID
- `POST /change/tank-changes` - สร้างการเปลี่ยนถังใหม่
- `PUT /change/tank-changes/{id}` - อัปเดตข้อมูลการเปลี่ยนถัง
- `DELETE /change/tank-changes/{id}` - ลบข้อมูลการเปลี่ยนถัง
- `GET /change/tank-changes/search` - ค้นหาการเปลี่ยนถัง
- `GET /change/tank-changes/status/{status}` - ดึงการเปลี่ยนถังตามสถานะ
- `GET /change/tank-changes/factory/{factoryId}` - ดึงการเปลี่ยนถังตามโรงงาน

### Statistics
- `GET /change/statistics` - ดึงสถิติการเปลี่ยนถัง

## การใช้งาน

### 1. การสร้างการเปลี่ยนถัง
```dart
// สร้างการเปลี่ยนถังใหม่
final result = await ChangeController.createTankChange(
  qr: 'QR123456',
  tankWeight: '50.5',
  qtyScan: '3',
  factoryId: 'factory_123',
  changeType: 'maintenance',
  changeReason: 'เปลี่ยนถังเก่า',
  location: '13.7563, 100.5018',
  notes: 'เปลี่ยนถังเนื่องจากชำรุด',
);

if (result['success']) {
  print('สร้างการเปลี่ยนถังสำเร็จ');
} else {
  print('สร้างการเปลี่ยนถังไม่สำเร็จ: ${result['message']}');
}
```

### 2. การดึงข้อมูล
```dart
// ดึงรายการการเปลี่ยนถัง
final tankChanges = await ChangeController.getTankChanges();

// ดึงการเปลี่ยนถังตาม ID
final tankChange = await ChangeController.getTankChangeById('change_123');

// ค้นหาการเปลี่ยนถัง
final results = await ChangeController.searchTankChanges('QR123');
```

### 3. การแสดงผล
```dart
// แสดงฟอร์มการเปลี่ยนถัง
ChangeComponent.buildTankChangeForm(
  qrController: _qrController,
  tankWeightController: _tankWeightController,
  qtyScanController: _qtyScanController,
  locationController: _locationController,
  notesController: _notesController,
  factories: _factories,
  selectedFactoryId: _selectedFactoryId,
  onFactoryChanged: (value) => setState(() => _selectedFactoryId = value ?? ''),
  onSubmit: _createTankChange,
  onClear: _clearForm,
  isLoading: _isLoading,
)
```

## ข้อมูลที่เก็บ

### TankChangeModel
- `no` - หมายเลข
- `qr` - QR Code
- `tankweight` - น้ำหนักถัง
- `qtyscan` - จำนวนการสแกน
- `id` - ID การเปลี่ยนถัง
- `factoryId` - ID โรงงาน
- `factoryName` - ชื่อโรงงาน
- `changeType` - ประเภทการเปลี่ยน
- `changeReason` - เหตุผลการเปลี่ยน
- `status` - สถานะ
- `changeDate` - วันที่เปลี่ยน
- `location` - ตำแหน่ง
- `notes` - หมายเหตุ
- `createdBy` - ผู้สร้าง
- `createdate` - วันที่สร้าง
- `updatedate` - วันที่อัปเดต

## การคำนวณ

### น้ำหนักรวม
```dart
double get totalWeight {
  final tankWeight = double.tryParse(tankweight ?? '0') ?? 0;
  final qtyScan = double.tryParse(qtyscan ?? '0') ?? 0;
  return tankWeight * qtyScan;
}
```

### สถานะสี
```dart
Color get statusColor {
  switch (status?.toLowerCase()) {
    case 'pending': return Colors.orange;
    case 'approved': return Colors.green;
    case 'rejected': return Colors.red;
    case 'completed': return Colors.blue;
    default: return Colors.grey;
  }
}
```

## Best Practices

### 1. การจัดการ Form
- ใช้ `TextEditingController` สำหรับการจัดการ input
- ตรวจสอบข้อมูลก่อนส่งไปยัง API
- แสดง loading state ระหว่างการประมวลผล

### 2. การแสดงผล
- ใช้ `ChangeComponent` สำหรับการแสดงผลที่สอดคล้องกัน
- แสดง empty state เมื่อไม่มีข้อมูล
- ใช้ `RefreshIndicator` สำหรับการ refresh ข้อมูล

### 3. การจัดการข้อมูล
- ใช้ `ChangeController` สำหรับการเรียก API
- ตรวจสอบข้อมูลก่อนส่งไปยัง API
- ใช้ `try-catch` สำหรับการจัดการข้อผิดพลาด

### 4. การคำนวณ
- ตรวจสอบข้อมูลก่อนคำนวณ
- แสดงผลลัพธ์การคำนวณให้ชัดเจน
- ใช้ `toStringAsFixed()` สำหรับการแสดงทศนิยม

## Troubleshooting

### 1. ปัญหาการสร้างการเปลี่ยนถัง
- ตรวจสอบการกรอกข้อมูลให้ครบถ้วน
- ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต
- ตรวจสอบการตั้งค่า API

### 2. ปัญหาการคำนวณ
- ตรวจสอบข้อมูลน้ำหนักและจำนวนการสแกน
- ตรวจสอบการแปลงข้อมูลเป็นตัวเลข
- ตรวจสอบการแสดงผลลัพธ์

### 3. ปัญหาการแสดงผล
- ตรวจสอบข้อมูลที่ส่งมาจาก API
- ตรวจสอบการจัดการ state
- ตรวจสอบการอัปเดต UI

## การทดสอบ

### 1. การทดสอบ Unit
```bash
flutter test test/change/
```

### 2. การทดสอบ Integration
```bash
flutter test integration_test/change/
```

### 3. การทดสอบ Widget
```bash
flutter test test/widget/change/
```

## การอัปเดต

### 1. การอัปเดต Model
- เพิ่มฟิลด์ใหม่ใน `toJson()` และ `fromJson()`
- อัปเดต helper methods
- ทดสอบการ serialize/deserialize

### 2. การอัปเดต Controller
- เพิ่ม method ใหม่สำหรับ API endpoint ใหม่
- อัปเดต error handling
- ทดสอบการเรียก API

### 3. การอัปเดต UI
- อัปเดต `ChangeComponent` สำหรับ UI ใหม่
- อัปเดต `change.page.dart` สำหรับฟีเจอร์ใหม่
- ทดสอบการแสดงผล

## การบำรุงรักษา

### 1. การลบข้อมูลเก่า
- ลบข้อมูลการเปลี่ยนถังที่เก่าเกินไป
- ลบข้อมูลที่ไม่จำเป็น
- ลบข้อมูลที่ซ้ำซ้อน

### 2. การอัปเดตข้อมูล
- อัปเดตสถานะการเปลี่ยนถัง
- อัปเดตข้อมูลโรงงาน
- อัปเดตข้อมูลการคำนวณ

### 3. การสำรองข้อมูล
- สำรองข้อมูลการเปลี่ยนถัง
- สำรองข้อมูลโรงงาน
- สำรองข้อมูลสถิติ
