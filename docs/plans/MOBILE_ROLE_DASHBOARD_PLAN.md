# แผน Mobile Home / Dashboard ตาม Role + ตั้งค่าเมนูจากหลังบ้าน

เอกสารวางแผนก่อน implement — หน้า **Home แอปมือถือ (WTMS)** แสดงเนื้อหาและปุ่มตาม **บทบาท (Role)** คล้ายแนว `/dashboard` บนเว็บ และให้ admin **เลือกได้ว่า role ไหนเห็น widget / ปุ่มเมนูอะไร**

**อัปเดต:** 2026-06-08  
**สถานะ:** M1–M5 implement แล้ว

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`PLAN_ROLE_BASED_DASHBOARD.md`](./PLAN_ROLE_BASED_DASHBOARD.md) | แดชบอร์ดเว็บตาม role (`tb_dashboards`, `tb_role_dashboard`) — **อ้างอิงแนวคิด** |
| [`MOBILE_REMOTE_CONFIG_PLAN.md`](./MOBILE_REMOTE_CONFIG_PLAN.md) | Remote config สากล + สวิตช์เมนู **ระดับระบบ** (มีแล้ว) |
| [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) | นิยามสถานะงาน (completed_at, en_route ฯลฯ) |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา API — จะเพิ่ม § mobile home layout |
| [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md) | Login ด้วย IMEI — ไม่เกี่ยว layout โดยตรง |
| [`Requirement14052026.md`](./Requirement14052026.md) | Dashboard แยกสาย / ภาพรวม |
| [`USER_MANAGEMENT_SYSTEM.md`](./USER_MANAGEMENT_SYSTEM.md) | หน้า Role / User |

---

## 1. สรุปความต้องการ

| # | ความต้องการ | รายละเอียด |
|---|-------------|------------|
| R1 | **Dashboard ตาม role** | หน้า Home มือถือแสดง **เนื้อหา (widget)** ตามบทบาท — แนวเดียวกับหน้าแรก `/dashboard` บนเว็บ (ผู้บริหาร vs ปฏิบัติการ vs ทั่วไป) |
| R2 | **ตั้งค่าปุ่มเมนูต่อ role** | ปัจจุบันมีปุ่มหลัก 5 รายการ — ต้องกำหนดได้ว่า **role ไหนเห็นปุ่มไหน** (ไม่ใช่แค่เปิด/ปิดทั้งระบบ) |
| R3 | **ตั้งค่าจากหลังบ้าน** | Admin จัดการจาก UI (แนะนำ: หน้า **บทบาท** + เสริม `/settings/mobile`) |
| R4 | ** enforce ฝั่ง server** | แม้ client ซ่อน UI แล้ว API ของโมดูลที่ปิดต้อง **ปฏิเสธ** หรือไม่ส่งข้อมูล (อย่างน้อยเมนูหลัก + stats scope) |

---

## 2. สถานะปัจจุบันใน repo

### 2.1 หน้า Home มือถือ (`MyHome` — `home1.dart`)

| ส่วน | ไฟล์ | พฤติกรรมวันนี้ |
|------|------|----------------|
| แถบหัว + นาฬิกา server | `home1.dart`, `home_server_clock.dart` | แสดง **ทุก user** |
| การ์ดโปรไฟล์พนักงาน | `employee_profile_card.dart` | เปิด/ปิด **ทั้งระบบ** ผ่าน `mobile_home_employee_profile_enabled` |
| ปุ่มเมนู 5 รายการ | `home_menu.dart` | ดู §2.2 |
| สถิติเก็บขน (การ์ด KPI) | `home_collection_stats_panel.dart` | แสดงบน **หน้ารวมรายการ รพ.** (`hospitals.page.dart`) **ไม่ใช่** หน้า Home หลัก |

### 2.2 ปุ่มเมนู 5 รายการ (คีย์ในโค้ด)

| `menuKey` | ป้ายในแอป | หน้าเป้าหมาย | Remote config (global) |
|-----------|-----------|--------------|------------------------|
| `collection` | รวมรายการเก็บขนมูลฝอย | `Hospitals` | `mobile_menu_collection_enabled` |
| `factory` | รายการส่งมูลฝอยโรงงานเผา | `FactoryPage` | `mobile_menu_factory_enabled` |
| `checkin_prepare` | สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ | `CheckInPrepare` | `mobile_menu_checkin_prepare_enabled` |
| `tank_change` | ร้องขอเปลี่ยนข้อมูลถัง | `ReqChangePosPage` | `mobile_menu_tank_change_enabled` |
| `first_weight` | เก็บน้ำหนักถังครั้งแรก | `FirstWeight` | `mobile_menu_first_weight_enabled` |

**Logic วันนี้:** `MobileAppPolicy.isMenuEnabled(key)` = **global flag เท่านั้น** (`GET /api/mobile/config` → `features.menu_*`) — **ไม่แยก role**

**Check-in gate:** ถ้ายังไม่เช็คอิน (`homeNeedsCheckIn`) แสดง **เฉพาะ** tile เช็คอิน (ถ้า global เปิด) — ยังไม่แยก role

### 2.3 แดชบอร์ดเว็บ (อ้างอิง)

| ส่วน | สถานะ |
|------|--------|
| ชุดแดชบอร์ด | `tb_dashboards` — `executive`, `operations`, `admin`, `default` |
| มอบต่อ role | `tb_role_dashboard` + checkbox ใน `/roles/{id}/edit` |
| Resolve | `DashboardAccessResolver` |
| Widget | Blade partials ต่อชุด — KPI, กราฟ, ตารางสายงาน |

> เอกสาร [`PLAN_ROLE_BASED_DASHBOARD.md`](./PLAN_ROLE_BASED_DASHBOARD.md) §1.3 เคยระบุว่า「แดชบอร์ดมือถือนอกขอบเขต」— **รอบนี้นำเข้าขอบเขต** ด้วยเอกสารฉบับนี้ (UI คนละแบบ แต่แนวคิด role + layout เดียวกัน)

### 2.4 ช่องว่าง (Gap)

| หัวข้อ | ปัจจุบัน | เป้าหมาย |
|--------|---------|----------|
| เนื้อหา Home ตาม role | เหมือนกันทุก role (ยกเว้น global flag) | ชุด layout ต่อ role — stats / profile / เมนูต่างกัน |
| เมนูต่อ role | ทุกคนเห็นชุดเดียวถ้า global เปิด | Driver เห็น 3 ปุ่ม, Back office เห็น 2 ปุ่ม ฯลฯ |
| KPI บน Home | ไม่มีบน Home หลัก | แสดงบน Home ตาม layout (เช่น operations) |
| สอดคล้องเว็บ | ไม่ map กับ `tb_dashboards` | map แบบ **code เดียวกัน** หรือ pivot คู่กัน |
| Override ต่อ user | มีแค่ `mobile_training_mode` | (ทางเลือก v2) override เมนูรายคน |

---

## 3. หลักการออกแบบ

### 3.1 สามชั้นการมองเห็น (AND)

```
แสดงเมนู/ widget ได้  ⇔  (1) Global เปิด  AND  (2) Role layout เปิดใช้  AND  (3) ไม่ถูก gate อื่นบังคับ (เช่น check-in)
```

| ชั้น | ที่ตั้งค่า | ตัวอย่าง |
|------|-----------|----------|
| **1 — Global kill switch** | `/settings/mobile` → แท็บเมนู (มีแล้ว) | ปิด `mobile_menu_factory_enabled` → ไม่มีใครเห็นทั้งองค์กร |
| **2 — Role layout** | `/roles/{id}/edit` → ส่วนใหม่「หน้า Home แอป」 | Role Driver: เปิด collection + checkin; ปิด tank_change |
| **3 — Runtime gate** | โค้ดแอป (มีแล้ว) | ยังไม่เช็คอิน → บังคับ flow เช็คอินก่อน (ไม่ขึ้นกับ role ยกเว้น admin bypass) |

### 3.2 แยก「Layout ชุด」กับ「เมนู»

| แนวคิด | คำอธิบาย |
|--------|----------|
| **Mobile Home Layout (ชุด)** | กำหนด **widget บนหน้า Home** + **ชุดเมนูเริ่มต้น** — คล้าย `tb_dashboards` บนเว็บ |
| **มอบต่อ Role** | pivot `tb_role_mobile_home` (ชื่อร่าง) — เหมือน `tb_role_dashboard` |
| **ไม่ hardcode role name** | ใช้ checkbox มอบ layout ต่อ role ไม่ผูกชื่อ `Driver` ในโค้ด |

### 3.3 Map กับแดชบอร์ดเว็บ (แนะนำ)

ใช้ **`code` เดียวกัน** กับ `tb_dashboards` เพื่อให้ admin เข้าใจง่าย:

| `code` (ร่วมกับเว็บ) | ชื่อ | Mobile Home โดยสรุป |
|----------------------|------|---------------------|
| `operations` | ปฏิบัติการ | KPI งานวันนี้ (employee scope) + เมนูภาคสนามครบ |
| `executive` | ผู้บริหาร (ย่อ) | KPI ภาพรวม (org / หลายสาย) + เมนูจำกัด (อ่านอย่างเดียว) |
| `admin` | ระบบ | สรุปสั้น + เมนู debug/ครบ (ตาม global) |
| `default` | ทั่วไป | นาฬิกา + เมนูตาม role matrix — **ไม่** KPI หนัก |

**ทางเลือก implement:** ขยาย `tb_dashboards` ด้วยคอลัมน์ `mobile_layout_json` แทนตารางใหม่ — ลด duplication ของ `code` / ชื่อ / role pivot (ดู §5.2)

---

## 4. Widget บนหน้า Home มือถือ (ร่าง)

| `widget_key` | คำอธิบาย | Default ตาม layout |
|--------------|----------|---------------------|
| `server_clock` | นาฬิกา / วันที่ server | ทุกชุด |
| `employee_profile` | การ์ดโปรไฟล์ | operations, default |
| `collection_stats` | KPI เก็บขน (วันนี้ / ค้าง / กำลังทำ) | operations |
| `executive_overview` | BI ผู้บริหาร (สรุป + กราฟ) | executive |
| `menu_tiles` | คอลัมน์ปุ่มเมนู | ทุกชุดที่มีเมนู |
| `environment_banner` | แบนเนอร์ staging/demo | ตาม remote config |
| `work_route_summary` | สรุปสายงานที่รับผิดชอบ (ข้อความ) | operations |

**KPI `collection_stats`:**

- **operations / default driver:** ใช้ `MobileHomeCollectionStatsService` + `GET api/gethomecollectionstats` (มีแล้ว — employee scope)
- **executive:** `MobileExecutiveOverviewService` + `GET api/mobile/dashboard/executive` — scope `work_routes` / `organization` (M6 ☑)

**UI:** ย้าย / duplicate `HomeCollectionStatsPanel` ขึ้น `home1.dart` เมื่อ layout เปิด widget นี้

---

## 5. โมเดลข้อมูล (ร่าง)

### 5.1 ตัวเลือก A — ขยาย `tb_dashboards` (แนะนำ)

| คอลัมน์ / ตาราง | รายละเอียด |
|-----------------|------------|
| `tb_dashboards.mobile_layout_json` | JSON: `{ "widgets": [...], "menus": {...} }` |
| `tb_role_dashboard` | **ใช้ pivot เดิม** — role ที่เห็น executive บนเว็บ → layout mobile ชุด `executive` ด้วย |

**ข้อดี:** มอบ dashboard ครั้งเดียวใน `/roles/edit` (ขยาย UI) · **ข้อเสีย:** JSON ต้อง validate

### 5.2 ตัวอย่าง `mobile_layout_json`

```json
{
  "widgets": [
    "server_clock",
    "employee_profile",
    "collection_stats",
    "menu_tiles"
  ],
  "menus": {
    "collection": true,
    "factory": true,
    "checkin_prepare": true,
    "tank_change": false,
    "first_weight": false
  }
}
```

### 5.3 ตัวเลือก B — ตารางแยก `tb_mobile_home_layout`

ใช้เมื่อต้องการ **mobile layout ไม่ sync กับ web dashboard** (เช่น role เห็น mobile ชุด `driver_field` แต่เว็บใช้ `default`)

| ตาราง | หน้าที่ |
|-------|--------|
| `tb_mobile_home_layout` | id, code, name, layout_json, inactive |
| `tb_role_mobile_home` | role_id, layout_id, is_default |

**แนะนำเริ่มด้วย A** ถ้า mapping 1:1 กับ web พอ; เปลี่ยน B ถ้า UAT พบว่า mobile ต้องยืดหยุ่นกว่าเว็บ

### 5.4 Seed เริ่มต้น (สอดคล้อง web)

| Role (ตัวอย่าง) | Layout `code` | เมนูที่เปิด (ตัวอย่าง) |
|-----------------|---------------|------------------------|
| Admin | `admin` | ทั้ง 5 (subject to global) |
| Manager | `executive` | collection (read), factory — **ไม่** first_weight |
| Driver / เก็บขน | `operations` | collection, factory, checkin_prepare |
| Factory staff | `default` | factory, checkin_prepare |
| อื่น ๆ | `default` | ตามที่ admin ติ๊ก |

---

## 6. API และ Backend

### 6.1 ขยาย `GET /api/mobile/config` (auth)

เพิ่มใน response (ร่าง):

```json
{
  "home_layout": {
    "code": "operations",
    "name": "แดชบอร์ดปฏิบัติการ",
    "widgets": ["server_clock", "employee_profile", "collection_stats", "menu_tiles"],
    "menus": {
      "collection": true,
      "factory": true,
      "checkin_prepare": true,
      "tank_change": false,
      "first_weight": true
    }
  }
}
```

**Resolve logic (ร่าง):** `MobileHomeLayoutResolver` — คล้าย `DashboardAccessResolver`:

1. โหลด role ของ user → union layout จาก pivot
2. Admin → default `admin` หรือ preview (ทางเลือก)
3. หลาย layout → ใช้ `is_default` จาก pivot
4. **Merge menus:** `effective_menu[key] = global_enabled[key] && layout.menus[key]`

### 6.2 Service ใหม่ (ร่าง)

| Class | หน้าที่ |
|-------|---------|
| `MobileHomeLayoutResolver` | allowed + active layout ต่อ user |
| `MobileHomeLayoutService` | อ่าน/ parse JSON, seed defaults |
| `MobileMenuGate` (หรือขยาย `MobileRemoteConfigService`) | รวม global + layout → payload ให้แอป |

### 6.3 Enforce API โมดูล (เฟส 2 — สำคัญ)

| API / โมดูล | ตรวจ |
|-------------|------|
| `mobiletransection/hos`, `fac` | role มี `collection` / `factory` |
| `firstweight/*` | `first_weight` |
| `requestchange/*` | `tank_change` |
| check-in flow | `checkin_prepare` |

Middleware หรือ policy ต้น `MobileCollectionListController` — คืน 403 + ข้อความไทย

---

## 7. หน้า Web Admin

### 7.1 ตั้งค่าแอปมือถือ (`/settings/mobile`) — **หลัก**

| แท็บ | รายละเอียด |
|------|------------|
| **เมนู (ทั้งระบบ)** | Master switch ปิดทั้งองค์กร |
| **Home ตามบทบาท** | เลือกบทบาท → ติ๊ก widget + เมนู 5 ปุ่ม · บันทึกลง pivot แดชบอร์ดหลักของบทบาท |

หน้า `/roles/{id}/edit` ยังใช้มอบ **แดชบอร์ด** (ชุด layout preset) — มีลิงก์ไปแท็บ Home ตามบทบาท

### 7.2 `/settings/mobile` — **global เท่านั้น**

คงแท็บเมนูปัจจุบันเป็น **master switch** + คำอธิบายว่า「การมองเห็นจริง = เปิดที่นี่ **และ** เปิดใช้ใน role」

### 7.3 (ทางเลือก v2) หน้า `/users/{id}/edit`

Override เมนูราย user — เฉพาะเมื่อมี business case (เช่น พนักงานทดลอง) — **ไม่ใส่ MVP**

---

## 8. แอป Flutter (ร่าง)

### 8.1 ไฟล์หลัก

| ไฟล์ | การเปลี่ยน |
|------|-----------|
| `models/mobile_remote_config.dart` | เพิ่ม `MobileHomeLayout` |
| `utils/mobile_app_policy.dart` | `isMenuEnabled` ← global **AND** `home_layout.menus` |
| `home1.dart` | render widget ตาม `home_layout.widgets` |
| `home_menu.dart` | ไม่ hardcode ลำดับทั้ง 5 — อ่านจาก config + ลำดับคงที่ใน code |
| `widgets/home_collection_stats_panel.dart` | ใช้บน Home เมื่อ layout มี `collection_stats` |

### 8.2 Flow

```mermaid
flowchart TD
    A[Login สำเร็จ] --> B[GET /api/mobile/config]
    B --> C[เก็บ home_layout + features]
    C --> D[MyHome build]
    D --> E{widget ใน layout?}
    E -->|collection_stats| F[HomeCollectionStatsPanel]
    E -->|menu_tiles| G[HomeMainMenuColumn filtered]
    G --> H{isMenuEnabled key}
    H -->|global AND role| I[แสดง TesHomeMenuTile]
```

### 8.3 Pull-to-refresh

มีอยู่แล้ว — หลัง refresh config ต้อง `setState` ให้เมนู/widget อัปเดต (มี `ListenableBuilder` บางส่วน — ขยายให้ครบ)

---

## 9. แผน implement เป็นขั้น

| เฟส | ขอบเขต | ผลลัพธ์ | ประมาณ |
|-----|--------|----------|--------|
| **M0** | เอกสาร + seed JSON บน dashboard ที่มี | ทีม lock spec | 0.5 วัน |
| **M1** | Migration `mobile_layout_json` + Resolver + API field `home_layout` | แอปรับ config ได้ (ยัง UI เดิม + log) | 1–2 วัน |
| **M2** | UI `/settings/mobile` แท็บ Home ตามบทบาท | Admin ตั้งค่า role ได้ | ✅ |
| **M3** | Flutter: filter เมนู + widget บน Home + stats บน Home | ตรง requirement R1–R2 | 2 วัน |
| **M4** | API enforce โมดูล + tests | ปิดเมนูแล้วเรียก API ไม่ได้ | ✅ |
| **M5** | Executive stats scope (`work_routes`) | KPI ผู้บริหารบนมือถือ | ✅ |

**รวม MVP (M0–M4):** ~6–8 วัน · **M5** แยกถ้าต้อง KPI ผู้บริหารบนมือถือ

### ลำดับ PR แนะนำ

```
PR-M1  DB + MobileHomeLayoutResolver + API
PR-M2  Web roles UI
PR-M3  Flutter home (depends M1)
PR-M4  API gates (depends M1)
PR-M5  Executive stats (optional)
```

---

## 10. เกณฑ์ยอมรับ (Acceptance)

- [ ] Role A กับ Role B เห็น **ชุดปุ่มไม่เหมือนกัน** (เมื่อ admin ตั้งต่างกัน)
- [ ] ปิดเมนู global ที่ `/settings/mobile` → **ทุก role** ไม่เห็นปุ่มนั้น
- [ ] ปิดเมนูใน role แต่ global เปิด → user role นั้น **ไม่เห็น** ปุ่ม
- [ ] Layout `operations` แสดง KPI บน Home; layout `default` อาจไม่แสดง
- [ ] เปลี่ยน role ของ user → หลัง login/config refresh เมนูเปลี่ยนตาม
- [ ] (M4) เรียก API โมดูลที่ปิด → 403 พร้อมข้อความชัด
- [ ] Admin mobile login ยังใช้งานได้ตาม layout `admin`

---

## 11. ความเสี่ยงและข้อตัดสินใจ

| หัวข้อ | ทางเลือก | แนะนำ |
|--------|----------|--------|
| ใช้ `tb_dashboards` เดียว vs ตารางใหม่ | A vs B §5 | **A** ก่อน — pivot เดียวกับเว็บ |
| KPI ผู้บริหารบนมือถือ | ทำเต็ม vs แค่ operations | MVP: **operations + default**; executive KPI ใน M5 |
| เมนู legacy (`HomeExtraMenuTiles`) | รวมในระบบ config ไหม | **v2** — damage, setposition ยังไม่ใน 5 ปุ่มหลัก |
| สลับ layout หลายชุดต่อ user | เหมือน web dropdown | **v2** — MVP ใช้ default ต่อ role |

---

## 12. อัปเดตเอกสารอื่น (เมื่อ implement)

| เอกสาร | การเปลี่ยน |
|--------|-----------|
| [`PLAN_ROLE_BASED_DASHBOARD.md`](./PLAN_ROLE_BASED_DASHBOARD.md) §1.3 | ย้าย mobile จาก「นอกขอบเขต」→ อ้างอิงเอกสารนี้ |
| [`MOBILE_REMOTE_CONFIG_PLAN.md`](./MOBILE_REMOTE_CONFIG_PLAN.md) §4.4 | ระบุว่าเมนูมี **ชั้น role** เพิ่มจาก global |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | § `home_layout` ใน `/api/mobile/config` |
| [`MOBILE_MIGRATION_REMAINING_CHECKLIST.md`](./MOBILE_MIGRATION_REMAINING_CHECKLIST.md) | เพิ่ม checklist M1–M5 |

---

## 13. ประวัติเอกสาร

| วันที่ | รายการ |
|--------|--------|
| 2026-06-08 | ร่างแผน — role-based mobile home, เมนู 5 ปุ่มต่อ role, อ้างอิง web dashboard |
