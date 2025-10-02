# Check In Prepare Module

โมดูลจัดการการ Check In และเตรียมความพร้อมสำหรับการเปลี่ยนถังขยะ

## ไฟล์หลัก

### Models
- `checkinprepare.model.dart` - โมเดลข้อมูลสำหรับ Check In Prepare

### Controllers
- `checkinprepare.controller.dart` - ควบคุมการจัดการข้อมูล Check In

### Pages
- `checkinprepare.page.dart` - หน้าจัดการ Check In Prepare

### Components
- `checkinprepare.component.dart` - คอมโพเนนต์ UI สำหรับ Check In Prepare

## ฟีเจอร์หลัก

### การจัดการ Check In
- Check In พนักงาน
- เลือกโรงงานและบริการเปลี่ยนถัง
- บันทึกตำแหน่งปัจจุบัน
- เพิ่มหมายเหตุ

### การแสดงผล
- แสดงรายการ Check In
- ค้นหาและกรองข้อมูล
- แสดงสถิติ Check In
- แสดงตำแหน่งปัจจุบัน

### การจัดการข้อมูล
- ดึงข้อมูลโรงงาน
- ดึงข้อมูลบริการเปลี่ยนถัง
- บันทึกข้อมูล Check In
- อัปเดตข้อมูล Check In

## API Endpoints

### Check In Management
- `GET /checkinprepare/checkin-data` - ดึงรายการข้อมูล Check In
- `POST /checkinprepare/checkin` - สร้าง Check In ใหม่
- `PUT /checkinprepare/checkin/{id}` - อัปเดตข้อมูล Check In
- `DELETE /checkinprepare/checkin/{id}` - ลบข้อมูล Check In
- `GET /checkinprepare/checkin/search` - ค้นหาข้อมูล Check In
- `GET /checkinprepare/checkin/recent` - ดึง Check In ล่าสุด
- `GET /checkinprepare/checkin/date-range` - ดึง Check In ตามช่วงวันที่

### Factory Management
- `GET /checkinprepare/factories` - ดึงรายการโรงงาน

### Tank Change Services
- `GET /checkinprepare/tank-change-services` - ดึงรายการบริการเปลี่ยนถัง

### Statistics
- `GET /checkinprepare/statistics` - ดึงสถิติ Check In

## การใช้งาน

### 1. การ Check In
```dart
// สร้าง Check In ใหม่
final result = await CheckInPrepareController.submitCheckIn(
  fullname: 'John Doe',
  factoryId: 'factory_123',
  location: '13.7563, 100.5018',
  notes: 'Check in for tank change service',
);

if (result['success']) {
  print('Check In สำเร็จ');
} else {
  print('Check In ไม่สำเร็จ: ${result['message']}');
}
```

### 2. การดึงข้อมูล
```dart
// ดึงข้อมูล Check In
final checkIns = await CheckInPrepareController.getCheckInData();

// ดึงข้อมูลโรงงาน
final factories = await CheckInPrepareController.getFactories();

// ดึงข้อมูลบริการเปลี่ยนถัง
final services = await CheckInPrepareController.getTankChangeServices();
```

### 3. การค้นหา
```dart
// ค้นหาข้อมูล Check In
final results = await CheckInPrepareController.searchCheckInData('John');
```

### 4. การแสดงผล
```dart
// แสดงฟอร์ม Check In
CheckInPrepareComponent.buildCheckInForm(
  fullnameController: _fullnameController,
  locationController: _locationController,
  notesController: _notesController,
  factories: _factories,
  tankChangeServices: _tankChangeServices,
  selectedFactoryId: _selectedFactoryId,
  selectedServiceId: _selectedServiceId,
  onFactoryChanged: (value) => setState(() => _selectedFactoryId = value ?? ''),
  onServiceChanged: (value) => setState(() => _selectedServiceId = value ?? ''),
  onSubmit: _submitCheckIn,
  onClear: _clearForm,
  isLoading: _isLoading,
)
```

## ข้อมูลที่เก็บ

### TankChangeServiceModel
- `factoryid` - ID โรงงาน
- `factoryname` - ชื่อโรงงาน
- `id` - ID บริการ
- `name` - ชื่อบริการ
- `status` - สถานะ
- `createdate` - วันที่สร้าง
- `updatedate` - วันที่อัปเดต

### SelectFactory
- `id` - ID โรงงาน
- `name` - ชื่อโรงงาน
- `code` - รหัสโรงงาน
- `address` - ที่อยู่
- `status` - สถานะ
- `createdate` - วันที่สร้าง
- `updatedate` - วันที่อัปเดต

### MapDataLocalCheckIN
- `fullname` - ชื่อ-นามสกุล
- `checkin` - ข้อมูล Check In
- `checkinTime` - เวลา Check In
- `location` - ตำแหน่ง
- `status` - สถานะ
- `notes` - หมายเหตุ
- `createdate` - วันที่สร้าง
- `updatedate` - วันที่อัปเดต

## Best Practices

### 1. การจัดการ Form
- ใช้ `TextEditingController` สำหรับการจัดการ input
- ตรวจสอบข้อมูลก่อนส่งไปยัง API
- แสดง loading state ระหว่างการประมวลผล

### 2. การแสดงผล
- ใช้ `CheckInPrepareComponent` สำหรับการแสดงผลที่สอดคล้องกัน
- แสดง empty state เมื่อไม่มีข้อมูล
- ใช้ `RefreshIndicator` สำหรับการ refresh ข้อมูล

### 3. การจัดการข้อมูล
- ใช้ `CheckInPrepareController` สำหรับการเรียก API
- ตรวจสอบข้อมูลก่อนส่งไปยัง API
- ใช้ `try-catch` สำหรับการจัดการข้อผิดพลาด

### 4. การนำทาง
- ใช้ `Navigator.push` สำหรับการเปลี่ยนหน้า
- ส่งข้อมูลผ่าน `arguments` หรือ `callback`
- ใช้ `Navigator.pop` พร้อมผลลัพธ์

## Troubleshooting

### 1. ปัญหาการ Check In
- ตรวจสอบการกรอกข้อมูลให้ครบถ้วน
- ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต
- ตรวจสอบการตั้งค่า API

### 2. ปัญหาการแสดงผล
- ตรวจสอบข้อมูลที่ส่งมาจาก API
- ตรวจสอบการจัดการ state
- ตรวจสอบการอัปเดต UI

### 3. ปัญหาการค้นหา
- ตรวจสอบการส่ง query parameters
- ตรวจสอบการจัดการ search state
- ตรวจสอบการแสดงผลผลลัพธ์

## การทดสอบ

### 1. การทดสอบ Unit
```bash
flutter test test/checkinprepare/
```

### 2. การทดสอบ Integration
```bash
flutter test integration_test/checkinprepare/
```

### 3. การทดสอบ Widget
```bash
flutter test test/widget/checkinprepare/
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
- อัปเดต `CheckInPrepareComponent` สำหรับ UI ใหม่
- อัปเดต `checkinprepare.page.dart` สำหรับฟีเจอร์ใหม่
- ทดสอบการแสดงผล

## การบำรุงรักษา

### 1. การลบข้อมูลเก่า
- ลบข้อมูล Check In ที่เก่าเกินไป
- ลบข้อมูลที่ไม่จำเป็น
- ลบข้อมูลที่ซ้ำซ้อน

### 2. การอัปเดตข้อมูล
- อัปเดตสถานะ Check In
- อัปเดตข้อมูลโรงงาน
- อัปเดตข้อมูลบริการเปลี่ยนถัง

### 3. การสำรองข้อมูล
- สำรองข้อมูล Check In
- สำรองข้อมูลโรงงาน
- สำรองข้อมูลบริการเปลี่ยนถัง
