# แผนพัฒนา Mobile App (`mobile_app`) และเชื่อมต่อ API ระบบใหม่

เอกสารอ้างอิงสำหรับทีมพัฒนา — สรุปจากโค้ดใน repo และ `routes/api.php` / `routes/web.php` ของ Laravel

**อัปเดต:** พ.ค. 2026 — **เฟส 1 (ดำเนินการต่อ):** `AppApiClient` (`lib/api/app_api_client.dart`) รวม HTTP ไป Laravel; `Services` คง token / `appver` / dialog; ตัด `host1`, `eqmPDF`, `getwwwAPI`, Z.com ออกจากแอปใหม่แล้ว; **เอกสารมือถือ:** `GET /api/mobile/documents/a5` (PNG + `doc=receipt`); หน้า `PrintReceipt` แชร์ PNG ได้ (Bluetooth ESC/POS ยังไม่เปิด); **`dart analyze lib/`** ยังต้องไล่โมดูล legacy อื่นเป็นระยะ

**แผน UX/UI และออฟไลน์ (แยกเอกสาร):** [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md)

## Backlog — damage capture & camera

| รายการ | สถานะ | หมายเหตุ |
|--------|--------|----------|
| `damage/captuebins/*` (กล้อง / crop / บันทึก base64) | **ทำแล้ว (พ.ค. 2026)** | สอดคล้อง `image_picker` ^1 / `image_cropper` ^9; `CaptureBinPage` ห่อ **`TesScreenScaffold`** แล้ว (ปุ่มโหลดรูปจากเซิร์ฟเวอร์ + หน้าทดสอบกล้อง); ทดสอบบนอุปกรณ์จริงยังเป็นขั้นตอนของทีม |
| `damage/damage.component.dart` | **ปรับ UX แล้ว** | `TesGradientActionButton` แทน `RaisedButton`, ตารางใช้ `AppTheme` + `dataRowMinHeight`/`dataRowMaxHeight`, scroll แนวนอนเล็กน้อยสำหรับ `DataTable` |

**ทำแล้ว (อ้างอิง):** `damage.page.dart` ห่อ shell แล้ว; flow ถ่าย/ครอป/อัปโหลดใน `captuebins` ใช้งานได้ระดับ compile

**Phase 3 — shell ธีมเดียวกับ home (พ.ค. 2026):** ปรับแล้ว — `signature/signature.page.dart`, `documents/doc011.page.dart`, `documents/imagesdoca5/imagesdoca5.page.dart` (ลบ `material_legacy`), `printpos/*` ที่เป็น `Scaffold`, `map/map.page.dart` (placeholder `MapPage` แทนไฟล์คอมเมนต์ทั้งก้อน); `doc011` ใช้ `imageFromAssetBundle` แทน `pdfImageFromImageProvider` ให้เข้ากับแพ็กเกจ `printing` รุ่นปัจจุบัน — **`dart analyze lib/documents/` ผ่านแล้ว (ไม่มี issues)** หลังแก้ `FeildData`/`LineModel`/`SignImage` null-safety, `PrintDocumentA5` + `MemoryImage`, `PrintDetail` border API ของ `pdf` 3.12 และ `List()` เก่า

---

## การตัดสินใจล่าสุด (เฟส 0 — ขอบเขตระบบใหม่)

| หัวข้อ | การตัดสินใจ |
|--------|----------------|
| **การค้นหา host (Z.com)** | **ไม่ใช้** — ไม่อ้างอิง `tes-systems.co.th` / `hostZCom` / `getwwwAPI()` แบบเดิมอีกต่อไป |
| **รายงาน / PDF (`eqmPDF`, `DocA5`)** | **ไม่ใช้** — ไม่ดึง PDF จากบริการ `eqmPDF` แยกต่างหาก |
| **ระบบรายงานใหม่** | **ใช้ Laravel ใน repo นี้เป็นที่รวมทุกอย่าง** — API, ธุรกรรม, และการทำรายงาน/เอกสารสำหรับมือถืออยู่ภายใต้โครงสร้าง Laravel (controller, route, view หรือ export PDF ผ่าน Laravel) |

ผลกระทบต่อแอปเก่า: ต้องเลิกพึ่ง `LocalwwwAPI`, `host2` แบบประกอบจาก IP ที่ Z.com ส่งมา, และทุก URL ที่ชี้ไป `.../eqmPDF/...`

---

## 1. บริบทและขอบเขต

| รายการ | รายละเอียด |
|--------|------------|
| **แหล่งโค้ดหลัก** | `mobile_app/` — พัฒนาต่อจากชุดนี้ |
| **อ้างอิงเท่านั้น** | `mobile_app/old_version/` — **ไม่แก้ไข** ใช้เปรียบเทียบพฤติกรรม/endpoint เมื่อต้องยืนยันว่าเวอร์ชันเก่าทำอะไร |
| **เป้าหมาย** | เชื่อมต่อ **Laravel ใน repo นี้เท่านั้น** — base URL คงที่ต่อ environment (`APP_URL` + prefix `/api`) ไม่ใช้ backend แยก `wwwAPI` / Z.com / `eqmPDF` |
| **แพ็กเกจ** | `pubspec.yaml` ใช้ `name: flutterapp`; entry ที่ `mobile_app/lib/main.dart` |

---

## 2. สถาปัตยกรรมปัจจุบันของแอป (สภาพก่อนย้าย — อ้างอิง)

### 2.1 เลเยอร์เครือข่าย (`mobile_app/lib/api/app_api_client.dart` + `mobile_app/lib/utils/services.dart`)

- **Base URL:** `ApiConfig.normalizedRoot()` — ไม่มี Z.com / `host1` / ประกอบ IP
- **HTTP:** `AppApiClient` ใช้แพ็กเกจ `http` — GET/POST ไปที่ base + path สัมพัทธ์ (`api/...`)
- **`Services`:** โหลด token, progress dialog, ตรวจ `appver`, แจ้งอัปเดตแอป
- **Header:** `Authorization: Bearer {token}` + การถอดรหัส `fnDeCryptToken` (ผูก backend เก่า — พิจารณาเปลี่ยนในเฟส 1–2)
- **POST body:** `application/x-www-form-urlencoded`
- **บังคับเวอร์ชันแอป:** เช็ค `body["appver"]` — ตัดสินใจว่าจะคงกฎนี้บน API Laravel หรือย้ายเป็น header / endpoint แยก

### 2.2 รูปแบบ response ที่ UI คาดหวังโดยทั่วไป

- `fnsuccess` (`'true'` / `'false'`)
- `data`, `message`
- Login / validate: อาจมี `user`, `allpos`, `qr`, `tes_token`, `secret`, `appver`

### 2.3 ข้อมูลในเครื่อง (`SharedPreferences`)

ตัวอย่างคีย์จาก `Services`: `LocalToken`, `LocalUserProfile`, `LocalAllPOS`, `LocalQRCODE`, ~~`LocalwwwAPI`~~ (ไม่จำเป็นหากไม่ใช้ Z.com), `LocalManualAddQRCODE` ฯลฯ

### 2.4 โมดูลฟีเจอร์หลัก

| โมดูล | บทบาทโดยย่อ | หมายเหตุการย้าย (เอกสาร/รายงาน) |
|--------|----------------|-------------------------------------|
| `login/` | Login, restore session, sync manual | ใช้ API Laravel |
| `checkinprepare/`, `checkin/` | check-in, โรงพยาบาล, tank | API Laravel |
| `hospitals/`, `factory/` | รายการ mobile transaction | API Laravel |
| `hosptransection/` | ธุรกรรม, สแกน, Bluetooth | API Laravel |
| `signature/` | ลายเซ็น + **เคยดึง PDF ผ่าน `eqmPDF/DocA5/`** | ต้องเปลี่ยนเป็น route Laravel (ดูเฟส 0 ด้านล่าง) |
| `documents/`, `printpos/` | **เคย GET PDF จาก `hostA5`** | ต้องเปลี่ยนเป็น route Laravel |
| `firstweight/`, `change/`, `reqchangepos/`, `damage/`, `empscan/`, `manual/`, `map/` | ตามเดิม | API Laravel |

---

## 3. Inventory — endpoint ที่แอปเรียก (หลัง `wwwAPI/` เดิม)

ใช้เป็นตารางต้นทางสำหรับ map กับ **`/api/...` บน Laravel**

| Path สัมพัทธ์ (ระบบเก่า) | โมดูล / การใช้งาน |
|---------------------------|-------------------|
| `api/auth/login` | Login (username + password) |
| `api/auth/login-imei` | **planned** — Login ด้วย IMEI/รหัสเครื่อง (ดู [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md)) |
| `api/auth/getUserLogin` | ตรวจ token ตอนเปิดแอป |
| `api/localstorage/data/save` | sync manual |
| `api/getdatetime` | Home |
| `api/mobiletransection/allfacAndCheckin` | Check-in prepare |
| `api/mobiletransection/hos` | Hospitals, check-in prepare |
| `api/mobiletransection/fac` | Factory |
| `api/mobiletankforchange` | Change, check-in prepare |
| `api/checkin` | Check-in |
| `api/savetanknoscanqrcode` | Change, check-in prepare |
| `api/transectiondtl/get`, `del`, `save` | Hospital transaction |
| `api/tanknoscan/changeto` | Hospital transaction |
| `api/transectiondtl/signature/save`, `signature/get` | Signature |
| `api/transectionemp/get`, `del` | Emp scan |
| `api/addEmployeeToTransection` | Emp scan |
| `api/damage/binswaitapprove/*` | Damage |
| `api/firstweight/*` | First weight |
| `api/requestchange/*` | Request change position |

**เดิม — นอก `apiUrl` (จะตัดออก):** GET ไป `{base}/eqmPDF/DocA5/?no=...&doc=...` และ receipt ใน `printpos/printreceipt.dart` → **แทนที่ด้วย Laravel เท่านั้น** (ไม่มี path แบบ `eqmPDF` แยกนอกแอป)

---

## 4. ความต่างเชิงเทคนิค — เก่า vs Laravel ใน repo

- URL Laravel: **`{APP_URL}/api/...`** (ไม่มี segment `wwwAPI/`)
- มี CORS, `HandleApiAuthentication`, Sanctum บนกลุ่ม `api`
- รายงานฝั่งเว็บมีอยู่แล้วบางส่วน: `routes/web.php` — `ReportController` (`reports.index`, `reports.daily`, `reports.export` ฯลฯ) และ view ใน `resources/views/reports/`
- แอปมือถือต้องมี **ชุด route/controller เฉพาะ** สำหรับ: JSON ตามสัญญาเดิม, หรือ PDF/stream ที่สร้างจาก Laravel (ไม่ใช้ `eqmPDF`)

---

## 5. เฟส 0 — รายละเอียดการดำเนินการ (เริ่มที่นี่)

เป้าหมายเฟส 0: **ล็อกสเปคและโครงสร้าง** ให้ทีม backend / mobile / reporting ใช้ภาษาเดียวกัน ก่อนแก้ Flutter จำนวนมาก

### 5.1 กำหนด Base URL และ configuration (ไม่ใช้ Z.com)

| งาน | รายละเอียด |
|-----|------------|
| ล็อกค่า environment | ใช้ `APP_URL` ใน `.env` เป็นต้นทางเดียวสำหรับ API มือถือ เช่น `https://tesgroup.example.com` → แอปเรียก `https://tesgroup.example.com/api/...` |
| ไม่เก็บ host แบบ dynamic | ลบออกจากแผนออกแบบ: `useHostFromZCom`, `getwwwAPI`, `LocalwwwAPI`, การแปลง IP จาก Z.com |
| มือถือ | กำหนดวิธี config บนแอป (hardcode ชั่วคราว / `--dart-define` / ไฟล์ config ต่อ flavor) ให้ชี้ไปที่ `APP_URL` เดียวกับ backend |
| HTTPS | วางแผนใช้ HTTPS บน production; ระบุนโยบาย cleartext สำหรับ dev เท่านั้น |

### 5.2 รายงานและเอกสาร — ทั้งหมดใน Laravel (แทน eqmPDF)

**หลักการ:** ทุก output ที่เคยมาจาก `eqmPDF` (เช่น `DocA5/?no=&doc=`, receipt) ต้องมีคู่แข่งใน Laravel ภายใต้ namespace ชัดเจน (แนะนำแยกเป็นกลุ่ม “เอกสารมือถือ” ไม่ปนกับเว็บ report ทั่วไปถ้าจำเป็นต่างสิทธิ์)

| งาน | รายละเอียด |
|-----|------------|
| สำรวจจุดใช้ใน Flutter | ไฟล์ที่อ้าง `eqmPDF` / `hostA5` / `getwwwAPI` + `DocA5`: เช่น `signature/signature.page.dart`, `documents/imagesdoca5/imagesdoca5.controller.dart`, `printpos/printreceipt.dart` (และจุดที่คล้ายกัน) — ทำรายการเป็น checklist ในงานเฟส 1 |
| ออกแบบ route Laravel | ตัวอย่างทิศทาง (ตั้งชื่อจริงตามมาตรฐานทีม): `GET /api/mobile/documents/{transaction}` หรือ `GET /api/mobile/documents/pdf?type=doc011,doc012&transaction_id=` พร้อม auth |
| รูปแบบส่งให้แอป | เลือกอย่างใดอย่างหนึ่งหรือผสม: (ก) response เป็น `application/pdf` + binary (ก) JSON มี `url` ชั่วคราว signed ไปยัง route Laravel (ข) HTML สำหรับ WebView ภายในแอป |
| ความสอดคล้องกับเว็บ | ใช้ข้อมูลจากตารางเดียวกับที่ `ReportController` / ธุรกรรมใช้ เพื่อไม่ให้ตัวเลขคนละชุด |
| ลายเซ็น | endpoint `signature/save` และการ “ดึงเอกสารหลังลงลายเซ็น” ต้องชี้ไปที่ service เดียวกันใน Laravel ไม่ redirect ไป `eqmPDF` |

อ้างอิงโครงสร้างรายงานที่มีในโปรเจกต์: `ReportController`, `resources/views/reports/*`, `routes/web.php` (กลุ่ม `/reports`)

### 5.3 สัญญา API (API contract)

| งาน | รายละเอียด |
|-----|------------|
| ตาราง mapping | สำหรับทุกแถวใน section 3: ระบุ **HTTP method**, **path Laravel**, พารามิเตอร์ (query/body), รูปแบบ body (แนะนำ **JSON** สำหรับระบบใหม่), ตัวอย่าง response, รหัส error |
| Auth | กำหนดว่า mobile ใช้ **Laravel Sanctum** (แนะนำ): header `Authorization: Bearer {plainToken}` หรือรูปแบบอื่นที่ทีมล็อก — **เลิก** `tes_token`/`secret`/`fnDeCryptToken` เมื่อ backend พร้อม |
| ความเข้ากันได้ชั่วคราว | ถ้าต้องคงรูปแบบ `fnsuccess` / `data` / `message` เพื่อลดการแก้ UI ระบุชัดใน contract |
| `appver` | ตัดสินใจ: เก็บใน JSON ทุก response, หรือ endpoint แยก `/api/mobile/app-version`, หรือเลิกบังคับบน client |

### 5.4 ความปลอดภัยและสิทธิ์

| งาน | รายละเอียด |
|-----|------------|
| Middleware | route มือถือที่คืน PDF/ข้อมูลธุรกรรมต้องผ่าน auth เดียวกับ API อื่น |
| Signed URL | ถ้าใช้ URL ดาวน์โหลดชั่วคราว กำหนดอายุและ scope (transaction_id + user) |

### 5.5 Deliverable สิ้นเฟส 0 (Checklist)

- [x] เอกสาร “API contract” ฉบับแรก — **`docs/MOBILE_API_CONTRACT.md`** (auth + datetime + ตาราง mapping ธุรกรรม + แผนเอกสารแทน eqmPDF + หมายเหตุ path ที่ Flutter ต้องแก้)
- [x] ตาราง “เอกสารเดิม DocA5 / receipt → route/controller Laravel” — อยู่ใน §3 ของ `MOBILE_API_CONTRACT.md` (สถานะออกแบบ / ยังไม่ implement)
- [x] ยืนยัน base URL / `.env` ต่อสภาพแวดล้อม — ล็อกหลักการใน contract §0–§1 และ `mobile_app/lib/config/api_config.dart` + `APP_URL` ใน `.env`
- [x] ยืนยันเลิก Z.com และเลิก `eqmPDF` ในเอกสารออกแบบ — §0 `MOBILE_API_CONTRACT.md` และแผน §5.1–5.2
- [ ] (ถ้าทำใน repo) เพิ่ม stub route หรือ OpenAPI/comment ใน `routes/api.php` เป็น placeholder ตาม naming ที่ล็อกแล้ว — *optional หลังล็อกชื่อ path*

### 5.6 สถานะหลังปิดเฟส 0 (เอกสาร) — พ.ค. 2026

งานเอกสารเฟส 0 **ปิดตามขอบเขต checklist ด้านบน** แล้ว (ยกเว้น stub ใน `api.php` ซึ่งยังไม่บังคับ)

**เฟส 1 — สิ่งที่ยังไม่ทำ (สรุป)**

| หัวข้อ | สถานะ |
|--------|--------|
| แก้ Flutter `apiUrl` ให้เป็นชื่อ canonical (ลด alias ระยะยาว) | ยังไม่ทำ — **ทางเลือก** หลังมี alias แล้ว |
| Legacy `POST` aliases ใน `routes/api.php` | **ทำแล้วบางส่วน** (ชุด mobiletransection / transectiondtl / transectionemp / addEmployeeToTransection) |
| Refactor เลเยอร์ HTTP — แยก `AppApiClient`, base จาก `ApiConfig` | **ทำแล้ว (พ.ค. 2026)** — `lib/api/app_api_client.dart`; `Services.getData` / `postData` เรียก client นี้ |
| ลบโค้ด Z.com / `LocalwwwAPI` / `host1` / `eqmPDF` / `getwwwAPI` | **ทำแล้วในแอปใหม่** (`mobile_app/lib/`) |
| Implement route เอกสารแทน eqmPDF + แก้ signature / documents / printpos | **DocA5 + receipt PNG + แชร์ใบเสร็จ:** Laravel `GET .../documents/a5`; Bluetooth thermal ยังปิด; **PDF binary จาก Laravel** ยังไม่ทำ |
| ทดสอบ auth + transaction flow ครบกับ path ที่ล็อก | ยังไม่ทำ |
| แก้ `AuthController::tokenAuthentication` ให้ SQL รองรับ DB จริง (MySQL/MariaDB) | **ทำแล้ว** — query โปรไฟล์แบบเดียวกับ `login`; `allPOS` ใช้ `CONCAT` สำหรับทะเบียนรถ |

รายละเอียด mapping: **`docs/MOBILE_API_CONTRACT.md`** §2 และ §6

---

## 6. เฟส 1 เป็นต้นไป (สรุปสั้น — ทำหลังเฟส 0 ล็อกแล้ว)

### เฟส 1 — โครงสร้าง Flutter

อัปเกรด SDK, แยก `ApiClient`, ลบการเรียก Z.com / ประกอบ `hostA5`, เปลี่ยน URL เอกสารไป Laravel

### เฟส 2 — เส้นทางวิกฤติ

Login + Sanctum, datetime, รายการธุรกรรม, flow สแกน + tank

### เฟส 3–4

ฟีเจอร์รอง, E2E, release

---

## 7. ความเสี่ยงและประเด็นตัดสินใจ (อัปเดต)

| ประเด็น | หมายเหตุ |
|---------|-----------|
| Path ไม่ตรงกับ Laravel | ต้อง mapping หรือ alias ฝั่ง server |
| form-urlencoded vs JSON | แนะนำ JSON บน Laravel; ระบุใน contract |
| Token แบบเก่า | แผน migrate เป็น Sanctum ตามเฟส 0 |
| `appver` | ตกลงในเฟส 0 |
| ~~พึ่ง Z.com~~ | **ตัดออก — ไม่ใช้** |
| ~~eqmPDF~~ | **ตัดออก — รายงาน/เอกสารผ่าน Laravel** |

---

## 8. Checklist สรุป (อัปเดต)

**รายการละเอียด + ลำดับก่อน/หลัง + checkbox สำหรับทำต่อ:** [`MOBILE_MIGRATION_REMAINING_CHECKLIST.md`](./MOBILE_MIGRATION_REMAINING_CHECKLIST.md)

- [x] เฟส 0: API contract + mapping เอกสาร (แทน eqmPDF) + base URL — ดู `docs/MOBILE_API_CONTRACT.md` และ §5.5–5.6 ด้านบน  
- [x] เฟส 0: ยืนยันเลิก Z.com / `LocalwwwAPI` / `host1` / `eqmPDF` ในแอปใหม่ — ล็อกใน contract §0 และแผน §5.1  
- [~] Refactor เลเยอร์ API บน Flutter — **`AppApiClient`** แยก HTTP แล้ว; ยังไม่แยก JSON model / retry / logging แบบเต็มรูปแบบ  
- [ ] อัปเกรด Flutter/Dart + dependencies  
- [~] Login + session บน Laravel — ใช้งานในแอปใหม่; ยังไม่มี E2E ครบทุก role  
- [~] รายการ HOS/FAC + datetime — ต่อ API แล้ว; ทดสอบรวมยังไม่ปิด  
- [ ] Flow ธุรกรรม + สแกน + tank  
- [ ] Check-in + localstorage  
- [~] Signature + เอกสารผ่าน Laravel (ไม่ใช้ eqmPDF) — save/get ลายเซ็น + DocA5/receipt PNG; **แชร์ PNG ใบเสร็จ**; Bluetooth ESC/POS + **PDF ไบนารีจาก Laravel** ยังเปิดไม่ครบ  
- [ ] Damage, firstweight, reqchangepos, empscan  
- [ ] ทดสอบอุปกรณ์จริง  
- [ ] นโยบาย `appver` และ release  

---

## 9. อ้างอิงไฟล์หลักใน repo

| ไฟล์ | หมายเหตุ |
|------|-----------|
| `mobile_app/lib/utils/services.dart` | Token, `appver`, UI — HTTP GET/POST ไปที่ `AppApiClient` |
| `mobile_app/lib/api/app_api_client.dart` | Base URL + `http.Client` รวมศูนย์ |
| `mobile_app/login/login.dart` | Login |
| `mobile_app/home/home1.dart` | `getdatetime` |
| `routes/api.php` | API Laravel |
| `routes/web.php` | รายงานเว็บ (`/reports`) — อ้างอิงโครงสร้างรายงาน |
| `app/Http/Controllers/ReportController.php` | ตัวอย่าง reporting ใน Laravel |
| `mobile_app/old_version/` | อ้างอิงเท่านั้น |
| `docs/MOBILE_API_CONTRACT.md` | ตารางสัญญา API + mapping เก่า → Laravel (เติมคู่กับเฟส 0) |

---

## 10. ขั้นตอนต่อไป (ลำดับแนะนำ)

ทำตามลำดับนี้จะลดงานย้อนกลับและให้ Flutter แก้ได้ตรงจุดหลังสัญญา API ล็อก

| ลำดับ | ขั้นตอน | ผลลัพธ์ / หมายเหตุ |
|--------|----------|---------------------|
| **1** | เปิดใช้ **`docs/MOBILE_API_CONTRACT.md`** แล้วเติมตาราง **API เก่า → Laravel** (method, path, auth, body JSON) อย่างน้อยกลุ่มวิกฤติ: `auth/login`, `auth/me` หรือเทียบ `getUserLogin`, `getdatetime`, `mobiletransection/hos` & `fac` | ได้สเปคเดียวกันทั้ง backend และ mobile |
| **2** | เติมตาราง **เอกสารแทน eqmPDF** ในไฟล์เดียวกัน (หรือแท็บย่อย): แต่ละ `doc` / receipt → route/controller Laravel + รูปแบบส่ง (PDF binary / signed URL) | ไม่เหลือช่องว่างระหว่างลายเซ็นกับการพิมพ์ |
| **3** | ล็อก **รูปแบบ auth** (แนะนำ Sanctum) และ **`appver`** ใน contract — อัปเดต `AuthController` / middleware ให้สอดคล้อง | แอปรู้ว่าส่ง header อะไร และ backend คืน field อะไร |
| **4** | บน Laravel: สร้าง **route stub หรือ controller เปล่า** ตาม path ที่ล็อกใน contract (คืน 501 หรือ JSON placeholder) เพื่อให้ mobile ยิงทดสอบ URL ได้ | ตรวจ CORS + `APP_URL` ก่อนลงรายละเอียด business logic |
| **5** | เช็ค **`.env`** ต่อสภาพแวดล้อม (`APP_URL`) และทดสอบจาก Postman/Insomnia ครบแถวที่ล็อกในข้อ 1 | ยืนยันไม่ต้องใช้ Z.com / `LocalwwwAPI` |
| **6** | เมื่อ contract แถววิกฤติครบ: เริ่ม **เฟส 1 Flutter** — แยก `ApiClient`, base URL จาก config, ลบ `useHostFromZCom` / `getwwwAPI`, เปลี่ยนการเรียกเป็น path ใหม่ | แก้ `services.dart` เป็นทีละก้อน |
| **7** | implement logic จริงใน Laravel ทีละ endpoint + แก้ Flutter ให้ตรง JSON ใหม่ | ทำเป็นชุดเล็ก (เช่น login → home → list HOS) แล้ว merge |
| **8** | ฟีเจอร์เอกสาร: implement **Laravel PDF/HTML** ตามตารางข้อ 2 แล้วเปลี่ยน `signature`, `documents`, `printpos` ให้เรียก URL ใหม่ | ปิดการใช้ `hostA5` / `eqmPDF` ทั้งโปรเจกต์ |
| **9** | endpoint ที่เหลือในตาราง section 3 ของแผนหลัก + **ทดสอบ E2E** บนอุปกรณ์จริง | ปิดเฟส 2–3 ตามแผนเดิม |

เมื่อเสร็จข้อ 1–5 ถือว่า **เฟส 0 ปิดงานเอกสาร/โครงสร้าง** พร้อมเข้าเฟส 1 โค้ดได้

---

## UX / E2E เทียบ `mobile_app/old_version` (อัตโนมัติ + แนวทางบนเครื่อง)

**อัตโนมัติ (รันใน CI / โดยไม่ต้องมี backend):**

- `cd mobile_app; flutter test test/widget_test.dart test/home_menu_parity_test.dart`  
  - **Login:** มีปุ่ม/ข้อความ `เข้าสู่ระบบ`  
  - **หน้าแรก (`MyHome`):** ข้อความเมนูหลักตรงกับ `old_version/home/home1.dart` (รายการ รพ. / โรงงานเผา / เช็คอิน / ร้องขอเปลี่ยนถัง / น้ำหนักครั้งแรก / ออกจากระบบ) และมีบล็อกสถิติ (`สรุปรายการตามวันที่เอกสาร`) ที่เวอร์ชันเก่าไม่มี — ใช้เป็น regression guard  
- **รัน integration smoke บนอุปกรณ์:** `flutter test integration_test/app_boot_test.dart -d <device_id>` (ต้องมี emulator หรือ USB device)

**โค้ดที่เกี่ยวข้อง:** `test/home_menu_parity_test.dart`, `integration_test/app_boot_test.dart` — หน้าแรกใช้ `Timer` ที่ยกเลิกใน `dispose` ของ `lib/home/home1.dart` เพื่อไม่ให้ widget test ค้าง pending timer

**เช็คด้วยมือ (ยังแนะนำหลัง login จริง):** เปิดคู่ `old_version` กับแอปใหม่ แล้วเดิน flow รพ. → รายการ → สแกน / ลายเซ็น / เอกสาร A5 / ใบเสร็จ ตามสิทธิ์ผู้ใช้

---

## 11. อัปเกรด Flutter / Dart (สถานะล่าสุด)

**เป้าหมาย:** ใช้ Flutter 3.38 / Dart 3.10 (stable บนเครื่องพัฒนา) และแพ็กเกจที่ยังดูแลอยู่

**สิ่งที่ทำแล้วใน `mobile_app/`**

- ย้ายโค้ด Dart ทั้งหมดเข้า **`lib/`** ตามมาตรฐาน Flutter (entry: `lib/main.dart`)
- อัปเดต **`pubspec.yaml`**: `sdk: ^3.9.0`, `http`, `intl`, `shared_preferences`, `geolocator`, `geocoding`, `mobile_scanner`, `another_flushbar`, `printing`/`pdf`, `image_picker`/`image_cropper`, `signature`, ฯลฯ  
- **`dependency_overrides: platform: ^3.1.4`** — หลีกเลี่ยง transitive `platform` 3.0.0 ที่ไม่รองรับ Dart 3 (`packageRoot` ถูกลบ)  
- **พิมพ์ Bluetooth POS (`esc_pos_bluetooth`)** — ถอดออกชั่วคราวเพราะชนกับ `signature` / `image` ^4; หน้าใน `lib/printpos/` เป็น stub จนกว่าจะเลือกสแต็กพิมพ์ที่เข้ากันได้
- **`analysis_options.yaml`** + `flutter_lints` (ยกเว้น `old_version/**` จากการวิเคราะห์)
- **`lib/utils/progress_dialog_compat.dart`** — แทน `progress_dialog`
- **`lib/utils/material_legacy.dart`** — shim `RaisedButton` / `OutlineButton` (ลบออกจาก Material 3)
- **`lib/utils/qr_scan.dart`** — สแกนด้วย `mobile_scanner` แทน `barcode_scan`
- **`lib/utils/geolocate.services.dart`** — ใช้ `geocoding` + API `Geolocator` รุ่นใหม่, `Placemark` แทน `geocoder`
- **`lib/config/api_config.dart`** — root URL Laravel (`API_BASE_URL` / ค่าเริ่มต้น `http://tesgroup.local/`)
- **`lib/login/login.dart`** — UX หน้า login (Material 3, ฟอร์ม, ข้อความผิดพลาดชัดเจน), ล็อกอินไปที่ `api/auth/login` โดยไม่พึ่ง Z.com
- ปรับโมดูล **`change/`** + **`checkin/scan.dart`** ให้เข้ากับ null safety / QR ใหม่ (เป็นตัวอย่างรูปแบบการย้ายโมดูลอื่น)
- รัน **`flutter create . --platforms=android,ios`** เพื่อสร้างโฟลเดอร์แพลตฟอร์มถ้ายังไม่มี (ถ้าต้องการรันบน Windows desktop หรือ web ให้เพิ่ม `windows` / `web` ในคำสั่งเดียวกัน หรือรันแยกตามตารางด้านล่าง)

**งานที่เหลือ (จำนวน issue จาก `flutter analyze` ยังมาก — ย้ายทีละโมดูล)**

- แก้ **`barcode_scan`** ที่เหลือใน: `hospitals.controller`, `checkinprepare`, `firstweight`, `empscan`, `reqchangepos`, `hosptransection`, `damage`, `manual` (ทำแบบเดียวกับ `change` / `checkin/scan`)
- ปรับ **null safety** ทั่วโปรเจกต์: `Key?` / `required`, `List<T>()` → `<T>[]`, ฟิลด์ `late` / nullable, ลบ `new` ที่เหลือ
- ตรวจ **`signature`**, **`printing`**, **`image_cropper`** กับ API เวอร์ชันใหม่ของแพ็กเกจ; คืนฟีเจอร์พิมพ์ POS เมื่อมีแพ็กเกจที่เข้ากับ `image` ^4  
- รัน **`dart run flutter_launcher_icons`** (หรือ `flutter pub run flutter_launcher_icons` บน Flutter รุ่นเก่า) หลัง build ปกติได้แล้ว

### คำสั่งรันและตรวจสอบ (โดยเฉพาะบนเครื่อง Windows)

โฟลเดอร์โปรเจกต์แอปคือ **`mobile_app/`** (entry มาตรฐาน: `lib/main.dart`)  
บน PowerShell ใช้ `;` คั่นคำสั่ง ไม่ใช้ `&&` ถ้าเป็น PS เวอร์เก่า

| จุดประสงค์ | คำสั่ง (รันจาก repo หรือใช้ path เต็มไปที่ `mobile_app`) |
|------------|--------------------------------------------------------|
| ดึงแพ็กเกจ + วิเคราะห์โค้ด | `cd mobile_app; flutter pub get; flutter analyze` |
| **Widget / UX parity tests** (login + เมนูหน้าแรกเทียบ legacy) | `cd mobile_app; flutter test test/widget_test.dart test/home_menu_parity_test.dart` |
| **Build APK (Android)** — ยืนยันว่า compile ผ่าน | `cd mobile_app; flutter build apk --debug` → ไฟล์ `mobile_app\build\app\outputs\flutter-apk\app-debug.apk` |
| **รันบน Android emulator / เครื่อง USB** (ถ้ามี device) | `cd mobile_app; flutter devices` แล้ว `flutter run` (หรือระบุ `-d <device_id>`) |
| **รันเป็นแอปบน Windows (Desktop)** — โปรเจกต์นี้ยังไม่มีโฟลเดอร์ `windows/` ต้องสร้างครั้งเดียว | `cd mobile_app; flutter create . --platforms=windows` จากนั้น `flutter run -d windows` |
| **รันบน Chrome (Web)** — ถ้าต้องการ smoke test แบบไม่ต้องมี emulator | `cd mobile_app; flutter create . --platforms=web` จากนั้น `flutter run -d chrome` (ฟีเจอร์ที่พึ่ง Bluetooth/camera อาจไม่ครบบน web) |

**Base URL ของ Laravel ที่แอปเรียก:** ตั้งใน `lib/config/api_config.dart` (ค่าเริ่มต้น `http://tesgroup.local/` ต้องลงท้ายด้วย `/`) หรือ override ตอนรัน เช่น  
`flutter run -d chrome --dart-define=API_BASE_URL=http://10.0.2.2/` (Android emulator ชี้มาที่เครื่อง host)

**หมายเหตุ:** ถ้ายังไม่ได้เปิดใช้ desktop ให้รัน `flutter config --enable-windows-desktop` ครั้งหนึ่งบนเครื่องพัฒนา (ต้องมี Visual Studio workload สำหรับ desktop C++ ตามที่ Flutter แจ้ง)
