# WTMS Flutter (`mobile_app`) — Security & Performance Roadmap

เอกสารนี้สรุปจากการตรวจโค้ดใต้ `mobile_app/` **ไม่รวม** `old_version/` (ถ้ามี)  
ใช้เป็นแผนงานจริงได้: เรียงตามลำดับที่แนะนำ + checkbox

---

## Phase 0 — วัด baseline (ทำก่อนลงมือหนัก)

- [ ] **P0.1** รัน `flutter analyze` และ `flutter test` ให้เขียวเป็น baseline CI  
- [ ] **P0.2** รัน `dart run dependency_validator` หรืออย่างน้อย `flutter pub outdated` แล้วบันทึกแพ็กเกจที่ lag / มี CVE  
- [ ] **P0.3** บันทึก profile การใช้งานจริง: หน้าที่ช้า (DevTools Performance / CPU profiler), ขนาด APK/IPA, เวลา cold start  

---

## Phase 1 — Security (ลำดับความสำคัญสูง)

### 1.1 Transport & API endpoint

- [ ] **S1.1** **Production บังคับ HTTPS** — ตอนนี้ `ApiConfig` default เป็น `http://` (`lib/config/api_config.dart`) เหมาะ dev เท่านั้น  
  - แยก build flavor / `--dart-define` สำหรับ staging vs production  
  - ปฏิเสธ `http://` ใน release หรือแสดง error ชัดเจน  
- [ ] **S1.2** **Android Network Security** — ถ้ายังต้องใช้ HTTP ใน dev ให้จำกัด cleartext เฉพาะ domain/IP dev (ไม่เปิดทั้งแอป)  
- [ ] **S1.3** (ถ้าต้องการระดับสูง) **Certificate pinning** สำหรับโดเมนหลัก — ใช้แพ็กเกจที่ดูแลดี + แผน rotate cert  

### 1.2 Credential & token storage

- [ ] **S2.1** ย้าย token จาก `SharedPreferences` ไป **encrypted storage** (`flutter_secure_storage` หรือ platform channel + Keystore/Keychain) — ปัจจุบัน `Services.getToken()` อ่านจาก prefs (`lib/utils/services.dart`)  
- [ ] **S2.2** ตรวจว่า **ไม่ log token / Authorization / body ที่มีรหัสผ่าน** — มี `print(...)` / log หลายจุดใน `lib/` (เช่น controller ต่าง ๆ) ควรแทนด้วย `AppFileLogger` + redact หรือตัดใน release  
- [ ] **S2.3** ตรวจ `_logApiResult` / mobile log pipeline — ยืนยันว่าไม่ส่งข้อมูลอ่อนไหวเกินจำเป็นไป `api/mobile/logs`  

### 1.3 Build-time & runtime hardening

- [ ] **S3.1** ลบหรือ **กัก `runOnMobliePhone == false`** ให้ใช้ได้เฉพาะ **debug** — ตอนนี้เป็น `final bool` ใน `Services` และมีการ **inject QR / bypass flow** หลายที่ (สแกน, empscan, damage ฯลฯ) อันตรายถ้า release เปิดผิด  
  - แนะนำ: `const bool.fromEnvironment('ALLOW_MOCK_QR', defaultValue: false)` + `assert(kDebugMode)`  
- [ ] **S3.2** **Android:** เปิด R8/Proguard + keep rules สำหรับ reflection ที่จำเป็น  
- [ ] **S3.3** **iOS:** App Transport Security — อนุญาต HTTP เฉพาะ dev ถ้าจำเป็น  
- [ ] **S3.4** ตรวจ **exported components** ใน `AndroidManifest.xml` (ปัจจุบัน `MainActivity` exported — ปกติสำหรับ launcher)  

### 1.4 App logic & supply chain

- [ ] **S4.1** ทบทวน **session lifetime / refresh / logout** — revoke token ฝั่งเซิร์ฟเวอร์ + ล้าง secure storage  
- [ ] **S4.2** จำกัดสิทธิ์ sensitive flow (เช่น ลบรายการ, บันทึกน้ำหนัก) ด้วย **re-auth** (PIN / biometrics) ถ้าธุรกิจต้องการ  
- [ ] **S4.3** ตรวจ dependency: `scoped_model` เก่า, `flutter_bluetooth_serial` — ทางเลือกที่ดูแล security patch ดีกว่าหรือไม่  
- [ ] **S4.4** (ถ้ามี store) **Play App Signing / code obfuscation** ตามนโยบาย Google  

---

## Phase 2 — Performance (ลำดับผลกระทบต่อผู้ใช้)

### 2.1 Network & I/O

- [ ] **PF2.1** ตรวจ **ซ้ำซ้อนการเรียก API** หลัง `Navigator.push` (หลายหน้า `then` → refetch) — รวมเป็น service/cache ชั้นเดียว  
- [ ] **PF2.2** JSON ใหญ่: พิจารณา `compute()` / isolate สำหรับ parse หนัก (หลังวัดใน Phase 0)  
- [ ] **PF2.3** `AppApiClient` ใช้ `http.Client` เดียว — ตรวจ **ปิด client** ตอน tearDown / ใช้ `IOClient` + connection pooling ตามแนวทาง `http` package  
- [ ] **PF2.4** รูปจากเครือข่าย: ใช้ `cacheWidth` / `ResizeImage` / package caching ลด memory peak  

### 2.2 UI & build

- [ ] **PF3.1** ลด `print` ใน hot path — ลด I/O และข้อมูลรั่ว (คู่กับ S2.2)  
- [ ] **PF3.2** รายการยาว (`DataTable` / `ListView` ใหญ่): **pagination / lazy load** แทนโหลดทั้งก้อน  
- [ ] **PF3.3** `GoogleFonts` — พิจารณา **bundle font** สำหรับ release เพื่อลด network ครั้งแรก (trade-off กับขนาดแอป)  
- [ ] **PF3.4** หน้าแรก: timer 1 วินาที — ยืนยันว่า `setState` ไม่ rebuild ทั้งต้นไม้เมนู (ใช้ `ValueListenableBuilder` หรือแยก widget ถ้าวัดแล้วหน่วง)  

### 2.3 Build & release

- [ ] **PF4.1** `--split-debug-info` + symbol upload สำหรับ crash บน production  
- [ ] **PF4.2** `flutter build apk/appbundle` ด้วย `--obfuscate` (คู่กับ S3.2)  
- [ ] **PF4.3** ตรวจขนาด asset ใน `pubspec.yaml` — ลบ asset ที่ไม่ใช้ / บีบรูป  

---

## Phase 3 — การทดสอบและปฏิบัติการ (ongoing)

- [ ] **T3.1** เพิ่ม integration test สำหรับ login + 1–2 flow หลัก (มี `integration_test` ใน `pubspec.yaml` แล้ว)  
- [ ] **T3.2** Security review checklist รอบ release: OWASP MASVS ระดับที่องค์กรเลือก  
- [ ] **T3.3** บันทึก incident response: วิธี revoke token / แจ้งผู้ใช้อัปเดตแอป  

---

## สรุปสั้น ๆ (หัวข้อที่พบจากโค้ดปัจจุบัน)

| หัวข้อ | สถานะโดยรวม | การกระทำแนะนำ |
|--------|----------------|----------------|
| Base URL | default `http://` | บังคับ HTTPS ใน production + แยก env |
| Token | เก็บใน `SharedPreferences` | ย้ายไป secure storage |
| Mock / bypass QR | `runOnMobliePhone` | จำกัด debug / build flag เท่านั้น |
| Logging | `print` หลายจุด + API log | redact + ปิดใน release |
| HTTP client | timeout มีแล้ว (`AppApiClient`) | พิจารณา pinning + lifecycle |
| UI lists | ตารางหนาแน่ในหลายหน้า | pagination / lazy |

---

*อัปเดตล่าสุด: สร้างจากการสแกน `mobile_app/lib` และ config หลัก — ปรับ checklist ตามผลวัดจริงใน Phase 0.*
