# TES Group Mobile Application

ระบบจัดการขยะทางการแพทย์สำหรับมือถือ (Flutter)

## ฟีเจอร์หลัก

- 🔐 ระบบเข้าสู่ระบบ (Login System)
- 🏥 จัดการข้อมูลโรงพยาบาล
- 🏭 จัดการข้อมูลโรงงาน
- 📱 ระบบสแกน QR Code
- 📍 ระบบ GPS และ Location
- 📊 รายงานและสถิติ
- 🔄 ซิงค์ข้อมูลกับ API

## ความต้องการของระบบ

- Flutter 3.0.0 หรือใหม่กว่า
- Dart 3.0.0 หรือใหม่กว่า
- Android API 21+ (Android 5.0+)
- iOS 11.0+

## การติดตั้ง

1. **Clone Repository**
   ```bash
   git clone <repository-url>
   cd mobileApp
   ```

2. **ติดตั้ง Dependencies**
   ```bash
   flutter pub get
   ```

3. **รันแอพ**
   ```bash
   flutter run
   ```

## การตั้งค่า API

แก้ไข URL ของ API ในไฟล์ `lib/utils/services.dart`:

```dart
static const String baseUrl = 'http://your-api-url.com/api';
```

## ไฟล์สำคัญ

### Utils
- `utils/services.dart` - เรียก API
- `utils/connectivity.dart` - ตรวจสอบการเชื่อมต่อ
- `utils/geolocate.services.dart` - ระบบ GPS
- `utils/localdata.services.dart` - เก็บข้อมูลในเครื่อง

### Models
- `utils/models/transection.model.dart` - โมเดลข้อมูล Transaction

### Pages
- `login/login.dart` - หน้าล็อกอิน
- `home/home.dart` - หน้าหลัก
- `main.dart` - จุดเริ่มต้นของแอพ

## Dependencies หลัก

- `http: ^1.5.0` - เรียก API
- `shared_preferences: ^2.5.3` - เก็บข้อมูลในเครื่อง
- `geolocator: ^10.1.1` - ระบบ GPS
- `mobile_scanner: ^3.5.7` - สแกน QR Code
- `image_picker: ^1.2.0` - เลือกรูปภาพ
- `printing: ^5.14.2` - พิมพ์เอกสาร

## การพัฒนา

### เพิ่มฟีเจอร์ใหม่
1. สร้างไฟล์ในโฟลเดอร์ที่เหมาะสม
2. เพิ่ม import ใน `main.dart` ถ้าจำเป็น
3. อัปเดต routing ถ้าต้องการ

### การเชื่อมต่อ API
ใช้ `Services` class ใน `utils/services.dart`:

```dart
// GET Request
var response = await Services.getData('/endpoint');

// POST Request
var response = await Services.postData(data, endpoint: '/endpoint');
```

## การ Build

### Android
```bash
flutter build apk --release
```

### iOS
```bash
flutter build ios --release
```

## การแก้ไขปัญหา

### 1. ไม่สามารถเชื่อมต่อ API
- ตรวจสอบ URL ใน `services.dart`
- ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต
- ตรวจสอบ SSL Certificate

### 2. ไม่สามารถเข้าสู่ระบบ
- ตรวจสอบ username/password
- ตรวจสอบ API endpoint `/login`
- ตรวจสอบ response format

### 3. ไม่สามารถสแกน QR Code
- ตรวจสอบ permission กล้อง
- ตรวจสอบการติดตั้ง `mobile_scanner`

## License

© 2025 TES Group. All rights reserved.

## Support

สำหรับการสนับสนุน กรุณาติดต่อทีมพัฒนา
