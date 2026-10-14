# Baseline ประสิทธิภาพแอปมือถือ (WTMS Mobile)

เอกสารนี้เป็น **ตารางอ้างอิงก่อน/หลัง** การปรับประสิทธิภาพและรีวิวโค้ด  
ใช้คู่กับ [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) (เป้า KPI) และ [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) (ลำดับงาน)

**สถานะ:** รอบ baseline แรก — *ยังไม่กรอกตัวเลข KPI* (ต้องวัดมือบนอุปกรณ์)  
**Refactor Phase 2–5 (โค้ด):** เสร็จ 2026-06-03 — hot path + legacy split รวม `printdetail`; `flutter test` 23 ผ่าน  
**อัปเดตล่าสุด:** 2026-06-03

---

## 1. วัตถุประสงค์

| รายการ | รายละเอียด |
|--------|------------|
| ทำไมต้องมี | รู้ว่า “ช้า” อยู่ที่หน้า/API ไหน — ไม่เดา |
| เมื่อไหร่วัดใหม่ | ก่อน/หลัง PR ใหญ่, หลัง deploy staging, ทุก 2–4 สัปดาห์ระหว่างรีวิว |
| ใครกรอก | คนทดสอบ (dev/QA) + บันทึก environment ให้ครบ |

**Checklist งาน:** P0.3 ใน [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md)

---

## 2. สภาพแวดล้อมการวัด (กรอกทุกรอบ)

คัดลอกบล็อกนี้แล้วเติมค่าก่อนวัดแต่ละรอบ:

```text
รอบวัด:        baseline-001  (หรือ after-hosptransection-2026-06-10)
วันที่:         YYYY-MM-DD
ผู้วัด:         ชื่อ
อุปกรณ์:        เช่น Samsung A52 / Pixel 6 emulator
OS:             Android 14 / iOS 17
เครือข่าย:      Wi‑Fi ออฟฟิศ / 4G / เน็ตมือถือ hotspot
Backend URL:    https://staging.wtms.thaien.co.th/  (หรือ local 10.0.2.2)
Build แอป:      debug / profile / release
เวอร์ชันแอป:   จาก Services.appVersion / pubspec
เวอร์ชัน API:   จาก response appver (ถ้ามี)
บัญชีทดสอบ:    uname / role (พนักงานขับรถ / super user)
หมายเหตุ:       cold start หรือ warm, cache ล้างหรือไม่
```

### 2.1 ล้าง cache ก่อนวัด “ครั้งที่ 1”

| ประเภท | วิธี |
|--------|------|
| แอป (รายการ hos/fac/stats) | ล็อกเอาท์ → ล็อกอินใหม่ หรือ Settings ล้างข้อมูลแอป (ถ้ามี) |
| SQLite cache | ลบแอปแล้วติดตั้งใหม่ **หรือ** debug: ล้าง `wtms_mobile_cache.db` |
| รอบ “ครั้งที่ 2” | **ไม่ล้าง** — เปิดหน้าเดิมอีกครั้งหลัง back 1 ครั้ง |

---

## 3. วิธีวัด (เลือกอย่างน้อย 1 วิธี)

### 3.1 วัดด้วยมือ (แนะนำเริ่มต้น)

ใช้นาฬิกา / stopwatch จากเหตุการณ์นี้:

| เหตุการณ์ | เริ่มจับเวลา | หยุดจับเวลา |
|-----------|--------------|-------------|
| เปิดหน้ารายการ | กดเมนู / ปุ่มเข้าหน้า | เห็น **รายการแรกหรือข้อความว่าง/error** (ไม่นับแถบโหลดเล็ก ๆ ด้านล่าง) |
| สถิติหน้า hub | กดเข้า “รวมรายการเก็บขน” | เห็น **ตัวเลขครบ 6 กล่อง** (หรือ spinner หาย) |
| Login | กด Login | ถึง **หน้า Home** พร้อมเมนู |
| Mutation | กดปุ่มบันทึก | ปุ่ม **disabled / snackbar / ข้อความ** ปรากฏ |

บันทึกเป็น **วินาที (ทศนิยม 1 ตำแหน่ง)** เช่น `1.2s`, `0.4s`

### 3.2 Flutter DevTools (ละเอียดขึ้น)

1. รัน `flutter run --profile -d <device>`
2. เปิด DevTools → **Performance** timeline
3. ทำ action ซ้ำ 3 ครั้ง → เอา **ค่ากลาง** ของ frame ที่ list วาดเสร็จ

### 3.3 ขนาด API (ฝั่ง client หรือ proxy)

| Endpoint | วิธีดูขนาด |
|----------|------------|
| `POST api/mobiletransection/hos` | log body length ใน debug / Charles / Laravel log |
| `POST api/mobiletransection/fac` | เหมือน hos |
| Login / master | หลังแยก master แล้ว login ควร < 100KB |
| `GET api/gethomecollectionstats` | แยกจาก hos ถ้ายังเรียก |

บันทึกเป็น **KB** (ปัดเป็นจำนวนเต็ม)

---

## 4. เป้า KPI (อ้างอิง)

จาก [`MOBILE_PERFORMANCE_POLICY.md` §6](./MOBILE_PERFORMANCE_POLICY.md):

| เมตริก | เป้า |
|--------|------|
| เปิดหน้ารายการ (มี cache) | ≤ **500ms** ถึงรายการแรก |
| เปิดหน้ารายการ (ไม่มี cache) | ≤ **3s** ถึงรายการหรือ error ชัด |
| กด mutation | ≤ **100ms** มี feedback |
| Response `hos` typical | < **200KB** |
| Login response | < **100KB** (หลังแยก master) |
| API `hos` server p95 | < **800ms** |

คอลัมน์ **ผ่านเป้า?** ใน §5–§7: ใส่ ✅ / ❌ / ⚠️ (ใกล้เป้า)

---

## 5. ตารางหลัก — Perceived speed (UI)

กรอก **รอบ baseline-001** ก่อน แล้วเพิ่มคอลัมน์รอบถัดไปเมื่อ refactor เสร็จ

### 5.1 Flow หลักภาคสนาม

| # | หน้า / action | ครั้งที่ 1 (ไม่มี cache) | ครั้งที่ 2 (มี cache) | Loading เต็มจอ? | ผ่านเป้า? | หมายเหตุ |
|---|---------------|---------------------------|------------------------|-----------------|-----------|----------|
| 1 | Cold start → หน้า Login | | | | | |
| 2 | Login → Home (`home1`) | | | | | |
| 3 | Home → รวมรายการเก็บขน (hub) | | | | | |
| 4 | Hub — ตัวเลข stats 6 กล่องพร้อม | | | | | แยกจากแถว 3 ได้ |
| 5 | Hub — รายการแรกใน list | | | | | |
| 6 | กดการ์ด → รายละเอียด / เช็คอิน (`hosptransection`) | | | | | |
| 7 | Home → รายการโรงงาน (`fac`) | | | | | |
| 8 | Pull-to-refresh บน hub | | | | | ต้องจบ ไม่หมุนค้าง |

### 5.2 Flow รอง (ทำเมื่อถึง Phase 2 โมดูลนั้น)

| # | หน้า / action | ครั้งที่ 1 | ครั้งที่ 2 | Loading เต็มจอ? | หมายเหตุ |
|---|---------------|------------|------------|-----------------|----------|
| 9 | สแกนถัง (`empscan`) | | | | |
| 10 | เตรียมเช็คอิน (`checkinprepare`) | | | | |
| 11 | น้ำหนักรอบแรก (`firstweight`) | | | | |
| 12 | เอกสาร/รูป (`documents`) | | | | |

---

## 6. ตาราง API / Network

| Endpoint | Method | ขนาด body (KB) | เวลา client รอ (ms) | เวลา server (ms)* | cache/SWR? | หมายเหตุ |
|----------|--------|----------------|---------------------|-------------------|------------|----------|
| `api/mobiletransection/hos` | POST | | | | ใช่/ไม่ | page=1 |
| `api/mobiletransection/fac` | POST | | | | | |
| `api/gethomecollectionstats` | GET | | | | | ถ้ายังเรียก |
| `api/auth/login` | POST | | | | | หลังแยก master |
| `api/mobile/sync/master-data` | GET | | | | | background |
| `api/mobile/sync/qr` | POST | | | | incremental | |

\* เวลา server จาก Laravel log / Telescope / `APP_DEBUG` timing ถ้ามี

---

## 7. ตาราง UX / คุณภาพโค้ด (checklist เร็ว)

กรอก ✅ / ❌ ต่อรอบวัด:

| รายการ | Hub hos | fac | hosptransection | home | login |
|--------|---------|-----|-----------------|------|-------|
| `showLoading = false` สำหรับ read list | | | | | |
| ไม่ `await` GPS ก่อน read API | | | | | |
| แสดง cache ก่อน network (SWR) | | | | | |
| มี `อัปเดตล่าสุด` หรือสถานะโหลดเล็ก | | | | | |
| ออกจากหน้าระหว่างโหลดไม่ค้าง dialog | | | | | |
| Mutation feedback < 100ms | | | | | |

---

## 8. บันทึกรอบวัด (ประวัติ)

เพิ่มแถวด้านล่างทุกครั้งที่วัดชุดใหม่:

| รอบ ID | วันที่ | สรุป 1 บรรทัด | ลิงก์ PR / commit |
|--------|--------|---------------|------------------|
| `baseline-001` | | ก่อนรีวิว hosptransection + showLoading | |
| | | | |

---

## 9. ตัวอย่างการกรอก (ตัวอย่างเท่านั้น — ไม่ใช่ค่าจริง)

| หน้า | ครั้งที่ 1 | ครั้งที่ 2 | หมายเหตุ |
|------|------------|------------|----------|
| Hub hos | 2.8s | 0.5s | ครั้งที่ 2 ผ่านเป้า cache |
| hosptransection | 1.5s | 1.4s | ยังไม่มี cache — ต้องแก้ |

---

## 10. ขั้นตอนถัดไปหลังกรอก baseline-001

1. อัปเดต §10 ใน [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) ว่า P0 ทำแล้ว  
2. ติ๊ก P0.3 ใน [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md)  
3. เริ่ม Quick win ตามแผน: `hosptransection` + `showLoading` (ดู [`MOBILE_CODE_REVIEW_PLAN.md` §6](./MOBILE_CODE_REVIEW_PLAN.md))  
4. วัดรอบ `after-*` แล้วเปรียบเทียบคอลัมน์ §5–§6

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) | นโยบาย + KPI |
| [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) | ลำดับ refactor |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | endpoint |
| [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) | P0.3 checkbox |

---

*กรอกตัวเลขจริงใน repo นี้ — อย่า commit รหัสผ่านหรือ token ในคอลัมน์ “บัญชีทดสอบ”*
