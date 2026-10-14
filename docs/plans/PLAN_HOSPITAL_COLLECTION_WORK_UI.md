# แผนพัฒนา — หน้างานเก็บขนที่โรงพยาบาล (ชั่งน้ำหนัก / UX)

**อัปเดต:** ก.ค. 2026  
**สถานะ:** implement ครบ 3 Phase แล้ว  
**เป้าหมาย:** ลดขั้นตอนในแอป ให้พนักงานหน้างานชั่งน้ำหนักได้เร็ว ไม่สแกนซ้ำสิ่งที่สแกนตอนเริ่มงานแล้ว และให้ flow สอดคล้อง [`กระบวนการ_เก็บที่โรงพยาบาล.svg`](./กระบวนการ_เก็บที่โรงพยาบาล.svg)

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | ความสัมพันธ์ |
|--------|--------------|
| [`กระบวนการ_เก็บที่โรงพยาบาล.svg`](./กระบวนการ_เก็บที่โรงพยาบาล.svg) | Flow ใหม่ขั้น 1–8 (เดินทาง → เช็คอิน → นำถังลง → ชั่ง → รูป → PIN → อุปกรณ์ขึ้นรถ → เช็คเอาท์) |
| [`MOBILE_HOSPITAL_CARD_ACTIONS.md`](./MOBILE_HOSPITAL_CARD_ACTIONS.md) | ปุ่มบนการ์ดรายการ (นำถังลง / เก็บขน / เช็คเอาท์) |
| [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) | สถานะภาคสนาม / timestamp บน transaction |
| [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md) | หลักการ UX มือถือโดยรวม |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | Endpoint มือถือ |
| [`uat/MOBILE_FULL_LOOP_UAT.md`](./uat/MOBILE_FULL_LOOP_UAT.md) | UAT วนครบวงจร |

---

## สรุปปัญหา (As-Is)

### หน้า「ทำรายการเก็บขน」(`EmpScan`)

| อาการ | สาเหตุทางเทคนิค |
|--------|------------------|
| ทะเบียนรถ / คนขับ / พนักงานเก็บขน แสดง **(0)** | UI นับจาก `tb_transaction_emp` ผ่าน `api/transectionemp/get` — ยังไม่มีแถวจนกว่าจะสแกนบนหน้านี้ |
| บังคับสแกน 3 อย่างก่อนกดปุ่มเขียว | `gotoHospTransectionPage()` เช็ค `countCAR/DRIVER/WORKER == 0` แล้ว block |
| ข้อความหัวหน้า「สแกนบัตรพนักงาน」 | สะท้อน flow แอปเก่า — ไม่ตรง flow ใหม่ที่สแกนเริ่มงานแล้ว |

ข้อมูลที่สแกนตอน **เริ่มงาน** อยู่คนละที่:

| ข้อมูล | แหล่งจริง |
|--------|-----------|
| พนักงาน / อุปกรณ์เริ่มวัน | `tb_checkin` + หน้า「เช็คอินเตรียมงาน」 |
| รถ / คนขับ / ทีมตามแผน | `tb_transaction` (`car_id`, `driver_id`) + `tb_transaction_worker` |
| สแกนซ้ำต่อรายการ | `tb_transaction_emp` (เฉพาะเมื่อสแกนบน EmpScan) |

API `MobileTransactionEmpService::buildEnvelope()` มี `car_no`, `driver_name`, `worker1_name`… อยู่แล้ว แต่ UI **ไม่ได้แสดง** — นับเฉพาะ `data[]` จาก `tb_transaction_emp`

### Navigation ปัจจุบัน (เกินขั้น)

```
การ์ดรายการ
  → [นำถังลง]     → Change (ถูกต้อง — ขั้น 3 ใน SVG)
  → [เก็บขน]      → EmpScan (สแกนซ้ำ) → บันทึกน้ำหนัก (ชั่ง)
                      → รูป + PIN (ปุ่มล่าง ซ่อนลึก)
  → [เช็คเอาท์]   → บนการ์ด (เงื่อนไขยังไม่ครบตาม confirmation ครบ)
```

### ช่องว่างกับ SVG

| ขั้น SVG | สถานะในระบบ |
|----------|-------------|
| 4 ชั่งน้ำหนัก | มี (`HospTransction`) แต่ต้องผ่าน EmpScan ก่อน |
| 5 ถ่ายรูป | มี (`CollectionPhotosPage`) |
| 6 ลูกค้า PIN | มี (`CustomerConfirmPage`) |
| 7 สแกนอุปกรณ์ขึ้นรถ | เรียก `markEquipmentOnTruck` หลัง PIN **โดยไม่สแกน QR จริง** |
| 8 เช็คเอาท์ | มีบนการ์ด — backend มี `isReadyForHospitalCheckout()` แต่ UI การ์ดยังใช้เกณฑ์ `sum_wg` / `tankhos` เป็นหลัก |

---

## เป้าหมาย (To-Be)

1. **ไม่สแกนซ้ำ** — แสดงรถ/ทีมจากเริ่มงาน + แผนรายการ โดยอัตโนมัติ
2. **ลดหน้า** — กด「เก็บขน」แล้วเข้าชั่งน้ำหนักได้ทันที
3. **เห็นลำดับงาน** — stepper บอกขั้นที่ทำแล้ว / ขั้นถัดไป
4. **ปุ่มหลักชัด** — ชั่งน้ำหนัก = action ใหญ่บนหน้างาน
5. **เช็คเอาท์เมื่อครบ** — ชั่ง + รูป + PIN + อุปกรณ์ขึ้นรถ (ตาม SVG)

### Flow เป้าหมาย (หลัง implement ครบ)

```mermaid
flowchart TD
  A[การ์ดรายการ — เช็คอินแล้ว] --> B[นำถังลง — Change]
  A --> C[เก็บขน — หน้างานชั่งน้ำหนัก]
  C --> D[ชั่งถัง QR + น้ำหนัก]
  C --> E[ถ่ายรูป]
  C --> F[ลูกค้า PIN]
  F --> G[สแกนอุปกรณ์ขึ้นรถ]
  B --> C
  D --> E
  E --> F
  G --> H[เช็คเอาท์ — การ์ด]
```

---

## แผนงาน 3 Phase

### Phase 1 — Quick win (แก้ 0/0/0 + ตัดสแกนซ้ำ)

**เป้าหมาย:** พนักงานกด「เก็บขน」แล้วชั่งได้เลย เห็นข้อมูลรถ/ทีมจริง

#### Backend

| งาน | รายละเอียด |
|-----|------------|
| Auto-fill personnel | เพิ่ม `ensurePersonnelFromShift(int $transactionId, int $actorId)` ใน `MobileTransactionEmpService` |
| แหล่งข้อมูล seed | รถ: `transaction.car_id` + สแกนรถวันนี้ (`tb_checkin` / `tb_tank_no_scan` dt_group=`car`) · คนขับ: `driver_id` · พนักงานเก็บขน: `tb_transaction_worker` |
| Idempotent | มีแถว `tb_transaction_emp` แล้วไม่ insert ซ้ำ |
| จุดเรียก | เมื่อ `GET api/transectionemp/get` หรือเมื่อเช็คอิน รพ. สำเร็จ (เลือกจุดเดียวให้ชัด) |
| Envelope เสริม (ทางเลือก) | ส่ง `personnel_ready`, `personnel_source: shift` เพื่อให้แอปไม่ต้องเดา |

#### Flutter

| งาน | ไฟล์หลัก |
|-----|----------|
| ข้าม EmpScan | `hospitals_collection_actions.dart` — `gotoEmpScanPage` → ไป `HospTransction` โดยตรง |
| ลบ gate สแกนซ้ำ | `empscan.page.dart` — ไม่ block เมื่อ count = 0 (หรือไม่ใช้หน้านี้ใน flow ปกติ) |
| แถบ read-only ทีม/รถ | หน้า `hosptransection.page.dart` หรือ wrapper ใหม่ — แสดง `car_no`, `driver_name`, จำนวนทีม |
| โหลด envelope | เรียก `api/transectionemp/get` ตอนเปิดหน้าชั่ง — ได้ personnel + น้ำหนักเดิม |

#### เกณฑ์ผ่าน Phase 1

- [ ] หลังสแกนเริ่มงาน → เข้า「เก็บขน」เห็นรถ/คนขับ/ทีม **ไม่ใช่ 0**
- [ ] ไม่ต้องสแกน QR รถ/คนขับ/ทีมซ้ำก่อนชั่ง
- [ ] กดชั่งถัง (สแกน QR) ได้ทันที
- [ ] Unit test backend: seed personnel idempotent

---

### Phase 2 — หน้างานรวม + stepper (ลดเมนู)

**เป้าหมาย:** หน้าเดียวทำงานที่ รพ. — เห็น progress ไม่ต้องกดหลายเมนู

#### UI เป้าหมาย (wireframe)

```
┌─────────────────────────────────────────┐
│ กรวินคลินิกเวชกรรม (หนองคาย)               │
│ รถ กข-1234 · คนขับ สมชาย · ทีม 2 คน        │
│ (จากการเริ่มงานวันนี้)                     │
├─────────────────────────────────────────┤
│ ✓ นำถังลง 2/2   ● ชั่ง   ○ รูป   ○ PIN    │
├─────────────────────────────────────────┤
│ ตารางถังที่ชั่งแล้ว (น้ำหนักรวม xxx กก.)    │
├─────────────────────────────────────────┤
│ [  + ชั่งถังถัดไป (สแกน QR)  ]  ← ปุ่มหลัก  │
│ [ ถ่ายรูป ]  [ ลูกค้า PIN ]               │
└─────────────────────────────────────────┘
```

#### งาน

| งาน | รายละเอียด |
|-----|------------|
| Stepper 4 ขั้น | นำถังลง → ชั่ง → รูป → PIN — ดึงจาก list API + confirmation status |
| ปุ่มชั่งหลัก | ย้ายจาก Speed Dial ซ่อน → ปุ่มใหญ่กลางจอ |
| รูป + PIN บนหน้าเดียว | ไม่ต้องกลับการ์ด — เปิด `CollectionPhotosPage` / flow PIN จากปุ่มรอง |
| Deprecate EmpScan | ซ่อนจาก flow ปกติ — เก็บ route ไว้สำหรับกรณีทีมเปลี่ยนกลางวัน (ถ้าตกลง) |
| เปลี่ยนชื่อหน้า | 「บันทึกน้ำหนักมูลฝอย」หรือ「งานที่ รพ. — ชั่งน้ำหนัก」 |

#### เกณฑ์ผ่าน Phase 2

- [ ] จากการ์ดกด「เก็บขน」เข้าหน้าเดียว ไม่ผ่าน EmpScan
- [ ] Stepper อัปเดตหลังชั่ง / อัปโหลดรูป / PIN
- [ ] จำนวนการกดลดลงเทียบ flow เดิม (เป้า ~3–4 ครั้งต่อจุด)

---

### Phase 3 — อุปกรณ์ขึ้นรถ + เช็คเอาท์ตรง SVG

**เป้าหมาย:** ขั้น 7–8 ใน SVG ทำงานครบและล็อกถูกต้อง

#### งาน

| งาน | รายละเอียด |
|-----|------------|
| สแกนอุปกรณ์ขึ้นรถจริง | หลัง PIN สำเร็จ → หน้าสแกน QR อุปกรณ์ (reuse logic จาก `checkinprepare` dt_group=`equip`) แทน auto `markEquipmentOnTruck` |
| เช็คเอาท์ | เปิดปุ่มเมื่อ `TransactionCustomerConfirmationService::isReadyForHospitalCheckout()` เป็น true |
| Subtitle การ์ด | บอกขั้นที่ขาด เช่น 「ยังไม่ชั่ง」「ยังไม่ถ่ายรูป」「รอ PIN」「รอสแกนอุปกรณ์」 |
| อัปเดต UAT | `MOBILE_FULL_LOOP_UAT.md`, `MOBILE_HOSPITAL_CARD_ACTIONS.md` |

#### เกณฑ์ผ่าน Phase 3

- [ ] ไม่เช็คเอาท์ได้ก่อนครบ ชั่ง + รูป + PIN + อุปกรณ์
- [ ] สแกนอุปกรณ์ขึ้นรถบันทึกจริง (ไม่ใช่แค่กดยืนยัน)
- [ ] UAT วนครบตาม SVG

---

## ไฟล์โค้ดที่เกี่ยวข้อง

| ส่วน | ไฟล์ |
|------|------|
| หน้า EmpScan (legacy gate) | `mobile_app/lib/empscan/empscan.page.dart`, `empscan.controller.dart` |
| หน้าชั่งน้ำหนัก | `mobile_app/lib/hosptransection/hosptransection.page.dart`, `hosptransection_actions.dart` |
| ปุ่มการ์ด | `mobile_app/lib/hospitals/hospital_collection_detail_actions.dart`, `hospitals_collection_actions.dart` |
| เงื่อนไขเช็คเอาท์ UI | `mobile_app/lib/hospitals/hospital_collection_action_state.dart` |
| รูป + PIN | `mobile_app/lib/collection/collection_photos_page.dart`, `customer_confirm_page.dart` |
| เริ่มงาน / cache | `mobile_app/lib/checkinprepare/checkinprepare_session_cache.dart` |
| API personnel | `app/Services/Mobile/MobileTransactionEmpService.php` |
| API confirmation | `app/Services/Mobile/TransactionCustomerConfirmationService.php` |
| API เช็คเอาท์ | `app/Services/TransactionCollectionStatusService.php` |

---

## เปรียบเทียบขั้นตอนผู้ใช้

| | แอปเดิม | หลัง Phase 1 | หลัง Phase 2 |
|---|---------|--------------|--------------|
| จากการ์ด | เก็บขน | เก็บขน | เก็บขน |
| หน้าถัดไป | EmpScan (สแกนซ้ำ) | ชั่งน้ำหนัก | หน้างานรวม |
| สแกนซ้ำ รถ/คน/ทีม | 3 ครั้ง | 0 | 0 |
| ชั่งน้ำหนัก | หลังสแกนครบ | ทันที | ปุ่มใหญ่กลางจอ |
| รูป + PIN | ปุ่มล่างหน้าชั่ง | เหมือนเดิม | ปุ่มรองบนหน้าเดียว |
| รวมการกดโดยประมาณ | 6–8 ครั้ง | 4–5 ครั้ง | 3–4 ครั้ง |

---

## คำถามที่ต้องตกลงก่อน implement

| # | ประเด็น | ตัวเลือก | แนะนำ |
|---|--------|----------|--------|
| 1 | เก็บหน้า EmpScan ไหม | ปิดเลย / เก็บเฉพาะกรณีทีมเปลี่ยนกลางวัน | เก็บซ่อน — เปิดจากเมนู「แก้ไขทีม」เท่านั้น |
| 2 | อุปกรณ์ขั้น 7 | สแกน QR จริง / กดยืนยันอย่างเดียว | สแกน QR ตาม SVG |
| 3 | ลำดับ implement | Phase 1 ก่อนเสมอ | Phase 1 → 2 → 3 |
| 4 | Seed personnel ตอนไหน | ตอน GET emp / ตอน check-in รพ. | GET emp (ง่าย + idempotent ทุกครั้งเปิดหน้า) |

---

## Checklist รวม (สำหรับติดตาม)

### Phase 1
- [x] `MobileTransactionEmpService::ensurePersonnelFromShift()`
- [x] เรียก seed จาก `envelope()` / controller
- [x] Test: personnel seed ไม่ซ้ำ / ดึงจาก transaction + worker
- [x] Flutter: navigation ข้าม EmpScan
- [x] Flutter: แถบแสดงรถ/ทีม read-only
- [ ] Manual test บน emulator

### Phase 2
- [x] Stepper component + สถานะจาก API
- [x] ปุ่มชั่งหลักกลางจอ
- [x] รวมปุ่มรูป + PIN
- [x] ปรับชื่อหน้า / copy ภาษาไทย
- [x] Deprecate EmpScan ใน flow ปกติ

### Phase 3
- [x] หน้าสแกนอุปกรณ์ขึ้นรถหลัง PIN
- [x] เชื่อม `isReadyForHospitalCheckout()` กับปุ่มเช็คเอาท์บนการ์ด
- [x] Subtitle บอกขั้นที่ขาด
- [x] อัปเดต UAT + `MOBILE_HOSPITAL_CARD_ACTIONS.md`

---

## แผนทดสอบ (ย่อ)

1. สแกนเริ่มงาน (พนักงาน + รถ + ถังบนรถ)  
2. เดินทาง → เช็คอิน รพ.  
3. นำถังลง — ตัวเลขบนการ์ดอัปเดต  
4. เก็บขน — **ไม่เห็น 0/0/0** ไม่ต้องสแกนซ้ำ  
5. ชั่งถัง 1+ ถัง — น้ำหนักรวมอัปเดต  
6. ถ่ายรูป → PIN → สแกนอุปกรณ์  
7. เช็คเอาท์ — สำเร็จ + LINE  

---

## ประวัติเอกสาร

| วันที่ | การเปลี่ยนแปลง |
|--------|----------------|
| ก.ค. 2026 | สร้างเอกสารจากการวิเคราะห์ EmpScan + SVG flow ใหม่ |
