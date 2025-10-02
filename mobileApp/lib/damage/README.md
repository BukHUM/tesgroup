# Damage Module

โมดูลจัดการความเสียหายของถังขยะและอุปกรณ์ต่างๆ

## ไฟล์หลัก

### Models
- `damage.model.dart` - โมเดลข้อมูลความเสียหาย
- `captuebins/capture.model.dart` - โมเดลข้อมูลการถ่ายภาพถังขยะ

### Controllers
- `damage.controller.dart` - ควบคุมการจัดการข้อมูลความเสียหาย
- `captuebins/capture.controller.dart` - ควบคุมการถ่ายภาพและอัปโหลด

### Pages
- `damage.page.dart` - หน้าจัดการความเสียหาย
- `captuebins/capture.page.dart` - หน้าถ่ายภาพถังขยะ
- `captuebins/opencamera.page.dart` - หน้าถ่ายภาพเดี่ยว

### Components
- `damage.component.dart` - คอมโพเนนต์ UI สำหรับแสดงข้อมูลความเสียหาย
- `captuebins/capture.component.dart` - คอมโพเนนต์ UI สำหรับแสดงภาพ

## ฟีเจอร์หลัก

### การจัดการความเสียหาย
- รายงานความเสียหาย
- ดูรายการความเสียหาย
- ค้นหาและกรองข้อมูล
- แก้ไขความเสียหาย
- ลบรายงานความเสียหาย

### การถ่ายภาพ
- ถ่ายภาพจากกล้อง
- เลือกภาพจากแกลเลอรี่
- อัปโหลดภาพ
- ดูประวัติการถ่ายภาพ

### การแสดงผล
- แสดงระดับความเสียหาย (ต่ำ, ปานกลาง, สูง, วิกฤต)
- แสดงประเภทความเสียหาย (ร้าว, บุบ, สนิม, รั่ว, อื่นๆ)
- แสดงสถานะ (รายงานแล้ว, รอดำเนินการ, แก้ไขแล้ว, ยกเลิก)
- แสดงสถิติความเสียหาย

## API Endpoints

### Damage Management
- `GET /damages` - ดึงรายการความเสียหาย
- `GET /damages/{id}` - ดึงข้อมูลความเสียหายตาม ID
- `POST /damages` - สร้างรายงานความเสียหายใหม่
- `PUT /damages/{id}` - อัปเดตข้อมูลความเสียหาย
- `DELETE /damages/{id}` - ลบรายงานความเสียหาย
- `GET /damages/search` - ค้นหาความเสียหาย
- `GET /damages/statistics` - ดึงสถิติความเสียหาย

### Image Capture
- `GET /captures` - ดึงรายการการถ่ายภาพ
- `POST /captures` - สร้างการถ่ายภาพใหม่
- `PUT /captures/{id}` - อัปเดตข้อมูลการถ่ายภาพ
- `DELETE /captures/{id}` - ลบการถ่ายภาพ
- `POST /captures/upload` - อัปโหลดภาพ

## การใช้งาน

### 1. การรายงานความเสียหาย
```dart
// สร้างรายงานความเสียหายใหม่
final damage = DamageModel(
  qrcode: 'QR123456',
  damageType: 'crack',
  damageDescription: 'ถังขยะมีรอยร้าว',
  damageLevel: 'medium',
  location: 'โรงพยาบาล A',
  reportedBy: 'user123',
  reportedDate: DateTime.now(),
);

await DamageController.createDamageReport(damage);
```

### 2. การถ่ายภาพ
```dart
// ถ่ายภาพจากกล้อง
final file = await CaptureBinController.getImageMobile();
if (file != null) {
  await CaptureBinController.uploadImage(file, 'QR123456');
}
```

### 3. การแสดงผล
```dart
// แสดงการ์ดความเสียหาย
DamageComponents.buildDamageCard(
  damage: damage,
  onTap: () => _showDamageDetails(damage),
  onFix: () => _fixDamage(damage),
  onDelete: () => _deleteDamage(damage),
)
```

## ข้อมูลที่เก็บ

### Damage Model
- `id` - ID ความเสียหาย
- `qrcode` - QR Code ของถังขยะ
- `damageType` - ประเภทความเสียหาย
- `damageDescription` - คำอธิบายความเสียหาย
- `damageLevel` - ระดับความเสียหาย
- `location` - ตำแหน่งที่เกิดความเสียหาย
- `reportedBy` - ผู้รายงาน
- `reportedDate` - วันที่รายงาน
- `fixedBy` - ผู้แก้ไข
- `fixedDate` - วันที่แก้ไข
- `notes` - หมายเหตุ
- `images` - รายการภาพ
- `status` - สถานะ
- `createdate` - วันที่สร้าง
- `updatedate` - วันที่อัปเดต

### Capture Model
- `id` - ID การถ่ายภาพ
- `qrcode` - QR Code ของถังขยะ
- `imageUrl` - URL ของภาพ
- `imagePath` - เส้นทางไฟล์ภาพ
- `imageName` - ชื่อไฟล์ภาพ
- `imageType` - ประเภทไฟล์ภาพ
- `imageSize` - ขนาดไฟล์ภาพ
- `notes` - หมายเหตุ
- `location` - ตำแหน่งการถ่ายภาพ
- `captureDate` - วันที่ถ่ายภาพ
- `uploadedBy` - ผู้อัปโหลด
- `status` - สถานะ
- `createdate` - วันที่สร้าง
- `updatedate` - วันที่อัปเดต

## Best Practices

### 1. การจัดการภาพ
- ใช้ `ImagePicker` สำหรับการถ่ายภาพและเลือกภาพ
- บีบอัดภาพก่อนอัปโหลดเพื่อประหยัดพื้นที่
- ใช้ `Base64` สำหรับการส่งข้อมูลภาพ

### 2. การแสดงผล
- ใช้ `DamageComponents` สำหรับการแสดงผลที่สอดคล้องกัน
- แสดงระดับความเสียหายด้วยสีที่เหมาะสม
- ใช้ `Card` และ `ListTile` สำหรับการแสดงรายการ

### 3. การจัดการข้อมูล
- ใช้ `DamageController` สำหรับการเรียก API
- ตรวจสอบข้อมูลก่อนส่งไปยัง API
- ใช้ `try-catch` สำหรับการจัดการข้อผิดพลาด

### 4. การนำทาง
- ใช้ `Navigator.push` สำหรับการเปลี่ยนหน้า
- ส่งข้อมูลผ่าน `arguments` หรือ `callback`
- ใช้ `Navigator.pop` พร้อมผลลัพธ์

## Troubleshooting

### 1. ปัญหาการถ่ายภาพ
- ตรวจสอบสิทธิ์การเข้าถึงกล้อง
- ตรวจสอบพื้นที่เก็บข้อมูล
- ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต

### 2. ปัญหาการอัปโหลด
- ตรวจสอบขนาดไฟล์ภาพ
- ตรวจสอบการเชื่อมต่อ API
- ตรวจสอบการตั้งค่า CORS

### 3. ปัญหาการแสดงผล
- ตรวจสอบข้อมูลที่ส่งมาจาก API
- ตรวจสอบการจัดการ state
- ตรวจสอบการอัปเดต UI

## การทดสอบ

### 1. การทดสอบ Unit
```bash
flutter test test/damage/
```

### 2. การทดสอบ Integration
```bash
flutter test integration_test/damage/
```

### 3. การทดสอบ Widget
```bash
flutter test test/widget/damage/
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
- อัปเดต `DamageComponents` สำหรับ UI ใหม่
- อัปเดต `damage.page.dart` สำหรับฟีเจอร์ใหม่
- ทดสอบการแสดงผล

## การบำรุงรักษา

### 1. การลบข้อมูลเก่า
- ลบข้อมูลความเสียหายที่แก้ไขแล้วและเก่าเกินไป
- ลบภาพที่ไม่ได้ใช้งาน
- ลบข้อมูลการถ่ายภาพที่เก่าเกินไป

### 2. การอัปเดตข้อมูล
- อัปเดตสถานะความเสียหาย
- อัปเดตข้อมูลการแก้ไข
- อัปเดตสถิติความเสียหาย

### 3. การสำรองข้อมูล
- สำรองข้อมูลความเสียหาย
- สำรองภาพที่สำคัญ
- สำรองสถิติความเสียหาย
