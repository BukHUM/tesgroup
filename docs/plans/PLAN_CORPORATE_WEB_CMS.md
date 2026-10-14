# แผนพัฒนา Corporate Web + CMS (ต่อจาก WTMS)

> **เอกสารพัฒนาหลัก (implement):** [`CORPORATE_WEB_DEVELOPMENT.md`](./CORPORATE_WEB_DEVELOPMENT.md)  
> รองรับ **path prefix** (`CORPORATE_PUBLIC_PREFIX`) และ/หรือ **โดเมนแยก** (`CORPORATE_PUBLIC_DOMAIN`) — รายละเอียด ENV อยู่ในเอกสารพัฒนาหลัก

**อัปเดต:** ก.ค. 2026  
**สถานะ:** C1–C3 พื้นฐานพร้อม — ดู progress ใน `CORPORATE_WEB_DEVELOPMENT.md`  
**ขอบเขต:** เว็บสาธารณะ (prefix/โดเมนตั้งค่าได้) + CMS สำหรับทีมเนื้อหา (แยกสิทธิ์จากผู้ใช้ WTMS)  
**Mockup อ้างอิง:** `corporate-web/mockup/` · [`PLAN_CORPORATE_WEB_MOCKUP.md`](./PLAN_CORPORATE_WEB_MOCKUP.md) · [`DESIGN.md`](../corporate-web/mockup/DESIGN.md)

---

## สารบัญ

1. [สรุปผู้บริหาร](#1-สรุปผู้บริหาร)
2. [สถาปัตยกรรมและโดเมน](#2-สถาปัตยกรรมและโดเมน)
3. [สิ่งที่ต้องติดตั้ง (Packages)](#3-สิ่งที่ต้องติดตั้ง-packages)
4. [ผู้ใช้ CMS และสิทธิ์](#4-ผู้ใช้-cms-และสิทธิ์)
5. [โมเดลข้อมูล (Database)](#5-โมเดลข้อมูล-database)
6. [สถิติสาธารณะจาก WTMS](#6-สถิติสาธารณะจาก-wtms)
7. [แผนงานตาม Phase](#7-แผนงานตาม-phase)
8. [โครงสร้างโค้ดใน Repo](#8-โครงสร้างโค้ดใน-repo)
9. [Infrastructure และ ENV](#9-infrastructure-และ-env)
10. [ความปลอดภัย](#10-ความปลอดภัย)
11. [การทดสอบ](#11-การทดสอบ)
12. [เกณฑ์เริ่มงาน / ปิดงาน](#12-เกณฑ์เริ่มงาน--ปิดงาน)
13. [ความเสี่ยงและสิ่งที่ไม่ทำในเฟสแรก](#13-ความเสี่ยงและสิ่งที่ไม่ทำในเฟสแรก)

---

## 1. สรุปผู้บริหาร

| รายการ | การตัดสินใจ |
|--------|-------------|
| **Stack** | Laravel 13 + Blade (หน้าสาธารณะ) + **Filament** (CMS admin) — อยู่ **repo / แอปเดียวกับ WTMS** |
| **โดเมน** | `wtms.thaien.co.th` = ระบบขนส่ง · `www.thaien.co.th` = corporate สาธารณะ |
| **ผู้ใช้ CMS** | ใช้ตาราง `tb_users` เดิม + **บทบาท (Role) ใหม่** — ไม่สร้างระบบ login แยก |
| **เมื่อไหร่เริ่ม** | หลัง WTMS ปิด milestone หลัก (ดู [§12](#12-เกณฑ์เริ่มงาน--ปิดงาน)) |
| **Mockup** | นำ `corporate-web/mockup/` → Blade + asset pipeline (Vite/Tailwind build) |
| **สถิติหน้าบ้าน** | ดึงจาก WTMS ผ่าน `CorporatePublicStatsService` + cache — มี override ใน CMS ได้ |

**หลักการ:** CMS เป็นส่วนเสริม — **ห้ามกระทบ** API มือถือ, portal โรงพยาบาล, และ flow ขนส่งที่ทำงานอยู่

---

## 2. สถาปัตยกรรมและโดเมน

```
                    ┌─────────────────────────────────────┐
                    │     Laravel App (tesgroup)          │
                    │     public/index.php                │
                    └─────────────────────────────────────┘
                           │                    │
              wtms.thaien.co.th          www.thaien.co.th
                           │                    │
         ┌─────────────────┴──┐    ┌──────────┴──────────────┐
         │ WTMS (เดิม)          │    │ Corporate (ใหม่)        │
         │ · /login             │    │ · / (landing)           │
         │ · /transactions      │    │ · /news                 │
         │ · /portal/*          │    │ · /news/{slug}          │
         │ · /api/*             │    │ · /contact (ฟอร์ม)      │
         │ · /cms (Filament) ◄──┼────┤   (อ่าน DB เดียวกัน)   │
         └──────────────────────┘    └─────────────────────────┘
```

| URL | ผู้เข้าถึง | หมายเหตุ |
|-----|-----------|----------|
| `https://wtms.thaien.co.th` | พนักงาน / แอดมิน WTMS | `APP_URL` หลัก · mobile API |
| `https://wtms.thaien.co.th/cms` | ทีม CMS เท่านั้น | Filament panel (path แนะนำ — หลีกเลี่ยง `/admin` ที่ feedback ใช้ย่อย) |
| `https://www.thaien.co.th` | สาธารณะ | ไม่ต้อง login |
| `https://thaien.co.th` | redirect → `www` | DNS + Nginx |

**สำคัญ:** `APP_URL` ใน `.env` ยังชี้ **WTMS** — อย่าเปลี่ยนเป็น `www` เพื่อไม่ให้ signed URL / LINE / mobile พัง

เพิ่มใน `config/corporate.php`:

```php
'url' => env('CORPORATE_URL', 'https://www.thaien.co.th'),
'cms_path' => env('CORPORATE_CMS_PATH', 'cms'),
```

---

## 3. สิ่งที่ต้องติดตั้ง (Packages)

### 3.1 Composer (บังคับ / แนะนำ)

| Package | ใช้ทำอะไร | หมายเหตุ |
|---------|-----------|----------|
| `filament/filament` | Admin CMS (CRUD ข่าว, FAQ, media) | ตรวจสอบความเข้ากันกับ Laravel 13 ตอนติดตั้งจริง |
| `spatie/laravel-sluggable` | slug ข่าว (`/news/{slug}`) | เบา ใช้บ่อย |
| `spatie/laravel-medialibrary` *(แนะนำ)* | อัปโหลดรูปข่าว / โลโก้พันธมิตร | หรือใช้ `Storage` + คอลัมน์ path เองในเฟสแรก |

```bash
composer require filament/filament:"^3.3" -W
composer require spatie/laravel-sluggable
# composer require spatie/laravel-medialibrary  # เปิดเมื่อต้องการ media จริงจัง
php artisan filament:install --panels
```

> **หมายเหตุ:** เวอร์ชัน Filament ให้ lock ตอนเริ่มโปรเจกต์จริง — Laravel 13 อาจต้องใช้ Filament รุ่นล่าสุดที่รองรับ

### 3.2 NPM (Frontend production)

| รายการ | เหตุผล |
|--------|--------|
| Tailwind CSS **build** (มี Vite อยู่แล้วใน repo) | เลิก CDN จาก mockup |
| คัดลอก design tokens จาก `assets/styles.css` → `@theme` / CSS variables | คง `--nav-active-*`, `--border-ui` |

```bash
npm install -D tailwindcss @tailwindcss/vite
# ปรับ vite.config.js + resources/css/corporate.css
npm run build
```

### 3.3 ไม่ต้องติดตั้ง

| ไม่ใช้ | เหตุผล |
|-------|--------|
| WordPress | stack เดียวกับ WTMS เพียงพอ |
| ตาราง user แยก | ซ้ำซ้อนกับ `tb_users` + Role |
| Spatie Permission แยก | มี `web_permissions` ใน `tb_roles` อยู่แล้ว — **ขยาย config เดิม** |

---

## 4. ผู้ใช้ CMS และสิทธิ์

### 4.1 หลักการ

- ผู้ใช้ CMS = แถวใน **`tb_users`** (หรือชื่อตาราง users ปัจจุบัน)
- แยกจากพนักงานขนส่งด้วย **Role** ไม่ใช่แอปคนละตัว
- `allow_mobile_login = false` เสมอสำหรับ role CMS
- `allow_web_login = true` เฉพาะ role ที่เข้า Filament ได้
- **ห้าม**ให้ role CMS มีสิทธิ์ WTMS (`transactions`, `hospitals`, …)

### 4.2 บทบาทที่แนะนำ

| Role | hierarchy_level | สิทธิ์ CMS | WTMS |
|------|-----------------|----------|------|
| **Corporate Admin** | 2000 | ทุกอย่างใน CMS + จัดการผู้ใช้ CMS | ไม่มี |
| **Content Editor** | 1500 | ข่าว, FAQ, โลโก้พันธมิตร | ไม่มี |
| **Lead Viewer** | 1000 | อ่านใบขอราคา / export | ไม่มี |

### 4.3 คีย์ `web_permissions` ใหม่

เพิ่มกลุ่มใน `config/web_permissions.php`:

```php
'corporate_cms' => [
    'label' => 'เว็บไซต์บริษัท (CMS)',
    'permissions' => [
        'cms_access',           // เข้า Filament panel ได้
        'cms_news',
        'cms_faq',
        'cms_partners',         // โลโก้ trust bar
        'cms_pages',            // ข้อความ section (optional เฟส 2)
        'cms_leads',            // ใบขอราคา
        'cms_users',            // จัดการเฉพาะ user ที่มี cms_* (จำกัดมาก)
        'cms_publish',          // เผยแพร่ / ถอนเผยแพร่
    ],
],
```

### 4.4 การเชื่อม Filament กับ User เดิม

ใน `User` model เพิ่ม:

```php
public function canAccessPanel(\Filament\Panel $panel): bool
{
    if ($panel->getId() !== 'cms') {
        return false;
    }
    return $this->canLoginWeb() && $this->hasWebPermission('cms_access');
}
```

Filament panel config:

- `id('cms')`
- `path('cms')` — URL จริง: `https://wtms.thaien.co.th/cms`
- `domain('wtms.thaien.co.th')` *(แนะนำ — ห้ามเปิด CMS บน www)*

### 4.5 การสร้าง user ทีม CMS (ขั้นตอนปฏิบัติ)

1. Admin WTMS สร้าง user ในเมนู **พนักงาน** (หรือ seeder เฉพาะ staging)
2. มอบ Role **Content Editor** เท่านั้น — ไม่มอบ Admin WTMS
3. ตั้งรหัสผ่าน · บังคับเปลี่ยนรหัสครั้งแรก (optional เฟส 2)
4. ส่งลิงก์ `https://wtms.thaien.co.th/cms` + คู่มือ 1 หน้า

**Seeder แนะนำ:** `CorporateCmsRoleSeeder` + user ทดสอบ `cms.editor@thaien.co.th` (staging เท่านั้น)

---

## 5. โมเดลข้อมูล (Database)

### 5.1 ตารางหลัก (เฟส 1 — ตรง mockup)

| ตาราง | ฟิลด์สำคัญ | หมายเหตุ |
|-------|-----------|----------|
| `corporate_posts` | title, slug, excerpt, body, cover_path, published_at, status (draft/published), locale | ข่าว |
| `corporate_faqs` | question, answer, sort_order, is_published | FAQ |
| `corporate_partners` | name, logo_path, sort_order, is_published | Trust logos |
| `corporate_contact_leads` | name, organization, email, message, ip, read_at | จากฟอร์มขอใบเสนอราคา |
| `corporate_site_settings` | key, value (JSON) | เบอร์โทร, LINE, hero text — optional เฟส 1 ใช้ config แทนได้ |

### 5.2 เฟส 2 (ถ้าต้องการแก้ copy เองโดยไม่ deploy)

| ตาราง | ใช้กับ |
|-------|--------|
| `corporate_page_sections` | key (`hero`, `about`, `services`) + JSON blocks |
| `corporate_media` | คลังรูป (ถ้าใช้ medialibrary) |

### 5.3 Migration policy

- ใช้ migration ใหม่เท่านั้น — **ห้าม** `migrate:fresh` บน DB production
- ทดสอบบน `tesgroup_test` / sqlite ตาม [`TESTING_DATABASE_SAFETY.md`](./TESTING_DATABASE_SAFETY.md)

---

## 6. สถิติสาธารณะจาก WTMS

หน้า corporate แสดงตัวเลขจริงจาก WTMS แบบ **สองชั้น** — ไม่ยัดทุกอย่างบนหน้าแรก

| ชั้น | Mockup | Production |
|------|--------|------------|
| **สรุปหน้าแรก** | `index.html#stats` — 4 ตัวเลข + ลิงก์ | `CorporatePublicStatsService::summary()` |
| **ภาพรวมเต็ม** | `operations.html` — live + กราฟ | `CorporateOperationsDashboardService` + Chart.js/Apex |

### 6.1 หลักการ

| หลักการ | รายละเอียด |
|---------|------------|
| **สองชั้น** | หน้าแรก = 4 ตัวเลขสร้างความเชื่อถือ · `/operations` = รายละเอียด + กราฟ |
| **อ่านอย่างเดียว** | หน้า `www` query aggregate จาก WTMS — ไม่เขียนกลับ |
| **Cache แยกชั้น** | สรุป cache 1 ชม. · live วันนี้ cache 5 นาที |
| **Hybrid** | ตัวเลขบางรายการจาก DB จริง · บางรายการจาก config/CMS override |
| **ปัดเศษการตลาด** | ปัดลงเป็นหลักสิบ/ร้อย — ไม่โชว์เลขเป๊ะ ๆ |
| **ไม่เปิดเผยรายละเอียด** | ไม่แสดงชื่อลูกค้า เส้นทาง รายได้ ตำแหน่งรถ หรือ overdue รายรายการ |

### 6.2 สิ่งที่แสดงได้ vs ห้ามแสดงสาธารณะ

| แสดงได้ (สรุป/ปัดเศษ) | ห้ามแสดงบน www |
|------------------------|----------------|
| กำลังขนส่ง / สำเร็จวันนี้ (รวม) | ชื่อ รพ. / โรงงานรายแห่ง |
| อัตราสำเร็จวันนี้ (%) | รายได้ / ใบแจ้งหนี้ |
| รถออกปฏิบัติการ (จำนวนปัด) | ทะเบียนรถ / ตำแหน่ง GPS |
| ตันขยะวันนี้ / เดือน / ปี (รวม) | สายงานละเอียด / แผนที่เส้นทาง |
| กราฟเที่ยวรายเดือน (6–12 เดือน) | ลูกค้าใหม่รายชื่อ / สัญญาใกล้หมด |
| สัดส่วนภูมิภาค (%) | จำนวน overdue รายสาย |
| สัดส่วนประเภทลูกค้า (%) | พนักงานรายคน / performance รายคน |

### 6.3 แผนที่ข้อมูล (WTMS → หน้าบ้าน)

**หน้าแรก (`publicStatsSummary` — 4 รายการ)**

| คีย์ | แหล่ง WTMS |
|------|------------|
| `years_experience` | `config('corporate.founded_year')` |
| `active_customers` | `Hospital::active()->count()` ปัดเศษ |
| `fleet_vehicles` | `Car::active()->excludingSentinel()->count()` |
| `active_staff` | `User::active()` + กรอง role ปฏิบัติการ |

**หน้า `/operations` — สถานะวันนี้ (cache 5 นาที)**

| คีย์ | แหล่ง WTMS |
|------|------------|
| `in_progress` | `DashboardStatsService::forPeriod('today')['in_progress']` |
| `completed_today` | `...['completed']` |
| `scheduled_today` | `...['pending']` |
| `completion_rate` | `...['completion_rate']` |
| `active_vehicles_today` | `FactoryTruckOperationsService::countActiveTrucks($today)` ปัดเศษ |
| `waste_tons_today` | `total_weight_completed` วันนี้ / 1000 ปัด |

**หน้า `/operations` — กราฟ (cache 1 ชม.)**

| กราฟ | แหล่ง |
|------|-------|
| เที่ยวรายเดือน | aggregate `completed` 6 เดือนย้อนหลัง |
| ตันรายเดือน | `total_weight_completed` รายเดือน |
| สัดส่วนภูมิภาค | % จาก `route_parent_zone_id` → region (ไม่แสดงชื่อลูกค้า) |
| ประเภทลูกค้า | % จาก `hospital_type_id` รวม |

### 6.4 Services ที่แนะนำ

```
app/Services/Corporate/CorporatePublicStatsService.php      → summary หน้าแรก
app/Services/Corporate/CorporateOperationsDashboardService.php → /operations
```

```php
// HomeController
$statsSummary = app(CorporatePublicStatsService::class)->summary();

// OperationsController@index
$dashboard = app(CorporateOperationsDashboardService::class)->forPublicPage();
```

Blade partials:

- `corporate/partials/stats-teaser.blade.php` — `#stats`
- `corporate/operations/index.blade.php` — หน้าเต็ม + Chart.js (build ผ่าน Vite)

Route: `GET /operations` บนโดเมน `www` เท่านั้น

### 6.5 Override ผ่าน CMS (ไม่บังคับเฟส 1)

เก็บใน `corporate_site_settings` หรือ Filament **Settings** page:

| key | ใช้เมื่อ |
|-----|----------|
| `stat_override_active_customers` | ทีมการตลาดต้องการโชว์เลขปัดแล้ว (เช่น 500+) แทนค่า DB จริงชั่วคราว |
| `stat_visible_keys` | เปิด/ปิดการ์ดแต่ละใบบนหน้าแรก |
| `founded_year` | ปีก่อตั้ง (default ใน `config/corporate.php`) |

ลำดับความสำคัญ: **CMS override** → **คำนวณจาก WTMS** → **ค่า default ใน config**

### 6.6 Cache invalidation

| Cache key | TTL | เนื้อหา |
|-----------|-----|---------|
| `corporate_stats_summary_v1` | 1 ชม. | 4 ตัวเลขหน้าแรก |
| `corporate_ops_live_v1` | 5 นาที | สถานะวันนี้ |
| `corporate_ops_charts_v1` | 1 ชม. | ข้อมูลกราฟ |

- Artisan `corporate:refresh-stats` — cron รายชั่วโมง
- Live cache refresh บ่อยกว่าโดย scheduler ทุก 5 นาที (optional)

### 6.7 งานใน Phase

| Phase | งาน |
|-------|-----|
| **C1** | `CorporatePublicStatsService` + `CorporateOperationsDashboardService` |
| **C3** | Blade `#stats` + หน้า `/operations` + Chart.js |
| **C4** | Feature test ทั้งสองชั้น · ไม่ leak ข้อมูลละเอียด |

### 6.8 สิ่งที่ต้องตกลงกับทีมการตลาดก่อน go-live

- [ ] 4 ตัวเลขบนหน้าแรก (ตาม mockup หรือปรับ)
- [ ] รายการ live / กราฟบน `/operations`
- [ ] ปีก่อตั้ง (`CORPORATE_FOUNDED_YEAR`) และนโยบายปัดเศษ
- [ ] stat ใด **ห้าม**โชว์สาธารณะ

---

## 7. แผนงานตาม Phase

> **Gate:** เริ่ม Phase C1 ได้เมื่อ WTMS ผ่านเกณฑ์ [§12](#12-เกณฑ์เริ่มงาน--ปิดงาน)

### Phase C0 — เตรียมความพร้อม (ก่อนเขียน CMS)

| # | งาน | ผลลัพธ์ |
|---|-----|---------|
| C0.1 | Freeze mockup — sign-off จากทีมการตลาด | `corporate-web/mockup/` เป็น baseline |
| C0.2 | Lock โดเมน + SSL + Nginx server block สำหรับ `www` | redirect `thaien.co.th` → `www` |
| C0.3 | Component inventory จาก mockup → รายการ Blade partials | ปิด PLAN 5.3 |
| C0.4 | เอกสาร role CMS + รายชื่อ user ทีมแรก | ตารางใน §4 |

### Phase C1 — Foundation (สัปดาห์ 1–2)

| # | งาน | รายละเอียด |
|---|-----|------------|
| C1.1 | `config/corporate.php` + ENV | `CORPORATE_URL`, `CORPORATE_CMS_PATH` |
| C1.2 | `routes/corporate.php` + `Route::domain()` | แยก route สาธารณะบน `www` |
| C1.3 | ติดตั้ง Filament panel `cms` | domain = wtms only |
| C1.4 | Migration ตาราง §5.1 | |
| C1.5 | `CorporateCmsRoleSeeder` | 3 roles + permissions |
| C1.6 | `User::canAccessPanel()` | |
| C1.7 | Vite + Tailwind build สำหรับ corporate CSS | ย้ายจาก mockup CDN |
| C1.8 | `CorporatePublicStatsService` + cache + config | ดู [§6](#6-สถิติสาธารณะจาก-wtms) |

**Exit:** เข้า `/cms` ด้วย user CMS ได้ · หน้า `www` แสดง skeleton Blade ว่าง

### Phase C2 — CMS Admin (สัปดาห์ 2–4)

| # | งาน | Filament Resource |
|---|-----|-----------------|
| C2.1 | CRUD ข่าว | `PostResource` — draft/publish, slug, รูปปก |
| C2.2 | CRUD FAQ | `FaqResource` — เรียงลำดับ |
| C2.3 | CRUD พันธมิตร | `PartnerResource` — อัปโหลดโลง |
| C2.4 | รายการใบขอราคา | `ContactLeadResource` — อ่านอย่างเดียว + mark read |
| C2.5 | Policy ต่อ resource | เช็ค `cms_news`, `cms_publish` ฯลฯ |
| C2.6 | Audit log ขั้นต่ำ | `created_by` / `updated_by` บน posts |

**Exit:** ทีม CMS สร้างข่าวทดสอบบน staging ได้โดยไม่แตะ WTMS

### Phase C3 — หน้าสาธารณะ (สัปดาห์ 4–6)

| # | งาน | อ้างอิง mockup |
|---|-----|----------------|
| C3.1 | Layout `corporate/layouts/app.blade.php` | nav, footer, search modal |
| C3.2 | หน้าแรก (single page sections) | `#stats` teaser + `$statsSummary` |
| C3.3 | `/operations` dashboard | `operations.html` + Chart.js + live cache |
| C3.4 | `/news` + `/news/{slug}` | `news.html`, `news-detail.html` |
| C3.5 | ฟอร์มติดต่อ → `corporate_contact_leads` + แจ้งอีเมล | `quote-form-panel` |
| C3.6 | ค้นหา (server-side หรือ JSON index) | แทน `site-data.js` static |
| C3.7 | SEO: meta, OG, sitemap | |
| C3.8 | ย้าย asset mockup → `public/build` / `storage` | |

**Exit:** `www.thaien.co.th` ตรง mockup ≥95% · ข่าวจาก DB

### Phase C4 — QA, ความปลอดภัย, Go-live

| # | งาน |
|---|-----|
| C4.1 | Feature tests — corporate routes, form, permissions |
| C4.2 | Dusk smoke — หน้าแรก, ข่าว, ฟอร์ม (ดู `LARAVEL_DUSK.md`) |
| C4.3 | Rate limit ฟอร์มติดต่อ + honeypot |
| C4.4 | Backup ตาราง `corporate_*` |
| C4.5 | คู่มือ CMS ภาษาไทย (PDF/Notion) สำหรับทีมการตลาด |
| C4.6 | Go-live checklist DNS + cache |

---

## 8. โครงสร้างโค้ดใน Repo

```
app/
  Filament/
    Resources/          # PostResource, FaqResource, ...
  Services/
    Corporate/
      CorporatePublicStatsService.php
      CorporateOperationsDashboardService.php
  Http/
    Controllers/
      Corporate/        # HomeController, NewsController, ContactController
    Middleware/
      EnsureCorporateDomain.php
  Models/
    Corporate/          # Post, Faq, Partner, ContactLead
config/
  corporate.php
  web_permissions.php   # + กลุ่ม corporate_cms
database/
  migrations/           # corporate_* tables
  seeders/
    CorporateCmsRoleSeeder.php
resources/
  views/
    corporate/          # Blade จาก mockup
  css/
    corporate.css       # จาก mockup/styles.css
routes/
  corporate.php         # domain www
  web.php               # wtms (เดิม)
```

**Mockup folder:** เก็บเป็น archive อ้างอิง — production ใช้ Blade ไม่ serve static `corporate-web/mockup/` บน production

---

## 9. Infrastructure และ ENV

### 8.1 Nginx (ตัวอย่าง)

```nginx
# WTMS + CMS admin
server {
    server_name wtms.thaien.co.th;
    root /www/wwwroot/tesgroup/public;
    # ...
}

# Corporate public
server {
    server_name www.thaien.co.th thaien.co.th;
    root /www/wwwroot/tesgroup/public;
    # ...
}
```

ทั้งคู่ชี้ `public/` เดียวกัน — Laravel แยกด้วย `Request::getHost()`

### 8.2 ENV เพิ่ม

```env
APP_URL=https://wtms.thaien.co.th

CORPORATE_URL=https://www.thaien.co.th
CORPORATE_CMS_PATH=cms
CORPORATE_CONTACT_NOTIFY=mk-center@thaien.co.th
```

### 8.3 Cache

- หน้า corporate สาธารณะ: `view:cache` + HTTP cache header สำหรับ static assets
- ข่าว: invalidate cache เมื่อ publish จาก Filament (event listener)

---

## 10. ความปลอดภัย

| หัวข้อ | แนวทาง |
|--------|--------|
| แยกสิทธิ์ CMS / WTMS | Policy + `web_permissions` — ทดสอบว่า Content Editor เข้า `/transactions` ไม่ได้ |
| Filament เฉพาะโดเมน wtms | `->domain(config('app.url host'))` |
| ฟอร์มสาธารณะ | throttle, CSRF, validation, ไม่เก็บ PII เกินจำเป็น |
| อัปโหลดรูป | mime whitelist, ขนาดสูงสุด, เก็บนอก `public` ถ้าเป็นไปได้ |
| Session | โดเมนละ cookie — CMS staff login บน wtms ไม่แชร์กับ www |

---

## 11. การทดสอบ

| ชั้น | รายการ |
|------|--------|
| Unit | Slug generation, publish scope, permissions |
| Feature | `POST /contact` บน www · CMS user 403 บน WTMS routes |
| Manual | ทีมการตลาดลองสร้างข่าว end-to-end |
| Dusk | หน้าแรก + ข่าว + ฟอร์ม (optional แต่แนะนำก่อน go-live) |

```bash
php artisan test --filter=Corporate
```

---

## 12. เกณฑ์เริ่มงาน / ปิดงาน

### เริ่ม Phase C1 เมื่อ (อย่างน้อย)

- [ ] WTMS milestone หลักปิดตามแผนทีม (ไม่มี blocker P0/P1)
- [ ] Staging WTMS ใช้งานได้ครบ flow หลัก
- [ ] ทีมส่งรายชื่อ user CMS + บทบาท (§4)
- [ ] DNS `www.thaien.co.th` พร้อม (หรือมีแผนวันชัด)

### ปิดโครงการ Corporate + CMS เมื่อ

- [ ] `www.thaien.co.th` live ตรง mockup ที่ sign-off
- [ ] ทีม CMS สร้าง/แก้ข่าวและ FAQ เองได้
- [ ] ฟอร์มขอใบเสนอราคาเข้า DB + แจ้งอีเมล
- [ ] ไม่มี regression บน WTMS / mobile API / portal
- [ ] มีคู่มือผู้ใช้ CMS

---

## 13. ความเสี่ยงและสิ่งที่ไม่ทำในเฟสแรก

| ความเสี่ยง | การลด |
|-----------|--------|
| Filament ชน Laravel 13 | PoC ติดตั้งบน branch แยกก่อน merge |
| `APP_URL` สับสน | แยก `CORPORATE_URL` ชัดเจน |
| CMS user เห็นเมนู WTMS | Role ไม่มีสิทธิ์ WTMS + redirect หลัง login |
| เนื้อหา section ทุกจุดแก้ใน CMS | เฟส 1 ใช้ Blade hardcode ยกเว้นข่าว/FAQ/โลโก้ |

**ไม่ทำในเฟสแรก (ยกเลี่ยง scope creep):**

- หลายภาษา (EN/TH)
- Page builder แบบ drag-and-drop
- Blog comment / member login บน www
- WordPress migration
- แยก database คนละ instance

---

## ประมาณระยะเวลา (หลัง WTMS เสร็จ)

| Phase | ระยะเวลาโดยประมาณ |
|-------|-------------------|
| C0 | 3–5 วัน |
| C1 | 1–2 สัปดาห์ |
| C2 | 1–2 สัปดาห์ |
| C3 | 2–3 สัปดาห์ |
| C4 | 1 สัปดาห์ |
| **รวม** | **~6–9 สัปดาห์** (1 dev + review ทีมการตลาด) |

---

## เอกสารอ้างอิง

| เอกสาร | ความสัมพันธ์ |
|--------|--------------|
| [`PLAN_CORPORATE_WEB_MOCKUP.md`](./PLAN_CORPORATE_WEB_MOCKUP.md) | Mockup ที่ implement ใน C3 |
| [`corporate-web/mockup/DESIGN.md`](../corporate-web/mockup/DESIGN.md) | Design tokens |
| [`config/web_permissions.php`](../config/web_permissions.php) | ขยายสิทธิ์ CMS |
| [`docs/LARAVEL_DUSK.md`](./LARAVEL_DUSK.md) | Browser test |
| [`docs/TESTING_DATABASE_SAFETY.md`](./TESTING_DATABASE_SAFETY.md) | ความปลอดภัย DB ตอน test |

---

## ประวัติการแก้ไข

| วันที่ | การเปลี่ยนแปลง |
|--------|----------------|
| มิ.ย. 2026 | สร้างแผน CMS ต่อจาก WTMS · โดเมน wtms/www · Filament · Role CMS แยก |
| มิ.ย. 2026 | เพิ่ม §6 สถิติสาธารณะจาก WTMS · mockup `#stats` |
