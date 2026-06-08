# TES Group — Flutter (`flutterapp` package) · ชื่อที่แสดงบนอุปกรณ์: **WTMS**

Entry: `lib/main.dart` · Base API URL: `lib/config/api_config.dart` (default **`https://staging.wtms.thaien.co.th/`**)

## Migration & งานที่เหลือ

- **Checklist + ลำดับก่อน/หลัง:** [`../docs/MOBILE_MIGRATION_REMAINING_CHECKLIST.md`](../docs/MOBILE_MIGRATION_REMAINING_CHECKLIST.md) ← อัปเดต checkbox ตอนทำต่อ  
- แผนเต็ม: [`../docs/MOBILE_APP_API_MIGRATION_PLAN.md`](../docs/MOBILE_APP_API_MIGRATION_PLAN.md)  
- สัญญา API: [`../docs/MOBILE_API_CONTRACT.md`](../docs/MOBILE_API_CONTRACT.md)

## คำสั่งที่ใช้บ่อย

```text
cd mobile_app
flutter pub get
flutter analyze
flutter test
```

ตรวจก่อนทดสอบจริง / ส่งต่อ QA (analyze + เทสต์ทั้งหมดใน `test/`):

```text
powershell -ExecutionPolicy Bypass -File scripts/verify_release_ready.ps1
```

บน PowerShell เก่าให้ใช้ `;` แทน `&&` เมื่อต่อคำสั่ง

## ทดสอบบนเครื่องจริง / ต่อ API

- **ค่าเริ่มต้น:** `https://staging.wtms.thaien.co.th/` (staging ที่ deploy แล้ว) — ไม่ต้องส่ง `dart-define` ถ้าทดสอบกับ staging
- **Local XAMPP:**  
  `flutter run --dart-define=API_BASE_URL=http://tesgroup.local/`
- **Android emulator → Laravel บน PC:**  
  `flutter run -d android --dart-define=API_BASE_URL=http://10.0.2.2/tesgroup/public/`
- **Production (ภายหลัง):** ส่ง `API_BASE_URL` ตอน build release ให้ตรงโฮสต์จริง
- **โหมดอุปกรณ์ vs จำลอง:** ใน `lib/utils/services.dart` ฟิลด์ `runOnMobliePhone` (ใช้ควบคุมพฤติกรรมเช่น QR / mock บางจุด) ให้ตรงกับสภาพที่ทดสอบ
- **ล็อกอิน:** ต้องมี backend ตามสัญญา API และบัญชีทดสอบที่ถูกต้อง — ดู `../docs/MOBILE_API_CONTRACT.md`  
  - **Planned:** login หลักด้วย IMEI + ปุ่มสลับ username/password — requirement [`../docs/MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](../docs/MOBILE_IMEI_LOGIN_REQUIREMENTS.md)

## ล็อกในแอป (ดูได้จากหน้า Login)

- ที่หน้า Login **กดค้าง**ที่บรรทัด `© TES Group` (มุมล่าง) จะเปิดหน้า **ล็อกแอป** — อ่านข้อความ รีเฟรช คัดลอก แชร์ หรือล้างได้ (ใช้ debug / ออฟไลน์)
- **บนเซิร์ฟเวอร์ (หลัก):** แอปส่งชุดเหตุการณ์ไป `POST api/mobile/logs` (Sanctum) แบบ batch — Laravel เขียนลง `storage/logs/mobile-app-*.log` พร้อม **user จาก token, IP, User-Agent** และข้อมูล **device / location (จาก client)** ดู `config/logging.php` ช่อง `mobile_app` และ `docs/MOBILE_API_CONTRACT.md` §1.1
- **Android / Windows / desktop:** ไฟล์ `tes_mobile_app.log` ในโฟลเดอร์ support ของแอป (สำรองเมื่อยังไม่มี token หรือเน็ตหลุด)
- **Web (Chrome):** เก็บในหน่วยความจำของแท็บ — ดูเพิ่มใน DevTools → Console; การส่งขึ้นเซิร์ฟเวอร์ทำเมื่อมี Bearer token เหมือนมือถือ
- มีการบันทึก **ข้อผิดพลาด Flutter** และสรุปผล **GET/POST** ของ `Services.getData` / `postData` (ไม่เขียน token ลงล็อก)

## Flutter resources

- [Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Cookbook](https://docs.flutter.dev/cookbook)
- [Documentation](https://docs.flutter.dev/)
