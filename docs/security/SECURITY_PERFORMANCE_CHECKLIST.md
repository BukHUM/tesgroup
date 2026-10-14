# WTMS Flutter (`mobile_app`) — Security & Performance Roadmap

เอกสารนี้สรุปจากการตรวจโค้ดใต้ `mobile_app/` **ไม่รวม** `old_version/` (ถ้ามี)  
ใช้เป็นแผนงานจริงได้: เรียงตามลำดับที่แนะนำ + checkbox

**นโยบายประสิทธิภาพแอปมือถือ (เป้าเร็วที่สุด, cache, TTL):** [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md)  
**แผนรีวิวโค้ดทั้งแอป:** [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md)  
**Baseline ก่อน/หลัง:** [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md)  
**กฎ Cursor สำหรับ AI:** [`.cursor/rules/mobile-performance.mdc`](../.cursor/rules/mobile-performance.mdc)

**อัปเดตล่าสุด:** ดำเนินการครบตามขอบเขตที่ทำได้ใน repo — รายการที่เหลือเป็นงานต่อเนื่อง / ขึ้นกับธุรกิจหรือการวัดจริง

---

## Phase 0 — วัด baseline (ทำก่อนลงมือหนัก)

- [x] **P0.1** รัน `flutter analyze` และ `flutter test` ให้เขียวเป็น baseline CI  
- [x] **P0.2** รัน `dart run dependency_validator` หรืออย่างน้อย `flutter pub outdated` แล้วบันทึกแพ็กเกจที่ lag / มี CVE  
  - บันทึกไว้ที่ `mobile_app/tool/pub_outdated_snapshot.txt` (รันใหม่เมื่ออัปเดตแพ็กเกจ)  
- [ ] **P0.3** บันทึก profile การใช้งานจริง: หน้าที่ช้า (DevTools Performance / CPU profiler), ขนาด APK/IPA, เวลา cold start  
  - กรอกตารางใน [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) รอบ `baseline-001` (§5–§7)  
  - *ยังทำบนเครื่องพัฒนาได้เท่านั้น — release APK ผ่าน build แล้ว (~70MB ก่อน store optimization)*  

---

## Phase 1 — Security (ลำดับความสำคัญสูง)

### 1.1 Transport & API endpoint

- [x] **S1.1** **Production บังคับ HTTPS** — `lib/config/api_config.dart` + `ALLOW_INSECURE_HTTP` + `main` validate  
  - แยก `--dart-define=API_BASE_URL` สำหรับ staging / production  
- [x] **S1.2** **Android Network Security** — cleartext จำกัดใน `android/.../network_security_config.xml`  
- [ ] **S1.3** (ถ้าต้องการระดับสูง) **Certificate pinning** — ยังไม่ลง implementation; ดูคอมเมนต์ใน `api_config.dart`  

### 1.2 Credential & token storage

- [x] **S2.1** token ใน **encrypted storage** (`flutter_secure_storage` + `TokenSecureStore`) + migration จาก prefs  
- [x] **S2.2** **ไม่ log token / Authorization** ใน release — `appDebugLog` + `redactSensitiveLogText`; แทนที่ `print` ใน `lib/`  
- [x] **S2.3** `_logApiResult` / mobile log — body error ไม่ส่งขึ้น `api/mobile/logs`; redact ก่อนเขียนไฟล์  

### 1.3 Build-time & runtime hardening

- [x] **S3.1** **กัก mock QR** — `runOnMobliePhone` ใน release เป็นเครื่องจริงเสมอ; debug ใช้ `ALLOW_MOCK_QR`  
- [x] **S3.2** **Android:** R8 + `proguard-rules.pro`; `compileSdk` ขั้นต่ำ 36 สำหรับ app + subprojects  
- [x] **S3.3** **iOS:** `NSAllowsLocalNetworking` ใน `Info.plist` (ช่วย dev LAN)  
- [x] **S3.4** **exported components** — ตรวจแล้ว: มีเฉพาะ `MainActivity` exported (ปกติสำหรับ launcher)  

### 1.4 App logic & supply chain

- [x] **S4.1** **session / logout** — `POST api/auth/logout` (Sanctum revoke) + แอปเรียก `Services.revokeAuthTokenOnServer()` ก่อนล้าง token ใน `_performLogout`  
- [ ] **S4.2** **re-auth** (PIN / biometrics) สำหรับ flow อ่อนไหว — *ดูแผน [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md)*  
- [ ] **S4.2b** **IMEI / device-bound login** — enforce ฝั่ง server, 1 IMEI ต่อ user, ล้าง binding จาก `/users` — *requirement [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md)*
- [x] **S4.3** **dependency** — บันทึกความเสี่ยง `scoped_model` + `flutter_bluetooth_serial` ใน `pubspec.yaml` + snapshot outdated  
- [ ] **S4.4** (ถ้ามี store) **Play App Signing / obfuscation** — ใช้ `scripts/build_release_apk.ps1` (`--obfuscate` + split debug info); นโยบายลงนาม Google ทำตาม Play Console  

---

## Phase 2 — Performance (ลำดับผลกระทบต่อผู้ใช้)

### 2.1 Network & I/O

- [x] **PF2.1** ลดการ refetch ซ้ำจากหน้าแรก — debounce `fetchHomeCollectionStats` หลัง `Navigator.pop` (`_scheduleHomeStatsRefresh`)  
- [ ] **PF2.2** JSON ใหญ่: `compute()` / isolate — *ทำหลังมีโปรไฟล์จริง (P0.3)*  
- [x] **PF2.5** Cache รายการ `hos`/`fac` + สถิติหน้าแรก (SQLite SWR)  
- [x] **PF2.6** แยก login payload — `GET api/mobile/sync/master-data` + cache 24 ชม.  
- [x] **PF2.7** QR incremental — `POST api/mobile/sync/qr` + `qr_by_hospital` SQLite  
- [x] **PF2.8** Outbox ออฟไลน์ (เฟส 1) — `mobile_outbox` + sync FIFO + `Idempotency-Key` บน departure/check-in/out  
- [x] **PF2.9** `tank_ids` — JOIN aggregate แทน correlated subquery ในรายการ mobile  
- [x] **PF2.3** `AppApiClient` — client แบบ lazy + `dispose()` เมื่อ `AppLifecycleState.detached`  
- [ ] **PF2.4** รูปเครือข่าย: `cacheWidth` / `ResizeImage` — *ยังไม่ลงทุกจุดที่โหลดรูป*  

### 2.2 UI & build

- [x] **PF3.1** ลด `print` ใน hot path — คู่ S2.2  
- [x] **PF3.2** SQL รายการเปิด mobile (`MobileOpenTransactionListQuery`) — JOIN aggregate, กรองวันนี้ใน SQL, ดึงเฉพาะ `collection_day_json` (ไม่ส่ง schedule เต็ม)  
- [x] **PF3.3** รายการยาว: pagination `page`/`per_page` + scroll โหลดเพิ่ม (hos/fac)  
- [x] **PF3.6** `MobileTransactionController` — cache `appver` / built list / home stats; `include_hoscode`/`include_stats`; employee scope ใน SQL; ดู [`MOBILE_TRANSACTION_CONTROLLER_TODO.md`](./MOBILE_TRANSACTION_CONTROLLER_TODO.md)  
- [ ] **PF3.4** `GoogleFonts` bundle ใน release — *trade-off ขนาดแอป — ยังใช้ runtime fetch*  
- [x] **PF3.5** หน้าแรก timer 1 วิ — นาฬิกาใช้ `ValueNotifier` + `ValueListenableBuilder` ไม่ `setState` ทั้งต้นไม้เมนู  

### 2.3 Build & release

- [x] **PF4.1** `--split-debug-info` — อยู่ใน `mobile_app/scripts/build_release_apk.ps1`  
- [x] **PF4.2** `flutter build apk` ด้วย `--obfuscate` — สคริปต์เดียวกัน  
- [ ] **PF4.3** ตรวจ asset ใน `pubspec.yaml` — *ยังไม่ลบ asset; แนะนำรีวิวรูป jpg ขนาดใหญ่ก่อน store*  

---

## Phase 3 — การทดสอบและปฏิบัติการ (ongoing)

- [x] **T3.1** integration smoke — `integration_test/app_boot_test.dart` (boot + ฟิลด์ล็อกอิน); รันบนอุปกรณ์:  
  `flutter test integration_test/app_boot_test.dart -d <device_id>`  
- [ ] **T3.2** Security review รอบ release: OWASP MASVS — *เลือกระดับองค์กรแล้วใช้เป็นรายการตรวจก่อนปล่อย*  
- [x] **T3.3** **Incident / revoke** — ล็อกเอาท์แอปเรียก `api/auth/logout` แล้วล้าง secure storage; ฝั่งเซิร์ฟเวอร์สามารถ revoke token อื่น ๆ ผ่าน Sanctum / ลบใน DB ตามนโยบาย  

---

## สรุปสั้น ๆ (หัวข้อที่พบจากโค้ดปัจจุบัน)

| หัวข้อ | สถานะโดยรวม | การกระทำแนะนำ |
|--------|----------------|----------------|
| Base URL | HTTPS ใน release + defines | ตั้ง `API_BASE_URL` ตอนบิลด์ production |
| Token | secure storage + revoke API | ตรวจ session length บน Laravel |
| Mock / bypass QR | debug เท่านั้น | ใช้ `ALLOW_MOCK_QR` |
| Logging | redact + ไม่ส่ง body error ขึ้น remote | ทบทวนเป็นประจำ |
| HTTP client | lazy + dispose + timeout | pinning เมื่อพร้อม (S1.3) |
| UI lists | บางส่วน | pagination ตาม P0.3 |

---

*อัปเดตล่าสุด: checklist สอดคล้องกับการเปลี่ยนแปลงใน repo (Flutter + Laravel API logout).*
