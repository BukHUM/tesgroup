# รันแอป Flutter บน Android Emulator (Windows)

สรุปคำสั่งที่ใช้บ่อยหลังติดตั้ง Android Studio + AVD แล้ว

## 1. เข้าโฟลเดอร์โปรเจกต์

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
```

## 2. ดึง dependency (ครั้งแรก / หลังแก้ `pubspec.yaml`)

```powershell
flutter pub get
```

## 3. ดูรายชื่อ emulator ที่มี

```powershell
flutter emulators
```

## 4. เปิด Android Emulator

ใช้ **Id** จากคำสั่งด้านบน (ตัวอย่าง: `Medium_Phone_API_36.1`):

```powershell
flutter emulators --launch Medium_Phone_API_36.1
```

หรือเปิดจาก **Android Studio → Device Manager** แล้วกด Play ที่ AVD

## 5. ตรวจว่า Flutter เห็นเครื่อง

รอให้หน้าจอ emulator ขึ้นครบ แล้วรัน:

```powershell
flutter devices
```

ควรมีอุปกรณ์ประเภท `android` / `mobile` (เช่น `sdk gphone...`)

## 6. รันแอปบน emulator

```powershell
flutter run
```

ถ้ามีหลาย device (เช่น Chrome + Android) ให้ระบุชัด:

```powershell
flutter run -d android
```

หรือใช้ **device id** จาก `flutter devices`:

```powershell
flutter run -d emulator-5554
```

## 7. ต่อ API บน PC (emulator + แก้ 404 / Failed host lookup)

### `tesgroup.local` บน emulator

**emulator ไม่ใช้ไฟล์ hosts ของ Windows** และมัก **resolve `.local` ไม่ได้** จึงขึ้น `Failed host lookup` — ต้องใช้ **`10.0.2.2`** แทน `localhost` / ชื่อ vhost

### ทำไมได้ `404 Not Found` จาก Apache

ถ้าใช้ `http://10.0.2.2/` อย่างเดียว คำขอจะไปที่ **document root เริ่มต้นของ XAMPP** (เช่น `htdocs`) ไม่ได้ชี้เข้า **`public` ของ Laravel** — เลยได้หน้า 404 ของ Apache

โปรเจกต์นี้อยู่ที่ `c:\xampp\htdocs\tesgroup` ดังนั้นบน emulator ให้ใช้ฐาน URL แบบมี path ถึง `public` (ลงท้าย `/`):

```powershell
flutter run -d android --dart-define=API_BASE_URL=http://10.0.2.2/tesgroup/public/
```

จากนั้นแอปจะเรียกเช่น `http://10.0.2.2/tesgroup/public/api/auth/login` ซึ่งตรงกับ route ของ Laravel

ถ้าโฟลเดอร์ใต้ `htdocs` ไม่ใช่ชื่อ `tesgroup` ให้เปลี่ยนส่วน path ให้ตรงกับที่เปิดในเบราว์เซอร์บน PC (แล้วเปลี่ยนโฮสต์เป็น `10.0.2.2`)

### พอร์ตไม่ใช่ 80

```powershell
flutter run -d android --dart-define=API_BASE_URL=http://10.0.2.2:8080/tesgroup/public/
```

### เครื่อง Android จริง

ใช้ **IP LAN ของ PC** แทน `10.0.2.2` และให้ไฟร์วอลล์ยอมรับพอร์ตนั้น เช่น:

`--dart-define=API_BASE_URL=http://192.168.1.10/tesgroup/public/`

### Chrome / desktop บน PC

ใช้ vhost ได้ตามเดิม เช่น `http://tesgroup.local/` (ค่าเริ่มต้นใน `api_config.dart`)

รายละเอียดเพิ่มใน `lib/config/api_config.dart` และ `README.md` ของโฟลเดอร์ `mobile_app`

## 8. คำสั่งเสริม

| คำสั่ง | ใช้เมื่อ |
|--------|----------|
| `flutter doctor -v` | ตรวจ Android SDK, license, ปัญหา toolchain |
| `flutter clean` แล้ว `flutter pub get` | build แปลก / error ซ้ำหลังแก้ native/plugin |
| `flutter run --release` | ทดสอบโหมด release (ช้ากว่า debug) |

## อ้างอิง

- [จัดการ AVD (Android)](https://developer.android.com/studio/run/managing-avds)
- [Flutter setup / troubleshooting](https://docs.flutter.dev/get-started/install/windows)
