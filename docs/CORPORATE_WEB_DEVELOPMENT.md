# Corporate Web + CMS — เอกสารพัฒนา

**อัปเดต:** ก.ค. 2026  
**สถานะ:** C1–C3 พื้นฐานพร้อม (หน้าบ้าน `/corporate`, CMS `/cms`) — C4 QA/go-live ยังไม่ทำ  
**เอกสารนี้คือ source of truth สำหรับ implement**  
**แผนรายละเอียดเดิม:** [`PLAN_CORPORATE_WEB_CMS.md`](./PLAN_CORPORATE_WEB_CMS.md) · Mockup: [`PLAN_CORPORATE_WEB_MOCKUP.md`](./PLAN_CORPORATE_WEB_MOCKUP.md) · Design: [`corporate-web/mockup/DESIGN.md`](../corporate-web/mockup/DESIGN.md)

---

## 1. เป้าหมายและขอบเขต v1

### เป้าหมาย

เว็บไซต์สาธารณะของ Thai Environment System Co., Ltd. (TES) ตาม mockup ใน `corporate-web/mockup/` พร้อม CMS ให้ทีมเนื้อหาเพิ่ม/ลบ/แก้ไขข้อมูลได้ — **อยู่แอป Laravel เดียวกับ WTMS**

### ในขอบเขต v1

| รายการ | รายละเอียด |
|--------|------------|
| หน้าบ้าน | หน้าแรก, ข่าว, รายละเอียดข่าว, ภาพรวมปฏิบัติการ (`/operations`), ฟอร์มติดต่อ |
| CMS | Filament ที่ path ตั้งค่าได้ (default `/cms`) — CRUD ข่าว, FAQ, พันธมิตร, ใบติดต่อ |
| URL | ตั้งค่าได้ทั้ง **path prefix** และ **โดเมนแยก** |
| สถิติ | อ่าน aggregate จาก WTMS + cache + override ได้ |
| SEO | meta, OG, sitemap พื้นฐาน |

### นอกขอบเขต v1

- WordPress / แอป Laravel แยก
- ระบบ login ผู้ใช้ CMS แยกจาก `tb_user`
- แก้ copy section ทุกบล็อกผ่าน CMS (hero/about ใช้ Blade/config ได้ก่อน)
- เปิด CMS บนโดเมนสาธารณะ
- กระทบ mobile API, portal โรงพยาบาล, flow ขนส่ง

---

## 2. URL และ ENV

**คู่มือตั้งค่าโดเมน/prefix แยก WTMS ↔ Corporate (ops):** [`WTMS_CORPORATE_URL_SETUP.md`](./WTMS_CORPORATE_URL_SETUP.md)

### 2.1 คีย์ที่ต้องมี

| ENV | ความหมาย | ตัวอย่าง |
|-----|----------|----------|
| `CORPORATE_PUBLIC_DOMAIN` | โดเมนหน้าบ้าน (ว่าง = โฮสต์เดียวกับ `APP_URL`) | `www.thaien.co.th` |
| `CORPORATE_PUBLIC_PREFIX` | path prefix (ไม่มี slash หัว–ท้าย) | `corporate` หรือว่าง |
| `CORPORATE_CMS_PATH` | path ของ Filament CMS | `cms` |
| `CORPORATE_URL` | canonical absolute URL (SEO/OG) | `https://www.thaien.co.th` |
| `CORPORATE_FOUNDED_YEAR` | ปีก่อตั้ง (สถิติ) | `2004` |

Config: [`config/corporate.php`](../config/corporate.php)  
Helper: `corporate_url('news')`, `corporate_route(...)`

### 2.2 กฎกันชน WTMS

- ถ้า `CORPORATE_PUBLIC_PREFIX` **ว่าง** → **ต้อง** ตั้ง `CORPORATE_PUBLIC_DOMAIN` คนละโฮสต์กับ WTMS  
- ถ้าอยู่โดเมนเดียวกับ WTMS → ต้องมี prefix เช่น `corporate` (หน้าบ้านอยู่ที่ `/corporate/...`)  
- CMS อยู่บนโฮสต์ WTMS เท่านั้น (`/{CORPORATE_CMS_PATH}`) — ไม่เปิดบนโดเมนสาธารณะ

### 2.3 ตัวอย่าง

| สภาพแวดล้อม | Domain | Prefix | URL หน้าแรก | CMS |
|-------------|--------|--------|-------------|-----|
| Local / staging โฮสต์เดียว | *(ว่าง)* | `corporate` | `https://staging.../corporate` | `/cms` |
| Production | `www.thaien.co.th` | *(ว่าง)* | `https://www.thaien.co.th/` | `https://wtms.thaien.co.th/cms` |

---

## 3. Backend ที่ต้องเพิ่ม

### 3.1 Packages

| Package | สถานะใน repo |
|---------|----------------|
| `filament/filament` | มีแล้ว (^3.3) — panel เปลี่ยนเป็น `cms` |
| `spatie/laravel-sluggable` | มีแล้ว |

### 3.2 ตาราง

| ตาราง | ใช้กับ |
|-------|--------|
| `corporate_posts` | ข่าว |
| `corporate_faqs` | FAQ |
| `corporate_partners` | โลโก้พันธมิตร |
| `corporate_contact_leads` | ฟอร์มติดต่อ |
| `corporate_site_settings` | key/value (เบอร์, override สถิติ) |

Migration ใหม่เท่านั้น — ห้าม `migrate:fresh` บน DB จริง ([`TESTING_DATABASE_SAFETY.md`](./TESTING_DATABASE_SAFETY.md))

### 3.3 โครงสร้างโค้ด

```
app/Models/Corporate/
app/Http/Controllers/Corporate/
app/Services/Corporate/
app/Filament/Resources/   # Post, Faq, Partner, ContactLead
app/Providers/Filament/   # Cms panel (path จาก config)
config/corporate.php
routes/corporate.php
resources/views/corporate/
resources/css/corporate.css
resources/js/corporate.js
database/seeders/CorporateCmsRoleSeeder.php
```

### 3.4 สิทธิ์ (`config/web_permissions.php`)

กลุ่ม `corporate_cms`:

- `cms_access` — เข้า Filament ได้  
- `cms_news`, `cms_faq`, `cms_partners`, `cms_leads`, `cms_publish`, `cms_settings`

`User::canAccessPanel()` ตรวจ `cms_access` + `canLoginWeb()`

### 3.5 Routes สาธารณะ (`routes/corporate.php`)

| Method | Path (หลัง prefix) | ชื่อ | Controller |
|--------|-------------------|------|------------|
| GET | `/` | `corporate.home` | HomeController |
| GET | `/operations` | `corporate.operations` | OperationsController |
| GET | `/news` | `corporate.news.index` | NewsController@index |
| GET | `/news/{slug}` | `corporate.news.show` | NewsController@show |
| POST | `/contact` | `corporate.contact.store` | ContactController@store |
| GET | `/search` | `corporate.search` | HomeController@search |
| GET | `/sitemap.xml` | `corporate.sitemap` | HomeController@sitemap |

---

## 4. แผนที่ Mockup → Blade

| Mockup | Blade / partial |
|--------|-----------------|
| `index.html` | `corporate/home.blade.php` + partials |
| `operations.html` | `corporate/operations/index.blade.php` |
| `news.html` | `corporate/news/index.blade.php` |
| `news-detail.html` | `corporate/news/show.blade.php` |
| nav / footer / search | `corporate/partials/*` |
| `assets/styles.css` | `resources/css/corporate.css` (+ Vite) |
| `support.js` / site interactions | `resources/js/corporate.js` (Alpine) |
| `site-data.js` news/stats | DB + `CorporatePublicStatsService` |

Layout: `resources/views/corporate/layouts/app.blade.php`

---

## 5. CMS (Filament) — CRUD matrix

| Resource | Permission | หมายเหตุ |
|----------|------------|----------|
| PostResource | `cms_news` (+ `cms_publish` เผยแพร่) | slug อัตโนมัติ, รูปปก Storage |
| FaqResource | `cms_faq` | sort_order |
| PartnerResource | `cms_partners` | อัปโหลดโลโก้ |
| ContactLeadResource | `cms_leads` | อ่าน + mark read (ไม่สร้างจาก CMS) |
| Site settings page | `cms_settings` | เบอร์/LINE/override สถิติ |

Panel: `id('cms')`, `path(config('corporate.cms_path'))`, login ผ่าน Filament

---

## 6. สถิติสาธารณะจาก WTMS (สรุป)

| ชั้น | Service | Cache |
|------|---------|-------|
| หน้าแรก 4 ตัวเลข | `CorporatePublicStatsService::summary()` | ~1 ชม. |
| `/operations` live + กราฟ | `CorporateOperationsDashboardService` | live ~5 นาที, charts ~1 ชม. |

ลำดับค่า: **CMS override** → **คำนวณ WTMS** → **config default**  
ห้ามโชว์ชื่อลูกค้า / GPS / รายได้ — ดูรายละเอียดใน [`PLAN_CORPORATE_WEB_CMS.md`](./PLAN_CORPORATE_WEB_CMS.md) §6

---

## 7. Phase และ Definition of Done

| Phase | งาน | Exit |
|-------|-----|------|
| **D0** | เอกสารนี้ + pointer ในแผนเดิม | ทีมล็อก ENV |
| **C0** | Sign-off mockup | baseline |
| **C1** | config, routes, migrations, Filament cms, Vite corporate, skeleton Blade | `/cms` + หน้าบ้านตาม prefix |
| **C2** | CRUD resources + policies | ทีมเนื้อหาจัดการบน staging |
| **C3** | UI ตาม mockup ≥95%, stats, SEO | ข่าวจาก DB |
| **C4** | Feature/Dusk, rate limit, คู่มือ, go-live | production |

### DoD หน้าบ้าน

- [x] ตรง mockup โทน Industrial Vitality / TES brand (baseline Blade; polish ต่อได้ใน C4)
- [x] ข่าว/FAQ/partners จาก CMS  
- [x] ฟอร์มติดต่อบันทึก lead + rate limit  
- [x] ตั้งค่า prefix/domain แล้ว route ไม่ชน WTMS  
- [x] ไม่โหลด Chart.js นอก `/operations`

---

## 8. ความปลอดภัย / SEO / ทดสอบ

- CMS: auth + `cms_*` permissions; ไม่เปิดบน public domain  
- ฟอร์มติดต่อ: CSRF, honeypot, throttle  
- หน้าสาธารณะ SSR; sitemap; robots ตามโดเมน  
- Feature tests: routes ตาม prefix, permission เข้า cms, post published เท่านั้น  
- DB ทดสอบ: sqlite `:memory:` หรือ `tesgroup_test` เท่านั้น

---

## 9. Nginx (ตัวอย่างสั้น)

```nginx
# สาธารณะ
server {
    server_name www.thaien.co.th;
    root /path/to/tesgroup/public;
    # Laravel front controller …
}

# WTMS + CMS
server {
    server_name wtms.thaien.co.th;
    root /path/to/tesgroup/public;
}
```

`APP_URL` ยังชี้ WTMS — อย่าเปลี่ยนเป็น `www`

### CMS หน้าขาว / `livewire.js` 404

อาการ: เปิด `/cms` แล้วได้หน้าขาว คอนโซลขึ้น `Failed to load resource: … livewire.js … 404`

สาเหตุ: Livewire เสิร์ฟ JS ผ่าน route `/livewire/livewire.js` แต่ aaPanel/nginx มักมี location จับ `*.js` เป็น static — ไฟล์ไม่มีบนดิสก์จึงได้ 404 เบราว์เซอร์ไม่รันสคริปต์

แก้ฝั่งแอป (ทำใน deploy แล้ว):

```bash
php artisan livewire:publish --assets
# ไฟล์อยู่ที่ public/vendor/livewire/ — HTML จะชี้ /vendor/livewire/livewire.js
```

แก้ฝั่ง nginx (ทางเลือก — ให้ dynamic Livewire ผ่าน Laravel):

```nginx
# วางก่อน location ที่จับนามสกุล .js/.css
location ^~ /livewire/ {
    try_files $uri /index.php?$query_string;
}
```

---

## 10. ประวัติ

| วันที่ | รายการ |
|--------|--------|
| 2026-07-31 | สร้างเอกสารพัฒนาหลัก — รองรับ PUBLIC_PREFIX + DOMAIN, ชี้แผนเดิม |
| 2026-07-31 | C1–C3: config/routes/migrations, Filament CRUD + settings, Blade public, feature tests |
| 2026-07-31 | CMS backend ปรับให้สอดคล้อง WTMS: permissions/audit/actors, dashboard, publish gate, nav |
| 2026-08-17 | บันทึกอาการ CMS หน้าขาวจาก livewire.js 404 + วิธี publish assets / nginx `^~ /livewire/` |
| 2026-08-17 | ลิงก์คู่มือ [`WTMS_CORPORATE_URL_SETUP.md`](./WTMS_CORPORATE_URL_SETUP.md) |
