# แผนปรับปรุงแดชบอร์ดตามบทบาท (Role-Based Dashboard)

เอกสารวางแผนก่อนลงมือพัฒนา — แดชบอร์ดเป็นชุดที่มอบให้ Role ได้จากหลังบ้าน พร้อมกฎคิดเงินที่กำหนดเงื่อนไขได้ และ Super Admin สลับดูทุกชุดได้

**อัปเดต:** 2026-06-07 (rev.2 — ยืนยัน billing rules, มอบ dashboard ต่อ role, CSAT เท่านั้น)  
**สถานะ:** Phase 0–3 implement แล้ว · Phase 4 (กฎคิดเงิน) ยังไม่เริ่ม

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) | นิยามสถานะปฏิบัติการ (completed_at, en_route_factory ฯลฯ) |
| [`Requirement14052026.md`](./Requirement14052026.md) | ความต้องการ Dashboard แยกสาย / รายงาน |
| [`USER_MANAGEMENT_SYSTEM.md`](./USER_MANAGEMENT_SYSTEM.md) | ระบบ Role และสิทธิ์เมนู |
| [`config/role_hierarchy.php`](../config/role_hierarchy.php) | ลำดับชั้นบทบาท (hierarchy_level) |
| [`UI_STANDARD.md`](./UI_STANDARD.md) | มาตรฐาน UI (การ์ด, สี, layout) |
| [`HOSPITAL_REGION_ASSIGNMENT.md`](./HOSPITAL_REGION_ASSIGNMENT.md) | สายงาน / ภูมิภาค / การผูก รพ. |

---

## 1. เป้าหมายและขอบเขต

### 1.1 ปัญหาปัจจุบัน

หน้าแดชบอร์ด (`/dashboard`) แสดงผล **เหมือนกันทุกบทบาท** และใช้สถิติจาก logic เก่า:

| หัวข้อ | สถานะปัจจุบัน | ผลกระทบ |
|--------|---------------|---------|
| สถานะงาน | นับจาก `time_out` / `checked_in_at` | ไม่ตรงกับ flow มือถือ (`completed_at`, `hospital_checked_out_at`) — ดู [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) |
| มุมมองตามสายงาน | ไม่มี | เจ้าหน้าที่ปฏิบัติการเห็นภาพรวมทั้งบริษัท ไม่ใช่สายที่รับผิดชอบ |
| มุมมองผู้บริหาร | ไม่มี | ไม่มีกราฟรายได้ / น้ำหนัก / ลูกค้า / CSAT ต่ำ |
| มอบแดชบอร์ดต่อ Role | ไม่มี | ทุกคนเห็นหน้าเดียวกัน — ไม่เลือกได้ว่า role ไหนดูชุดไหน |
| กฎคิดเงิน | ไม่มี | ไม่สามารถกำหนดเงื่อนไขนำมาคิดเงิน |
| Cache | `dashboard_stats_{date}` รวมทั้งระบบ | ไม่รองรับ scope ตามสายงานหรือ role |

อ้างอิงโค้ดปัจจุบัน: `DashboardController::calculateDashboardStats()` — aggregate จาก `tb_transaction` ทั้งตารางโดยไม่กรอง `route_parent_zone_id`

### 1.2 เป้าหมาย (ตามความต้องการ)

| มุมมอง | ผู้ใช้หลัก | สิ่งที่ต้องเห็น |
|--------|-----------|----------------|
| **ผู้บริหาร** | Manager, Back Office, ผู้บริหารที่ได้รับสิทธิ์ | กราฟ / KPI ระดับองค์กร: ลูกค้า (รพ.), งานวันนี้, % เสร็จ, น้ำหนักรวม (กก.), งานค้าง, มูลค่าโดยประมาณ, complaint / ความพึงพอใจต่ำ |
| **ปฏิบัติการ** | พนักงานที่มีสายงาน (`tb_user_parent_zone`) | สถานะ **แยกตามสายงานที่รับผิดชอบ**: จำนวนงาน, กำลังขน, รอนำลงโรงกำจัด, รับที่โรงกำจัดแล้ว |
| **Super Admin** | Admin / System Admin | มอบทุกชุดโดยค่าเริ่มต้น + **สลับ preview** ชุดใดก็ได้โดยไม่ต้องแก้ role |

### 1.3 นอกขอบเขต (รอบแรก — แดชบอร์ดเว็บ)

- พอร์ทัลลูกค้า (`portal/dashboard`) — คนละ product
- Real-time WebSocket (ใช้ polling / cache เหมือนเดิมในเฟสแรก)

> **แดชบอร์ดมือถือ (หน้า Home WTMS):** วางแผนแยกแล้ว — ดู [`MOBILE_ROLE_DASHBOARD_PLAN.md`](./MOBILE_ROLE_DASHBOARD_PLAN.md) (widget + เมนู 5 ปุ่มต่อ role)

> **หมายเหตุ:** ระบบ「คิดเป็นเงิน」อยู่ใน scope — ต้องกำหนด**เงื่อนไขการนำมาคิดเงิน**ได้ (ดู §4.4) ไม่ใช่สูตรตายตัว

---

## 2. แดชบอร์ดเป็นชุด — มอบให้ Role ดูได้

### 2.1 หลักการ (ยืนยันแล้ว)

**ไม่** hardcode จาก `hierarchy_level` หรือแผนก — แต่ละแดชบอร์ดเป็นชุดที่สร้างไว้ล่วงหน้า แล้ว **เลือกว่า Role ไหนเห็นแดชบอร์ดไหน** จากหลังบ้าน (หน้าแก้ไขบทบาท)

| แนวคิด | รายละเอียด |
|--------|------------|
| **Dashboard เป็นชุด** | มีหลายแบบคงที่ (ผู้บริหาร / ปฏิบัติการ / ระบบ / ทั่วไป) — แต่ละชุดมี layout + widget ของตัวเอง |
| **มอบต่อ Role** | pivot `tb_role_dashboard` — หลาย role อาจเห็นแดชบอร์ดเดียวกันได้; หนึ่ง role อาจเห็นหลายแดชบอร์ด |
| **แดชบอร์ดหลัก** | ตั้ง `is_default` ต่อ role — เปิด `/dashboard` แล้วโหลดชุดนี้ก่อน |
| **ผู้ใช้หลาย role** | union แดชบอร์ดจากทุก role ที่ active — ถ้ามากกว่า 1 ชุด แสดงตัวสลับ |
| **Super Admin** | เห็นทุกแดชบอร์ด + สลับดูชุดใดก็ได้ (preview) โดยไม่ต้องแก้ role |

### 2.2 แดชบอร์ดเริ่มต้น (seed)

| `code` | ชื่อแสดง | ใช้กับ |
|--------|----------|--------|
| `executive` | แดชบอร์ดผู้บริหาร | KPI องค์กร, กราฟ, รายได้, CSAT ต่ำ |
| `operations` | แดชบอร์ดปฏิบัติการ | สถานะแยกสายงาน (scope จาก `workRouteIds`) |
| `admin` | แดชบอร์ดระบบ | ผู้ใช้ออนไลน์, สุขภาพระบบ, สรุปทุกสาย |
| `default` | แดชบอร์ดทั่วไป | KPI วันนี้แบบย่อ (fallback) |

**ค่า seed แนะนำสำหรับ role มาตรฐาน** (ปรับได้จาก UI):

| Role (ตัวอย่าง) | แดชบอร์ดที่มอบ | default |
|-----------------|----------------|---------|
| Admin / System Admin | ทั้ง 4 ชุด | `admin` |
| Manager / Back Office | `executive`, `default` | `executive` |
| Staff / พนักงานเก็บขน | `operations`, `default` | `operations` |
| อื่น ๆ | `default` | `default` |

### 2.3 การตั้งค่าในระบบ

**หน้าแก้ไขบทบาท** (`/roles/{id}/edit`) — เพิ่มส่วน「แดชบอร์ด」:

- รายการ checkbox แดชบอร์ดที่ role นี้เข้าถึงได้
- radio เลือกแดชบอร์ดหลัก (ต้องอยู่ในรายการที่ติ๊ก)
- บันทึกลง `tb_role_dashboard` (`role_id`, `dashboard_id`, `is_default`)

**Super Admin สลับมุมมอง** (ผู้ใช้ที่ `isAdmin()`):

- Segmented control / dropdown ที่หัวหน้าแดชบอร์ด — แสดง**ทุกชุด**ในระบบ ไม่จำกัดแค่ role ของตัวเอง
- เก็บใน `session('dashboard_preview_code')` หรือ `?dashboard=executive`
- ผู้ใช้ทั่วไป: สลับได้เฉพาะชุดที่ role อนุญาต (union หลาย role)

### 2.4 การ resolve แดชบอร์ดตอน login

```
GET /dashboard
  → DashboardAccessResolver::allowedFor($user)   // จาก tb_role_dashboard
  → ถ้า isAdmin() && session preview → ใช้ preview
  → else ถ้า allowed ชุดเดียว → ชุดนั้น
  → else ถ้าหลายชุด → ชุด default ของ role หลัก หรือ session ล่าสุด
  → else → 403 หรือ redirect (ไม่มีแดชบอร์ดที่มอบ)
```

**Scope ข้อมูลภายในชุด `operations`:** ยังใช้ `User::workRouteIds()` — ไม่เกี่ยวกับการมอบ role แต่เป็นพฤติกรรมของชุดปฏิบัติการเอง; admin preview ชุดนี้เห็นทุกสาย

---

## 3. นิยามสถานะสำหรับแดชบอร์ด (ต้องใช้ร่วมกัน)

อ้างอิง `App\Support\TransactionListStatus` และ [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md)

### 3.1 กลุ่มสถานะสำหรับการ์ด KPI

| กลุ่ม UI | เงื่อนไข SQL / helper | ใช้ในมุมมอง |
|----------|----------------------|-------------|
| **รอดำเนินการ** | `inactive=0`, ไม่มี `departure_started_at`, ไม่มี `checked_in_at`, ไม่มี `completed_at` | ทุกมุมมอง |
| **กำลังขนส่ง** | มีกิจกรรม (`departure_started_at` หรือ `checked_in_at`) แต่ยังไม่ `hospital_checked_out_at` และยังไม่ `completed_at` | ปฏิบัติการ, ผู้บริหาร |
| **รอนำลงโรงกำจัด** | มี `hospital_checked_out_at`, ยังไม่ `completed_at` | ปฏิบัติการ (เน้น), ผู้บริหาร |
| **รับที่โรงกำจัดแล้ว** | มี `completed_at` | ทุกมุมมอง |
| **คงค้าง** | `doc_date < วันนี้` และยังไม่ `completed_at` | ผู้บริหาร, admin |

> **สำคัญ:** เลิกใช้ `time_out IS NOT NULL` เป็นตัววัด「เสร็จ」 — `time_out` คือเวลาตามแผนจากฟอร์มเว็บ

### 3.2 ช่วงเวลา (period)

คงปุ่มเดิม: วันนี้ / สัปดาห์ / เดือน / ปี / ทั้งหมด — ส่งเป็น query `period` ไป API หรือ reload partial

### 3.3 Scope ข้อมูล

| Scope | เงื่อนไข |
|-------|----------|
| ทั้งระบบ | ไม่กรอง `route_parent_zone_id` |
| ตามสายงานผู้ใช้ | `route_parent_zone_id IN (user.workRouteIds())` |
| ตามสายที่เลือก (admin) | `route_parent_zone_id = :selected` |

---

## 4. เนื้อหาแต่ละมุมมอง (Wireframe / Widgets)

### 4.1 มุมมองผู้บริหาร (`executive`)

```
┌─────────────────────────────────────────────────────────────────┐
│ แดชบอร์ดผู้บริหาร          [วันนี้|สัปดาห์|เดือน|ปี]  🕐 เวลา    │
├──────────┬──────────┬──────────┬──────────┬──────────┬──────────┤
│ งานวันนี้ │ เสร็จแล้ว │ น้ำหนัก   │ งานค้าง  │ ลูกค้า    │ CSAT ต่ำ │
│   12     │  8 (67%) │ 1,240 กก│    3     │ 45 รพ.   │  2 รายการ│
├────────────────────────────┴──────────────────────────────────────┤
│ กราฟแท่ง: น้ำหนัก (กก.) รายวัน 7/14 วัน    │ กราฟวงกลม: สถานะงาน │
├───────────────────────────────────────────┼─────────────────────┤
│ ตาราง: Top 10 รพ. ตามน้ำหนักเดือนนี้       │ รายการ CSAT ≤2 (ลูกค้า) │
├───────────────────────────────────────────┴─────────────────────┤
│ รายได้ช่วงที่เลือก (ตามกฎคิดเงิน §4.4)                          │
└─────────────────────────────────────────────────────────────────┘
```

| Widget | แหล่งข้อมูล | Query หลัก |
|--------|-------------|------------|
| งานวันนี้ / เสร็จ / % | `tb_transaction` `doc_date = today` | นับตาม §3.1 |
| น้ำหนักรวม | `SUM(qty)` ที่ `completed_at` ในช่วง | `qty` = กก. (ตาม dashboard เดิม) |
| ลูกค้า (รพ.) | `COUNT(DISTINCT hospital_id)` ที่มีงานในช่วง | join `tb_hospital` |
| งานค้าง | `doc_date < today` AND ไม่ `completed_at` | |
| CSAT ต่ำ (complaint) | **`tb_collection_satisfaction` เท่านั้น** — `score <= 2` | **ไม่** นับ `tb_feedback_tickets`; ลิงก์ไปหน้าความพึงพอใจ `survey_status=survey_low` |
| กราฟแนวโน้ม | aggregate รายวัน `completed_at` | reuse pattern จาก `HospitalCollectionStatsService` |
| Top รพ. | group by `hospital_id` order by `SUM(qty)` | |

**Quick actions:** ดูรายงาน, ความพึงพอใจ, รายการค้าง, โรงพยาบาล (ลิงก์ตาม `web_permissions`)

### 4.2 มุมมองปฏิบัติการ (`operations`)

```
┌─────────────────────────────────────────────────────────────────┐
│ แดชบอร์ดปฏิบัติการ — สายงานของฉัน     [วันนี้ ▼]   🕐 เวลา      │
├─────────────────────────────────────────────────────────────────┤
│ สรุปวันนี้ (รวมทุกสายที่รับผิดชอบ):  ทั้งหมด 8 | เสร็จ 3 | ค้าง 1 │
├─────────────────────────────────────────────────────────────────┤
│ ┌─ สาย กลาง-1 (ภาคกลาง) ─────────────────────────────────────┐ │
│ │ ทั้งหมด 4 │ รอ 1 │ กำลังขน 2 │ รอลงโรงกำจัด 0 │ รับแล้ว 1  │ │
│ │ [mini bar / donut]  [ลิงก์ → รายการเก็บขน filter สายนี้]    │ │
│ └────────────────────────────────────────────────────────────┘ │
│ ┌─ สาย กลาง-2 ───────────────────────────────────────────────┐ │
│ │ ...                                                         │ │
│ └────────────────────────────────────────────────────────────┘ │
├─────────────────────────────────────────────────────────────────┤
│ รายการเร่งด่วน: งานค้างในสายของฉัน (ตาราง 5 รายการล่าสุด)      │
└─────────────────────────────────────────────────────────────────┘
```

| Widget | รายละเอียด |
|--------|------------|
| การ์ดต่อสาย | หนึ่ง panel ต่อ `ParentZone` (ระดับสาย — `parent_id IS NOT NULL`) ที่ user รับผิดชอบ |
| ตัวเลข 5 ช่อง | ทั้งหมด / รอ / กำลังขน / รอลงโรงกำจัด / รับแล้ว |
| Drill-down | ลิงก์ไป `transactions.index?route_parent_zone_id=X&status=...` |
| Admin สลับมุมมองนี้ | แสดงทุกสาย + dropdown เลือกสาย |

**Quick actions:** เพิ่มรายการเก็บขน (ถ้ามีสิทธิ์), เปิดรายการวันนี้ของสาย

### 4.3 มุมมอง Super Admin (`admin`)

รวมสิ่งที่มีอยู่แล้ว + ขยาย:

| ส่วน | รายละเอียด |
|------|------------|
| ตัวสลับมุมมอง | `ระบบ` (default admin) / `ผู้บริหาร` / `ปฏิบัติการ` |
| KPI ระบบ | ผู้ใช้ออนไลน์ (เว็บ/มือถือ/พอร์ทัล) — **คงจากของเดิม** |
| ภาพรวมทุกสาย | ตารางสรุปสายงานทั้งหมด (แถวเดียวต่อสาย — เหมือน operations แต่ไม่กรอง user) |
| สุขภาพระบบ | ลิงก์ไป `system_health` (ถ้ามีสิทธิ์) |
| กิจกรรมล่าสุด | คงจาก `getRecentActivities()` แต่ใช้สถานะใหม่ |
| แจ้งเตือน | คงจาก `getAlerts()` (งานค้าง / completion rate) — **ไม่** รวม feedback ticket |

### 4.4 การคิดเงิน — กำหนดเงื่อนไขได้ (ยืนยันแล้ว)

ผู้บริหารต้องเห็นตัวเลข「คิดเป็นเงิน」ที่คำนวณจาก**กฎที่ตั้งค่าได้** ไม่ใช่สูตรเดียวทั้งระบบ — สอดคล้อง [`Requirement14052026.md`](./Requirement14052026.md) (เงื่อนไขหักเงิน / complain ลูกค้า)

#### 4.4.1 โมเดลข้อมูลที่แนะนำ

```
tb_billing_rule          — กฎหลัก (ชื่อ, ลำดับ, active)
tb_billing_rule_rate     — อัตราพื้นฐานต่อกฎ (ผูกสัญญา / รพ. / สายงาน / ประเภทขยะ)
tb_billing_condition     — เงื่อนไขนำมาคิด (ประเภท + พารามิเตอร์)
tb_transaction_billing   — ผลคำนวณต่อรายการ (optional cache สำหรับรายงาน)
```

**อัตราพื้นฐาน (`rate_type`) — เลือกได้ต่อกฎ:**

| ประเภท | สูตรพื้นฐาน |
|--------|-------------|
| `per_trip` | จำนวนเงินคงที่ × 1 รายการที่ `completed_at` |
| `per_kg` | `qty` × ราคาต่อกก. |
| `contract_prorate` | `contract_value` × สัดส่วนงานในงวด (ต้องกำหนดงวด/จำนวนเที่ยวต่อสัญญา) |
| `custom_formula` | นิพจน์จากฟิลด์รายการ (ขั้นสูง — ทำทีหลังได้) |

**เงื่อนไขนำมาคิด (`condition_type`) — กำหนดได้หลายข้อต่อกฎ:**

| เงื่อนไข | ตัวอย่างพารามิเตอร์ | ผลต่อเงิน |
|----------|---------------------|-----------|
| `require_completed` | — | นับเฉพาะ `completed_at IS NOT NULL` |
| `require_min_qty` | `min_kg` | ไม่ถึงขั้นต่ำ → ไม่คิดหรือคิดขั้นต่ำ |
| `late_collection` | `grace_hours` | เข้าช้ากว่าแผน → หัก % หรือจำนวนคงที่ |
| `no_uniform` | `deduction_amount` | ไม่ใส่ชุด — หักตาม master |
| `off_schedule` | `deduction_amount` | ไม่เข้าตามแผน |
| `no_coordination` | `deduction_amount` | ไม่ประสานงาน |
| `low_csat` | `max_score` (default 2) | ลูกค้าให้คะแนนต่ำ → หัก (อ่านจาก `tb_collection_satisfaction` **เท่านั้น**) |
| `waste_type` | `waste_type_id[]` | ใช้กฎนี้เฉพาะประเภทขยะ |

ลำดับการประเมิน: หา **กฎที่ match** ตามลำดับ `sort_order` (สัญญา > รพ. > สาย > global default) → คำนวณฐาน → ใช้เงื่อนไขหัก/บวกทีละข้อ

#### 4.4.2 UI ตั้งค่า (หลังบ้าน)

| หน้า | สิทธิ์ | หน้าที่ |
|------|--------|--------|
| `/settings/billing-rules` (ใหม่) | `settings` | CRUD กฎ + อัตรา + เงื่อนไข |
| หน้าสัญญา รพ. | `hospitals` | override อัตราต่อสัญญา (optional) |

แดชบอร์ดผู้บริหาร **ไม่แก้กฎ** — แค่แสดงผลรวมตามช่วงเวลา + tooltip อธิบายกฎที่ใช้

#### 4.4.3 แสดงบนแดชบอร์ดผู้บริหาร

| Widget | การคำนวณ |
|--------|----------|
| รายได้ช่วงที่เลือก | `SUM(BillingCalculationService::forTransaction($tx))` รายการที่ `completed_at` ในช่วง |
| รายได้วันนี้ | subset วันนี้ |
| หักจาก CSAT ต่ำ | ส่วนที่มาจาก condition `low_csat` แยกแสดงเป็นแถว「หักความพึงพอใจ」 |
| น้ำหนักรวม | `SUM(qty)` — แสดงคู่กับรายได้ ไม่แทนกัน |

**Service:** `App\Services\Billing\BillingCalculationService` — รับ `Transaction` + วันที่ประเมิน → คืน `{ base, deductions[], net, rule_id, breakdown }`

#### 4.4.4 นิยาม CSAT ต่ำ (complaint ทางการเงิน)

- แหล่งเดียว: `tb_collection_satisfaction.score <= 2` (ตรงกับ `CollectionSatisfactionReportService`)
- **ไม่** สร้างหรืออ่านจาก `tb_feedback_tickets`
- เงื่อนไข `low_csat` ในกฎคิดเงิน join ผ่าน `transaction_id` ของแบบประเมิน

#### 4.4.5 ลำดับ implement

| ขั้น | เนื้อหา |
|------|---------|
| 4a | Master `tb_billing_rule` + UI ตั้งค่า + `per_trip` / `per_kg` |
| 4b | เงื่อนไขหักพื้นฐาน (`late_collection`, `low_csat`, …) |
| 4c | Widget รายได้บนแดชบอร์ดผู้บริหาร + drill-down รายการ |
| 4d | `contract_prorate` / สูตรซับซ้อน (ถ้าลูกค้าต้องการ) |

---

## 5. สถาปัตยกรรมทางเทคนิค

### 5.1 โครงสร้างไฟล์ที่แนะนำ

```
app/
  Http/Controllers/
    DashboardController.php
    Settings/BillingRuleController.php   ← CRUD กฎคิดเงิน
  Models/
    Dashboard.php
    RoleDashboard.php                    ← pivot
    BillingRule.php / BillingCondition.php
  Services/
    Dashboard/
      DashboardAccessResolver.php        ← allowed dashboards ต่อ user/role
      DashboardStatsService.php
      DashboardOperationsService.php
      DashboardExecutiveService.php
    Billing/
      BillingCalculationService.php      ← §4.4
      BillingRuleMatcher.php
  Support/
    DashboardTransactionScopes.php

database/migrations/
  create_tb_dashboards_table.php
  create_tb_role_dashboard_table.php
  create_tb_billing_rule_tables.php

database/seeders/
  DashboardSeeder.php                  ← 4 ชุดเริ่มต้น + มอบให้ Admin

resources/views/
  dashboard/ ...                       ← partial ต่อชุด (executive, operations, …)
  roles/partials/dashboard-access.blade.php
  settings/billing-rules/ ...
```

### 5.2 Flow การทำงาน

```mermaid
flowchart TD
  A[GET /dashboard] --> B[DashboardAccessResolver]
  B --> C{isAdmin preview?}
  C -->|yes| D[ชุดจาก session/query]
  C -->|no| E[union จาก tb_role_dashboard]
  D --> F{dashboard code}
  E --> F
  F -->|executive| G[ExecutiveService + BillingCalculation]
  F -->|operations| H[OperationsService + workRouteIds]
  F -->|admin| I[AdminService + live stats]
  F -->|default| J[Basic today stats]
  G --> K[render partial]
  H --> K
  I --> K
  J --> K
```

### 5.3 Cache strategy

| Cache key | TTL | หมายเหตุ |
|-----------|-----|----------|
| `dashboard_exec_{period}_{date}` | 300s | ทั้งระบบ — ผู้บริหาร |
| `dashboard_ops_{userId}_{period}_{date}` | 120s | ต่อ user — สายของฉัน |
| `dashboard_admin_{date}` | 60s | online users แยกอยู่แล้ว |
| `dashboard_routes_summary_{period}_{date}` | 300s | สำหรับ admin table ทุกสาย |

Invalidate: ขยาย `clearCache()` ให้ลบ pattern ตาม prefix

### 5.4 API (optional — สำหรับกราฟ refresh)

```
GET /dashboard/stats?period=today&view=operations
GET /dashboard/routes?period=today          ← admin / operations
```

คืน JSON สำหรับ Chart.js reload โดยไม่ reload ทั้งหน้า (เฟส 2)

### 5.5 สิทธิ์

| ชั้น | กลไก |
|------|------|
| เข้าเมนูแดชบอร์ด | middleware `web.permission:dashboard` (เดิม) |
| เห็นชุดใด | `tb_role_dashboard` — ตั้งจากหน้าแก้ไขบทบาท |
| สลับชุด (preview ทุกชุด) | `User::isAdmin()` |
| ตั้งกฎคิดเงิน | `web.permission:settings` |

---

## 6. แผนดำเนินงาน (Phases)

### Phase 0 — โครงสร้างแดชบอร์ด + มอบ Role (1 วัน)

- [ ] migration `tb_dashboards`, `tb_role_dashboard`
- [ ] `DashboardSeeder` — 4 ชุด + มอบให้ role มาตรฐาน
- [ ] UI หน้าแก้ไขบทบาท — checkbox แดชบอร์ด + default
- [ ] `DashboardAccessResolver` + `DashboardTransactionScopes`
- [ ] unit test: role เห็นเฉพาะชุดที่มอบ

### Phase 1 — แก้สถิติ + ชุดปฏิบัติการ (2–3 วัน)

- [ ] partial `operations.blade.php` + `DashboardOperationsService`
- [ ] กรองตาม `User::workRouteIds()`; admin preview ไม่กรอง
- [ ] ลิงก์ drill-down ไปรายการเก็บขน
- [ ] ปรับ `getRecentActivities()` / `getAlerts()` ให้ใช้ `completed_at`
- [ ] ตัวสลับชุด — แสดงเมื่อ user มี >1 ชุดจาก role

**Acceptance:**

- ตั้ง role Staff ให้เห็นเฉพาะ `operations` → login แล้วไม่เห็นชุดผู้บริหาร
- พนักงานสาย กลาง-1 เห็นเฉพาะสายตัวเอง

### Phase 2 — ชุดผู้บริหาร + CSAT ต่ำ (2–3 วัน)

- [ ] `DashboardExecutiveService` — KPI + กราฟ + Top รพ.
- [ ] Widget CSAT ต่ำ — **`tb_collection_satisfaction` score ≤ 2 เท่านั้น** (`CollectionSatisfactionReportService`)
- [ ] partial `executive.blade.php`
- [ ] ลิงก์ไป `/collection-satisfaction?survey_status=survey_low`

**Acceptance:**

- คะแนน 1–2 จากลูกค้าปรากฏในแดชบอร์ด; feedback ticket ไม่ปรากฏ
- Role ที่มอบเฉพาะ `executive` ไม่เห็นตารางสายละเอียด

### Phase 3 — ชุดระบบ + Admin preview (1–2 วัน)

- [ ] partial `admin.blade.php` — online users + ตารางทุกสาย
- [ ] Admin preview ทุกชุด (`session` / query)
- [ ] อัปเดต cache clear

### Phase 4 — กฎคิดเงิน + widget รายได้ (3–4 วัน)

- [ ] migration กฎคิดเงิน §4.4.1
- [ ] UI `/settings/billing-rules`
- [ ] `BillingCalculationService` + เงื่อนไข `low_csat` จาก CSAT (ไม่ใช่ ticket)
- [ ] widget รายได้บนแดชบอร์ดผู้บริหาร

### Phase 5 — ปรับปรุงประสิทธิภาพ (ongoing)

- [ ] index: `(inactive, doc_date, route_parent_zone_id, completed_at)` — ตรวจด้วย `EXPLAIN`
- [ ] endpoint JSON สำหรับ period switch
- [ ] พิจารณา Redis cache บน production

---

## 7. การออกแบบ UI

- ใช้ `tes-card`, สี status จาก [`UI_STANDARD.md`](./UI_STANDARD.md)
- การ์ด KPI — layout เดียวกับหน้าปัจจุบัน (4–6 คอลัมน์ responsive)
- กราฟ — Chart.js (มีอยู่แล้วใน `dashboard/index.blade.php`)
- หัวข้อหน้าเปลี่ยนตามมุมมอง: 「แดชบอร์ดผู้บริหาร」 / 「แดชบอร์ดปฏิบัติการ」 / 「แดชบอร์ดระบบ」
- Super Admin switcher — segmented control ใต้หัวข้อ (ไม่ซ่อนในเมนู)

---

## 8. ความเสี่ยงและการลดความเสี่ยง

| ความเสี่ยง | ผลกระทบ | การลดความเสี่ยง |
|-----------|---------|-----------------|
| สถานะเก่า vs ใหม่ไม่ตรง | ตัวเลขเปลี่ยนจากเดิม | แจ้งผู้ใช้ + tooltip อธิบายนิยามใหม่; เปรียบเทียบใน UAT |
| `route_parent_zone_id` ว่างในรายการเก่า | สายไม่ขึ้นใน operations | fallback join ผ่าน `hospital.parent_zone_id` หรือแสดง「ไม่ระบุสาย」 |
| กฎคิดเงินซับซ้อน | ตัวเลขผิด / โต้แย้ง | แสดง breakdown ต่อรายการ + audit กฎที่ใช้ |
| Query หนักเมื่อทุกสาย | โหลดช้า | cache + aggregate เดียว group by route |
| User มีหลายบทบาท | เห็นชุดไม่ตรง | union จากทุก role; default จาก role แรกหรือ session |
| Role ไม่มอบแดชบอร์ด | หน้าว่าง | seed ค่าเริ่มต้น + fallback `default` |

---

## 9. แผนทดสอบ (Test plan)

### 9.1 Unit

- `DashboardTransactionScopes` — แต่ละสถานะ §3.1 กับ mock row
- `DashboardAccessResolver` — role มอบชุดใด / union หลาย role / admin preview
- `BillingCalculationService` — เงื่อนไข `low_csat`, `per_kg`, หักซ้อน

### 9.2 Feature / Manual UAT

| # | ขั้นตอน | ผลที่คาดหวัง |
|---|---------|-------------|
| 1 | ตั้ง role Manager เห็นเฉพาะ `executive` | login แล้วไม่มีตัวเลือกชุดปฏิบัติการ |
| 2 | Login Admin → แดชบอร์ด | เห็น switcher ทุกชุด + online users |
| 3 | Admin preview「ปฏิบัติการ」 | layout operations, ทุกสาย |
| 4 | Login พนักงานสายเดียว (role มอบ operations) | เห็น 1 panel สาย |
| 5 | สร้างงานวันนี้ → เช็คเอาท์ รพ. | สายนั้น「รอลงโรงกำจัด」+1 |
| 6 | ศูนย์กำจัดกดเสร็จ | 「รับแล้ว」+1, น้ำหนัก + รายได้อัปเดต |
| 7 | ลูกค้าให้คะแนน 2 ในแบบประเมิน | การ์ด CSAT ต่ำ +1; **ไม่** สร้าง/นับ ticket |
| 8 | สร้าง feedback ticket แยก | **ไม่** ขึ้นในแดชบอร์ดผู้บริหาร |
| 9 | ตั้งกฎ `per_kg` + `low_csat` หัก 500 | รายได้สุทธิลดตามกฎ |
| 10 | งาน `doc_date` เมื่อวาน ยังไม่เสร็จ | งานค้าง +1 |

### 9.3 Performance

- รัน `scripts/bench-login-path.php` ก่อน/หลัง
- เป้า: dashboard ≤ 15 queries (cached), ≤ 50 queries (cold)

---

## 10. สรุปการตัดสินใจ (ยืนยันแล้ว)

| # | หัวข้อ | การตัดสินใจ |
|---|--------|-------------|
| 1 | **คิดเป็นเงิน** | ต้อง**กำหนดเงื่อนไขการนำมาคิดได้** — อัตราพื้นฐาน (ต่อเที่ยว / ต่อกก. / ฯลฯ) + เงื่อนไขหัก/บวก (รวม CSAT ต่ำ) ผ่าน master กฎ §4.4 |
| 2 | **ใครเห็นแดชบอร์ดไหน** | สร้างเป็นชุด (`executive`, `operations`, `admin`, `default`) แล้ว**เลือกมอบต่อ Role** จากหน้าแก้ไขบทบาท — ไม่ hardcode จาก hierarchy |
| 3 | **Super Admin** | เห็นทุกชุด + สลับ preview ได้ |
| 4 | **Complaint / ความไม่พอใจ** | **เฉพาะลูกค้าให้คะแนนต่ำ** — `tb_collection_satisfaction.score <= 2` **ไม่** ดึงจาก `tb_feedback_tickets` |

### 10.1 ยังเปิดให้ปรับตอน implement

| # | คำถาม | ค่าเริ่มต้น |
|---|--------|------------|
| A | Seed มอบ `executive` ให้ role ใดบ้าง | Manager, Back Office |
| B | เกณฑ์คะแนนต่ำ (นอกจาก ≤2) | 2 (ตาม `CollectionSatisfactionReportService`) |
| C | ลำดับความสำคัญกฎคิดเงินเมื่อ conflict | สัญญา > รพ. > สาย > global |

---

## 11. อ้างอิงโค้ดปัจจุบัน

| ส่วน | ไฟล์ |
|------|------|
| Controller | `app/Http/Controllers/DashboardController.php` |
| View | `resources/views/dashboard/index.blade.php` |
| สถานะปฏิบัติการ | `app/Support/TransactionListStatus.php` |
| สายงานผู้ใช้ | `app/Models/User::workRoutes()` / `workRouteIds()` |
| สถิติ รพ. (reuse) | `app/Services/HospitalCollectionStatsService.php` |
| รายงานน้ำหนัก | `app/Http/Controllers/ReportController.php` |
| ความพึงพอใจ / CSAT ต่ำ | `app/Services/CollectionSatisfactionReportService.php` (`score <= 2`) |
| แบบประเมินลูกค้า | `tb_collection_satisfaction` |
| Role + สิทธิ์เมนู | `app/Models/Role.php`, `config/web_permissions.php` |
| Route | `routes/web.php` — กลุ่ม `web.permission:dashboard` |

---

*เอกสารนี้เป็นแผนก่อน implement — เมื่อเริ่ม Phase 1 ให้อัปเดตสถานะและ checklist ใน §6 ตามความคืบหน้าจริง*
