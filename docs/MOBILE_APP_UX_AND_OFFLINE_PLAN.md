# แผน UX/UI และโหมดออฟไลน์ — Mobile App (`mobile_app`)

เอกสารนี้เป็นชั้นวางแผน **ถัดจาก** การยกเครื่องให้รันได้บน Flutter/Dart รุ่นใหม่และเชื่อม API Laravel (ดูรายละเอียด API / endpoint ที่ [`MOBILE_APP_API_MIGRATION_PLAN.md`](./MOBILE_APP_API_MIGRATION_PLAN.md))

**บริบทปัจจุบัน**

| รายการ | ค่า / หมายเหตุ |
|--------|----------------|
| เครื่องพัฒนา | Windows |
| แอป | `mobile_app/` — Dart/Flutter รุ่นใหม่ (ตาม `pubspec.yaml`) |
| Backend | Laravel ใน repo เดียวกัน |
| URL ทดสอบ local | `tesgroup.local` (กำหนด base URL / `APP_URL` ให้สอดคล้องกับอุปกรณ์จริง — emulator อาจใช้ `10.0.2.2` แทน hostname ของเครื่อง) |

---

## 1. เป้าหมายรวม

1. **ใช้งานได้จริง** — ฟังก์ชันหลักครบตามสัญญา API กับ Laravel บน `tesgroup.local` / staging / production  
2. **เร็วที่ผู้ใช้รู้สึกได้** — cache-first, ไม่บังจอด้วย loading เต็มจอ, API/SQL เบา (รายละเอียด [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md))  
3. **UX/UI ดีขึ้นแบบค่อยเป็นค่อยไป** — ไม่พลิก workflow ที่ผู้ใช้คุ้นเคย  
4. **ออกแบบรองรับออฟไลน์** — เมื่อไม่มีเครือข่ายหรือ server ไม่ตอบ แอปยังทำงานในขอบเขตที่กำหนดได้ และ **sync กลับ** เมื่อออนไลน์ได้โดยไม่ทำให้ข้อมูลเสียหายหรือซ้ำซ้อนโดยไม่ตั้งใจ  

---

## 2. กลยุทธ์ UX/UI (ปรับปรุงโดยไม่กระทบผู้ใช้ปลายทางมากเกินไป)

### 2.1 หลักการ

- **คงลำดับขั้นตอนเดิม** — หน้าเดิม → ปุ่มเดิม → คำศัพท์เดิม (ยกเว้นมีเหตุผลชัดเจน เช่น accessibility)  
- **เปลี่ยน “ใต้ฝา” ก่อน** — base URL, error handling, loading, ความเสถียร ก่อนปรับ layout ใหญ่  
- **ปรับทีละจุดที่วัดผลได้** — ตัวอย่าง: ขนาดตัวอักษร, contrast, ระยะแตะ, ข้อความ error เป็นภาษาเดียวกับที่พนักงานเข้าใจ  
- **หลีกเลี่ยงการย้ายเมนู/ฟังก์ชัน** โดยไม่มี migration ใน UI (เช่น banner “ปุ่มย้ายมาตรงนี้แล้ว” ช่วงสั้น ๆ ถ้าจำเป็น)  

### 2.2 ขอบเขตที่แนะนำ (เฟสแรก)

| ลำดับ | รายการ | หมายเหตุ |
|--------|--------|----------|
| A | สถานะโหลด / ข้อความ error จาก API | ไม่เปลี่ยนปุ่ม แค่ให้รู้ว่า “รอ / ล้มเหลว / ลองใหม่” |
| B | สีและ spacing ตามธีมเดียว (Material 3) | ใช้ `ThemeData` / `ColorScheme` กลาง ไม่เปลี่ยน flow |
| C | ปุ่มหลักใหญ่ขึ้นเล็กน้อย + พื้นที่แตะ (touch target) | ลด mis-tap สำหรับผู้ใช้ที่ไม่ถนัดเทคโนโลยี |
| D | หน้าจอสำคัญทีละโมดูล | เช่น login → home → รายการธุรกรรม — หลัง API นิ่งแล้วค่อยขยาย |

### 2.3 อ้างอิงเอกสารอื่นใน repo

- ฝั่งเว็บ/CMS มี [`UI_IMPLEMENTATION_GUIDE.md`](./UI_IMPLEMENTATION_GUIDE.md) / [`UI_STANDARD.md`](./UI_STANDARD.md) — ใช้เป็น **แนวทางสีและภาษากลาง** ได้ แต่ **ไม่บังคับ** layout เดียวกับ Blade; มือถือแยกชุด component ที่อ่านง่ายบนจอเล็ก  

---

## 3. โหมดออฟไลน์ — ออกแบบรัดกุม

### 3.1 นิยามที่ต้องตกลงร่วมกับธุรกิจ

- **ออฟไลน์ = “ทำงานต่อในขอบเขตที่อนุญาต”** ไม่ใช่ทุก API ต้องใช้ได้เหมือนออนไลน์  
- แยกฟีเจอร์เป็น:
  - **ออนไลน์เท่านั้น** — ตัวอย่าง: login ครั้งแรก (หรือ refresh token), ดึงรายการ master ล่าสุด, รายงานที่ต้องสร้างบน server ทันที  
  - **ออฟไลน์ได้ (อ่าน)** — แสดงข้อมูลที่ cache ไว้ล่าสุด (รายการค้าง, โปรไฟล์, QR ที่บันทึกไว้)  
  - **ออฟไลน์ได้ (เขียน)** — บันทึก “ความตั้งใจ” ของผู้ใช้เป็น **คิว** แล้วส่งเมื่อออนไลน์  

### 3.2 แนวทางสถาปัตยกรรม (แนะนำ)

| ชั้น | บทบาท |
|------|--------|
| **Connectivity** | ตรวจว่ามี network + server ตอบ (optional ping `/api/health` หรือ endpoint เบา) |
| **ApiClient** | ทุกคำขอผ่านชั้นเดียว — ถ้าออฟไลน์หรือ timeout ให้สาขาไป **Outbox** แทนการ fail เงียบ ๆ |
| **Outbox (คิวงาน)** | เก็บ: `id` ภายในเครื่อง, `endpoint`, `method`, `body` (หรือ hash), `created_at`, `status` (pending/syncing/done/failed), `retry_count`, `server_id` หลัง sync |
| **Local store** | แนะนำ **SQLite** (`sqflite` หรือ `drift`) สำหรับ outbox + entity ที่ต้อง query; `SharedPreferences` สำหรับ flag/token เท่านั้น |
| **Sync engine** | เมื่อออนไลน์: ส่งคิวตามลำดับ (หรือตาม priority), รองรับ **idempotency key** ฝั่ง Laravel เพื่อกันซ้ำ |

### 3.3 สัญญากับ Laravel (ต้องออกแบบใน contract)

- ทุก mutation ที่รับจาก outbox ควรรองรับ **client-generated id** หรือ **Idempotency-Key** header  
- Response ชัดเจน: `200` + body เดิมเมื่อซ้ำ (ไม่สร้างแถวใหม่), หรือ `409` พร้อมข้อมูลให้ client แก้  
- Endpoint สรุปสถานะ sync (ถ้าต้องการ): เช่น `POST /api/mobile/sync/ack` — ไม่บังคับในขั้นแรกถ้าใช้แค่ idempotency ต่อคำขอ  

### 3.4 UX ขณะออฟไลน์ (สำคัญกับผู้ใช้ไม่ถนัดเทคโนโลยี)

- **แถบสถานะชัดเดียวกันทั้งแอป** — เช่น “ไม่มีอินเทอร์เน็ต — บันทึกชั่วคราวในเครื่อง” / “กำลังส่งข้อมูล…”  
- **ไม่ซ่อนว่าข้อมูลยังไม่ถึง server** — หลังกดบันทึก แสดง “รอส่ง” พร้อมไอคอน ไม่ใช่แค่ “สำเร็จ” เหมือนออนไลน์  
- **หน้า “รายการรอส่ง”** (optional แต่แนะนำ) — ให้หัวหน้างาน/ผู้ใช้เห็นคิวที่ค้างและกด “ลองส่งอีกครั้ง”  
- **เมื่อ sync สำเร็จ** — แจ้งสั้น ๆ (toast/snackbar) ไม่บังคับ dialog ทุกครั้ง  

### 3.5 จากเดิม “ทำรายการฉุกเฉิน” → แนวทางใหม่

| เดิม (แนวคิด) | ปรับเป็น |
|----------------|----------|
| โหมดฉุกเฉินแยกต่างหาก | **โหมดเดียว** ที่เข้าใจได้: “ทำงานได้ — บางอย่างส่งทีหลัง” |
| ผู้ใช้ต้องจำว่าเมื่อไหร่เป็น emergency | UI บอกสถานะอัตโนมัติจาก connectivity + คิว |
| ข้อมูลอาจไม่ sync | Outbox + idempotency + หน้า “รอส่ง” ลดความเสี่ยงหาย/ซ้ำ |

ถ้าธุรกิจยังต้องการคำว่า **“ฉุกเฉิน”** ในเมนู — ใช้เป็น **ป้ายกำกับธุรกรรมประเภทหนึ่ง** (business meaning) ไม่ใช่ชื่อ technical mode ของแอป  

### 3.6 ความเสี่ยงและข้อจำกัด

- **Bluetooth / พิมพ์ / ลายเซ็น** — บางส่วนทำงานในเครื่องได้ แต่การ “ยืนยันบน server” ยังต้อง sync  
- **ความขัดแย้ง** — สองเครื่องแก้ข้อมูลเดียวกันออฟไลน์ — ต้องมีนโยบาย: server wins, หรือแจ้งให้ผู้ใช้เลือก (ระบุใน contract ทีหลัง)  
- **ความปลอดภัย** — token หมดอายุขณะออฟไลน์ — ต้อง refresh เมื่อกลับมา หรือบังคับ login ใหม่ถ้า refresh ไม่ได้  

---

## 4. แผนงานแบ่งเฟส (สรุป)

| เฟส | เนื้อหา | ผลลัพธ์ที่วัดได้ |
|------|---------|-------------------|
| **0** | ล็อก base URL (`tesgroup.local` / env), health check, error message กลาง | ทดสอบ API ครบ flow หลักบนออนไลน์ |
| **1** | แยก `ApiClient` + interceptor + รูปแบบ error จาก Laravel | โค้ดพร้อมเสียบ outbox |
| **2** | Outbox + SQLite + sync แบบ FIFO + idempotency บน API ที่เลือก (1–2 endpoint ก่อน) — **ทำแล้ว (departure/check-in/check-out)** | ปิด Wi‑Fi แล้วบันทึกค้าง → เปิดแล้วส่งสำเร็จ |
| **3** | ขยาย endpoint ที่รองรับออฟไลน์ + หน้า “รอส่ง” | ครอบคลุมธุรกรรมหลักตามธุรกิจ |
| **4** | UX ปรับทีละจุด (§2.2) หลัง flow นิ่ง | ลด mis-tap / อ่าน error ง่ายขึ้น |

---

## 5. รายการตัดสินใจที่ต้องทำกับธุรกิจ / backend (checklist)

**อัปเดต ก.ค. 2026** — ล็อกแล้วตาม [`PLAN_OFFLINE_EMERGENCY_TRANSACTION.md`](./PLAN_OFFLINE_EMERGENCY_TRANSACTION.md) (พร้อมเริ่ม implement เฟส 1)

- [x] ฟีเจอร์ใดบ้างที่ **ห้าม** ออฟไลน์ (ต้องมีเน็ต) — login ครั้งแรก, สร้าง PIN, ลูกค้ายืนยัน portal, สลิปที่ต้องมี `transaction_id` จริง
- [x] ฟีเจอร์ใดที่ **ต้อง** ออฟไลน์ได้ (ลำดับความสำคัญ) — เลือก รพ./รถ, สแกน/ชั่ง, ถุง, รูป, ลายเซ็น TES; ลำดับ sync ใน PLAN §6
- [x] ระยะเวลาเก็บคิว outbox สูงสุด / จำนวน retry — 14 วัน / retry 5 ครั้ง (สอดคล้อง outbox ปัจจุบัน)
- [x] นโยบาย conflict เมื่อข้อมูลเปลี่ยนบน server ระหว่างออฟไลน์ — server wins สำหรับ master; `client_txn_id` กันซ้ำ; 409 แจ้งพนักงาน
- [x] คำว่า “ฉุกเฉิน” ใน UI — **เก็บเป็นชื่อธุรกรรม** (`is_emergency_origin`); technical mode เดียว (connectivity + outbox)  

---

## 6. เอกสารที่ควรอัปเดตตามความคืบหน้า

- [`MOBILE_APP_API_MIGRATION_PLAN.md`](./MOBILE_APP_API_MIGRATION_PLAN.md) — ตาราง endpoint + contract idempotency  
- [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) — §2.2 offline/emergency sync  
- [`PLAN_OFFLINE_EMERGENCY_TRANSACTION.md`](./PLAN_OFFLINE_EMERGENCY_TRANSACTION.md) — แผนหลัก offline emergency  
- [`PORTAL_OFFLINE_UX.md`](./PORTAL_OFFLINE_UX.md) — UX ลูกค้า portal  
- [`uat/OFFLINE_EMERGENCY_UAT.md`](./uat/OFFLINE_EMERGENCY_UAT.md) — UAT และ Definition of Done  

เมื่อล็อก checklist ข้อ 5 แล้ว แนะนำให้แตกงาน implement เป็น issue/PR ย่อยตามเฟสในตาราง §4 และ [`PLAN_OFFLINE_EMERGENCY_TRANSACTION.md`](./PLAN_OFFLINE_EMERGENCY_TRANSACTION.md) §15

---

## 7. Backlog UX shell — ถ่ายถัง / กล้อง (`damage/captuebins`)

**สถานะ (พ.ค. 2026):** ยังไม่ดึง `capture.page.dart` / `opencamera.page.dart` เข้า shell ธีมเดียวกับ home

**เหตุผล:** ไฟล์เหล่านี้ยังผูก API/widget แบบเก่าและแพ็กเกจกล้อง — การแค่เปลี่ยนเป็น `TesScreenScaffold` อย่างเดียวมักไม่พอและทำให้ `dart analyze` แตก; ควรทำ **ครั้งเดียว** คู่กับ null-safety เต็มรูปแบบ + อัปเดต `image_picker` (และ path รูปถ้ามี) แล้วค่อยปรับ spacing/ปุ่มตาม §2.2

**อ้างอิงซ้ำ:** ตาราง backlog ฉบับเต็มอยู่ใน [`MOBILE_APP_API_MIGRATION_PLAN.md`](./MOBILE_APP_API_MIGRATION_PLAN.md#backlog--damage-capture--camera) — แก้ครั้งใดให้อัปเดตทั้งสองเอกสารให้สอดคล้องกัน

**Phase 3 (พ.ค. 2026):** หน้า signature / documents / printpos / map placeholder — ดูรายละเอียด one-liner ในแผน API (`MOBILE_APP_API_MIGRATION_PLAN.md` ส่วน Backlog ด้านล่างตาราง damage)
