# WTMS + Corporate — ตั้งค่า URL / โดเมน

**อัปเดต:** ส.ค. 2026  
**ขอบเขต:** วิธีตั้งค่าให้แยกเว็บแอปหลัก 2 ตัวใน Laravel แอปเดียว  
**เอกสารพัฒนา Corporate:** [`CORPORATE_WEB_DEVELOPMENT.md`](./CORPORATE_WEB_DEVELOPMENT.md)  
**Config:** [`config/corporate.php`](../config/corporate.php) · Helper: `CorporateSite`, `corporate_url()`, `corporate_route()`

---

## 1. ภาพรวม

| แอป | คืออะไร | อยู่ที่ไหนโดยปกติ |
|-----|---------|-------------------|
| **WTMS** | ระบบขนส่งมูลฝอย (dashboard, API, portal ฯลฯ) | โฮสต์ของ `APP_URL` — path `/`, `/api`, … |
| **Corporate** | เว็บไซต์สาธารณะบริษัท (หน้าบ้าน, ข่าว, ติดต่อ) | โดเมนแยก **หรือ** path prefix บนโฮสต์เดียวกับ WTMS |
| **CMS** | Filament จัดการเนื้อหา Corporate | **โฮสต์ WTMS เท่านั้น** ที่ `/{CORPORATE_CMS_PATH}` (default `/cms`) — ไม่เปิดบนโดเมนสาธารณะ |

ทั้งคู่ชี้ `public/` ชุดเดียวกัน — Laravel แยกด้วย **host** และ/หรือ **path prefix**

```text
                    ┌─────────────────────────────────────┐
  DNS / nginx       │  Laravel (tesgroup) public/         │
                    │                                     │
  wtms-host  ──────►│  WTMS + /cms                        │
  corporate-host ──►│  Corporate ที่ /  (prefix ว่าง)      │
                    │                                     │
  โฮสต์เดียว ───────►│  WTMS ที่ / + Corporate ที่ /corporate│
                    └─────────────────────────────────────┘
```

---

## 2. ENV ที่เกี่ยวข้อง

| ENV | ความหมาย | ตัวอย่าง |
|-----|----------|----------|
| `APP_URL` | ฐานของ WTMS (ต้องตรงโฮสต์จริง รวม `https`) | `https://wtms.thaien.co.th` |
| `CORPORATE_PUBLIC_DOMAIN` | โฮสต์หน้าบ้าน Corporate (ว่าง = ใช้โฮสต์เดียวกับ `APP_URL`) | `www.thaien.co.th` |
| `CORPORATE_PUBLIC_PREFIX` | path prefix ไม่มี slash หัว–ท้าย (ว่างได้เมื่อมีโดเมนแยก) | `corporate` หรือ *(ว่าง)* |
| `CORPORATE_CMS_PATH` | path ของ Filament CMS บนโฮสต์ WTMS | `cms` |
| `CORPORATE_URL` | canonical absolute URL สำหรับ SEO/OG | `https://www.thaien.co.th` |

หลังแก้ `.env` บนเซิร์ฟเวอร์:

```bash
php artisan optimize:clear
# ถ้าใช้ config/route cache ใน production:
# php artisan config:cache && php artisan route:cache
```

---

## 3. กฎกันชน (สำคัญ)

1. ถ้า `CORPORATE_PUBLIC_PREFIX` **ว่าง** → ต้องตั้ง `CORPORATE_PUBLIC_DOMAIN` **คนละโฮสต์** กับ host ของ `APP_URL`  
   (ไม่งั้น `/` ของ Corporate จะทับ dashboard WTMS)
2. ถ้าอยู่**โดเมนเดียว**กับ WTMS → ต้องมี prefix เช่น `corporate` (หน้าบ้านอยู่ที่ `/corporate/...`)
3. CMS อยู่บนโฮสต์ WTMS เท่านั้น — อย่าชี้ `CORPORATE_PUBLIC_DOMAIN` ไปที่ panel `/cms`
4. nginx (หรือ aaPanel) ทั้งโฮสต์ที่เกี่ยวข้องต้องชี้ **document root เดียวกัน** = `.../public`

---

## 4. โหมดการตั้งค่า

### 4.1 โฮสต์เดียว + path prefix (local / staging ปัจจุบัน)

เหมาะตอนยังไม่มีโดเมน Corporate แยก

| รายการ | ค่า |
|--------|-----|
| โฮสต์ | `staging.wtms.thaien.co.th` |
| WTMS | `https://staging.wtms.thaien.co.th/` |
| Corporate | `https://staging.wtms.thaien.co.th/corporate` |
| CMS | `https://staging.wtms.thaien.co.th/cms` |

```env
APP_URL=https://staging.wtms.thaien.co.th

CORPORATE_PUBLIC_DOMAIN=
CORPORATE_PUBLIC_PREFIX=corporate
CORPORATE_CMS_PATH=cms
CORPORATE_URL=https://staging.wtms.thaien.co.th/corporate
```

---

### 4.2 โดเมนแยก (แนะนำตอนขึ้นจริง)

Corporate อยู่ที่ `/` ของโดเมนตัวเอง — ไม่ต้องมี prefix

#### แบบชื่อแบรนด์ (แนะนำในแผนเดิม)

| โฮสต์ | แอป |
|--------|-----|
| `wtms.thaien.co.th` | WTMS + CMS |
| `www.thaien.co.th` | Corporate |

```env
APP_URL=https://wtms.thaien.co.th

CORPORATE_PUBLIC_DOMAIN=www.thaien.co.th
CORPORATE_PUBLIC_PREFIX=
CORPORATE_CMS_PATH=cms
CORPORATE_URL=https://www.thaien.co.th
```

| URL | ผลลัพธ์ |
|-----|---------|
| `https://wtms.thaien.co.th/` | WTMS |
| `https://wtms.thaien.co.th/cms` | Corporate CMS |
| `https://www.thaien.co.th/` | Corporate หน้าแรก |
| `https://www.thaien.co.th/news` | ข่าว |

#### แบบใต้โซน `wtms` (ถ้าต้องการชื่อโฮสต์แบบนี้)

| โฮสต์ | แอป |
|--------|-----|
| `staging.wtms.thaien.co.th` (หรือ `wtms.thaien.co.th`) | WTMS + CMS |
| `www.wtms.thaien.co.th` | Corporate |

```env
APP_URL=https://staging.wtms.thaien.co.th

CORPORATE_PUBLIC_DOMAIN=www.wtms.thaien.co.th
CORPORATE_PUBLIC_PREFIX=
CORPORATE_CMS_PATH=cms
CORPORATE_URL=https://www.wtms.thaien.co.th
```

| URL | ผลลัพธ์ |
|-----|---------|
| `https://staging.wtms.thaien.co.th/` | WTMS |
| `https://staging.wtms.thaien.co.th/cms` | Corporate CMS |
| `https://www.wtms.thaien.co.th/` | Corporate หน้าแรก |

ทางเทคนิคใช้ได้เหมือนกัน — เลือกชื่อโฮสต์ให้ตรง DNS/ใบรับรอง SSL และแบรนด์ที่ต้องการสื่อ

---

## 5. Checklist ขึ้นโดเมนแยก

1. **DNS** — A/CNAME ของโฮสต์ WTMS และ Corporate ชี้เซิร์ฟเวอร์เดียวกัน (หรือ proxy เดียวกัน)
2. **SSL** — ใบรับรองครอบคลุมทั้งสองโฮสต์ (หรือแยก cert ก็ได้)
3. **nginx / aaPanel** — สร้าง site (หรือ server block) สองโฮสต์ ชี้ `root` ไปที่ `.../tesgroup/public` เหมือนกัน
4. **`.env`** — ตั้งตาม §4.2 แล้ว `php artisan optimize:clear`
5. **ตรวจ**
   - โฮสต์ WTMS: ล็อกอิน WTMS ได้, เปิด `/cms` ได้
   - โฮสต์ Corporate: หน้าแรกที่ `/` ไม่ใช่ dashboard WTMS, ลิงก์ข่าว/ติดต่อถูกต้อง
   - บนโฮสต์ Corporate: อย่าคาดว่า `/cms` จะเป็น CMS (CMS ไม่ผูกโดเมนสาธารณะ)
6. **SEO** — `CORPORATE_URL` ตรง canonical ที่ต้องการ; ตรวจ OG/sitemap หลังสลับโหมด

ตัวอย่าง nginx สั้นๆ:

```nginx
# WTMS + CMS
server {
    server_name staging.wtms.thaien.co.th;   # หรือ wtms.thaien.co.th
    root /www/wwwroot/staging.wtms.thaien.co.th/public;
    # … front controller มาตรฐาน Laravel …
}

# Corporate สาธารณะ
server {
    server_name www.wtms.thaien.co.th;       # หรือ www.thaien.co.th
    root /www/wwwroot/staging.wtms.thaien.co.th/public;  # ชุดเดียวกับด้านบน
    # … เหมือนกัน …
}
```

รายละเอียด nginx / อาการ CMS หน้าขาว (`livewire.js`): ดู [`CORPORATE_WEB_DEVELOPMENT.md`](./CORPORATE_WEB_DEVELOPMENT.md) §9

---

## 6. สลับกลับโหมด prefix

ถ้าต้องการยุบกลับโฮสต์เดียวชั่วคราว:

```env
CORPORATE_PUBLIC_DOMAIN=
CORPORATE_PUBLIC_PREFIX=corporate
CORPORATE_URL=https://staging.wtms.thaien.co.th/corporate
```

แล้ว clear config/route cache ตาม §2

---

## 7. อ้างอิงโค้ด

| ไฟล์ | หน้าที่ |
|------|--------|
| [`config/corporate.php`](../config/corporate.php) | อ่าน ENV |
| [`app/Support/CorporateSite.php`](../app/Support/CorporateSite.php) | URL helper + ตรวจกฎ prefix/domain |
| [`routes/corporate.php`](../routes/corporate.php) | ผูก `->domain()` / `->prefix()` |
| [`app/Providers/Filament/AdminPanelProvider.php`](../app/Providers/Filament/AdminPanelProvider.php) | path CMS จาก `CORPORATE_CMS_PATH` |
| [`.env.example`](../.env.example) | ตัวอย่างคีย์ Corporate |
