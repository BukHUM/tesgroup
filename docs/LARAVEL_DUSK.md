# Laravel Dusk — คู่มือ Browser Testing สำหรับ TES Group

[Laravel Dusk](https://laravel.com/docs/dusk) เป็นเครื่องมือทดสอบแบบ End-to-End (E2E) ที่ใช้ ChromeDriver ควบคุมเบราว์เซอร์จริง เหมาะสำหรับจำลองพฤติกรรมผู้ใช้ เช่น ล็อกอิน คลิกเมนู และตรวจสอบหน้าเว็บ

> **สถานะโปรเจกต์:** ติดตั้ง `laravel/dusk` และรัน `dusk:install` แล้ว — มี `tests/DuskTestCase.php` และ `tests/Browser/` อยู่แล้ว

---

## ข้อกำหนดเบื้องต้น

- PHP, Composer, Google Chrome (หรือ Chromium)
- ChromeDriver ตรงกับเวอร์ชัน Chrome (`php artisan dusk:chrome-driver --detect`)
- รันคำสั่งจาก root โปรเจกต์: `c:\xampp\htdocs\tesgroup`

---

## เทสต์ทั้งระบบ — ภาพรวม

การเทสต์ TES Group ควรแบ่งเป็น 3 ชั้น ไม่ใช่เขียน Dusk อย่างเดียว:

| ชั้น | เครื่องมือ | ใช้เทสต์อะไร |
|------|-----------|--------------|
| Logic / Service | `php artisan test` (Unit) | กฎธุรกิจ, คำนวณ, policy, service |
| HTTP / API | `php artisan test` (Feature) | Mobile API, form submit, middleware |
| UI / Flow จริง | `php artisan dusk` (Browser) | ล็อกอิน, เมนู, CRUD หน้าเว็บ, modal |

**Dusk เหมาะกับ:** flow สำคัญที่ต้องเห็นหน้าจอจริง (auth, sidebar, ฟอร์ม, redirect, 403)  
**ไม่ควรใช้ Dusk กับ:** LINE push จริง, webhook ภายนอก, mobile app native — ใช้ Feature test + mock แทน

---

## ขั้นตอนเตรียมระบบก่อนเทสต์ทั้งหมด

### 1. สร้างไฟล์ environment สำหรับ Dusk

```powershell
# Windows (PowerShell)
Copy-Item .env .env.dusk.local
```

แก้ไข `.env.dusk.local` อย่างน้อย:

```env
APP_ENV=local
APP_URL=http://127.0.0.1:8000

# ใช้ฐานข้อมูลทดสอบแยก — ห้ามใช้ DB production
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tesgroup_dusk
DB_USERNAME=root
DB_PASSWORD=

# ปิดการแจ้งเตือนจริงระหว่างเทสต์
LINE_NOTIFY_ENABLED=false
MAIL_MAILER=array
QUEUE_CONNECTION=sync
```

สร้าง database เปล่าใน MySQL:

```sql
CREATE DATABASE IF NOT EXISTS tesgroup_dusk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Migrate + Seed ข้อมูลทดสอบ

```bash
php artisan migrate:fresh --seed --env=dusk.local
```

ถ้าต้องการ admin ครบสิทธิ์เพิ่มเติม:

```bash
php artisan db:seed --class=AdminUserSeeder --env=dusk.local
```

บัญชีทดสอบที่ใช้บ่อย — ดูรายละเอียดใน [`docs/USER_ACCOUNTS.md`](USER_ACCOUNTS.md):

| บทบาท | อีเมล | รหัสผ่าน |
|-------|-------|----------|
| Admin | `pairor@gmail.com` | `password123` |
| Manager | `manager@tesgroup.com` | `password123` |
| Driver | `driver@tesgroup.com` | `password123` |

(หลัง seed ด้วย `UserSeeder` จะมี `admin@tesgroup.com` / `admin123` ด้วย)

### 3. Build frontend (ถ้ายังไม่เคย build)

```bash
npm install
npm run build
```

Dusk เปิดเบราว์เซอร์จริง — หน้าเว็บต้องโหลด CSS/JS ได้

### 4. อัปเดต ChromeDriver (ครั้งแรก / หลังอัปเดต Chrome)

```bash
php artisan dusk:chrome-driver --detect
```

---

## วิธีเริ่มใช้งาน (Step-by-Step)

### 1. ติดตั้ง Package (ทำแล้ว — ข้ามได้)

```bash
composer require --dev laravel/dusk
php artisan dusk:install
```

| รายการ | คำอธิบาย |
|--------|----------|
| `tests/Browser/` | โฟลเดอร์เก็บไฟล์ทดสอบ |
| `tests/DuskTestCase.php` | Base class สำหรับ Dusk tests |
| `.env.dusk.local` | ค่า environment แยกจาก `.env` หลัก (ต้องสร้างเองตามขั้นตอนด้านบน) |

---

### 2. สร้างไฟล์ทดสอบตามโมดูล

แนะนำแยกไฟล์ตามฟีเจอร์ ไม่ใส่ทุกอย่างในไฟล์เดียว:

```bash
php artisan dusk:make Auth/LoginTest
php artisan dusk:make Smoke/AdminMenuSmokeTest
php artisan dusk:make Transactions/TransactionCrudTest
php artisan dusk:make Hospitals/HospitalCrudTest
php artisan dusk:make Reports/ReportPagesTest
php artisan dusk:make Settings/SettingsPagesTest
php artisan dusk:make Public/TrackAndSurveyTest
```

---

### 3. Helper ล็อกอิน (ใช้ซ้ำทุกเทสต์)

สร้าง `tests/Browser/Concerns/InteractsWithTesgroupAuth.php`:

```php
<?php

namespace Tests\Browser\Concerns;

use Laravel\Dusk\Browser;

trait InteractsWithTesgroupAuth
{
    protected function loginAs(Browser $browser, string $email, string $password = 'password123'): Browser
    {
        return $browser->visit('/login')
            ->type('email', $email)
            ->type('password', $password)
            ->press('เข้าสู่ระบบ')
            ->waitForLocation('/dashboard', 10);
    }

    protected function loginAsAdmin(Browser $browser): Browser
    {
        return $this->loginAs($browser, 'pairor@gmail.com');
    }
}
```

ตัวอย่างเทสต์ล็อกอิน + เมนู:

```php
<?php

namespace Tests\Browser\Auth;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithTesgroupAuth;
use Tests\DuskTestCase;

class LoginTest extends DuskTestCase
{
    use DatabaseMigrations;
    use InteractsWithTesgroupAuth;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // โหลด user/role จาก seeder
    }

    public function test_admin_can_login_and_see_dashboard(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsAdmin($browser)
                ->assertSee('แดชบอร์ด');
        });
    }

    public function test_admin_can_open_reports_page(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsAdmin($browser)
                ->clickLink('รายงาน')
                ->assertPathIs('/reports');
        });
    }
}
```

#### หมายเหตุสำหรับ tesgroup

- ปุ่มล็อกอินคือ **「เข้าสู่ระบบ」** (ไม่ใช่ `Login`)
- หลังล็อกอิน redirect ตามสิทธิ์ (`defaultWebHome()`) — user ที่ไม่มีสิทธิ์ dashboard จะไปหน้าอื่น
- เมนู sidebar เป็นภาษาไทย — ใช้ `clickLink('รายงาน')`, `clickLink('รายการเก็บขน')` ฯลฯ
- User ต้องมี role + `web_permissions` ถึงจะเห็นเมนู — ใช้ seeder หรือ factory ที่ผูก role ให้ครบ

---

### 4. Smoke Test — ไล่เปิดทุกเมนู (Admin)

เทสต์แบบนี้ช่วยยืนยันว่า **ทุกหน้าหลักโหลดได้** ไม่ error 500 / 403:

```bash
php artisan dusk:make Smoke/AdminMenuSmokeTest
```

```php
public function test_admin_can_visit_core_modules(): void
{
    $paths = [
        '/dashboard',
        '/transactions',
        '/users',
        '/roles',
        '/suppliers',
        '/hospitals',
        '/factories',
        '/waste-types',
        '/parent-zones/regions',
        '/vehicles',
        '/tanks',
        '/reports',
        '/settings',
        '/system-health',
        '/feedback/mine',
    ];

    $this->browse(function (Browser $browser) use ($paths) {
        $this->loginAsAdmin($browser);

        foreach ($paths as $path) {
            $browser->visit($path)
                ->assertDontSee('Server Error')
                ->assertDontSee('403');
        }
    });
}
```

ปรับ `$paths` ให้ตรงกับสิทธิ์ admin ในระบบจริง

---

## แผนเทสต์ทั้งระบบตามโมดูล

Checklist สำหรับเขียน Dusk test ครอบคลุมเว็บ TES Group:

### Authentication

| รายการ | URL / การกระทำ |
|--------|----------------|
| หน้า login | `GET /login` |
| ล็อกอินสำเร็จ | email + password → redirect |
| ล็อกอินผิด | แสดง error |
| logout | กลับหน้า login |

### งานหลัก

| โมดูล | URL | เทสต์ขั้นต่ำ |
|-------|-----|-------------|
| แดชบอร์ด | `/dashboard` | โหลดได้, เห็น widget หลัก |
| รายการเก็บขน | `/transactions` | list, create, show, edit |
| Recurrence series | `/transactions/recurrence-series/{id}` | เปิดหน้า series ได้ |

### ข้อมูลองค์กร

| โมดูล | URL |
|-------|-----|
| พนักงาน | `/users` |
| บทบาท | `/roles` |
| ตัวแทนจำหน่าย | `/suppliers` |
| โรงพยาบาล | `/hospitals`, `/hospital-types` |
| โรงกำจัด | `/factories` |
| ประเภทมูลฝอย | `/waste-types` |
| ภูมิภาค/สาย | `/parent-zones/regions`, `/parent-zones/routes` |

### อุปกรณ์ / QR

| โมดูล | URL |
|-------|-----|
| QR Code | `/qr-codes` |
| รถเก็บขน | `/vehicles` |
| ถังขยะ | `/tanks` |
| ปริ๊นเตอร์ | `/printers` |
| เครื่องชั่ง | `/scales` |
| แปลงไฟ | `/inverters` |

### รายงานและระบบ

| โมดูล | URL |
|-------|-----|
| รายงาน | `/reports`, `/reports/daily`, `/reports/monthly` |
| ตั้งค่า | `/settings`, `/settings/notifications`, `/settings/backup` |
| ตรวจสอบระบบ | `/system-health` |
| Audit Log | `/settings/audit-log` |
| แจ้งปัญหา | `/feedback/mine`, `/feedback/create` |
| LINE log | `/line-message-log` |

### หน้าสาธารณะ (ไม่ต้อง login)

| โมดูล | URL | หมายเหตุ |
|-------|-----|----------|
| ติดตามรถ | `/track/{token}` | ต้อง seed transaction + token |
| แบบประเมิน | `/survey/{token}` | ต้อง seed survey token |

### ทดสอบสิทธิ์ (Role-based)

รันชุดเทสต์แยกตามบทบาทจาก [`docs/USER_ACCOUNTS.md`](USER_ACCOUNTS.md):

```bash
php artisan dusk:make Auth/RoleAccessTest
```

- **Admin** — เข้าทุกเมนูได้
- **Manager** — เข้ารายงาน/ข้อมูลองค์กร แต่ไม่เข้า settings
- **Driver** — เข้าเฉพาะเมนูที่ได้รับสิทธิ์, หน้าอื่นได้ 403

---

## คำสั่งรันเทสต์

### รัน Dusk ทั้งหมด

```bash
php artisan dusk
```

### รันเฉพาะโมดูล / ไฟล์ / เมธอด

```bash
php artisan dusk tests/Browser/Smoke/AdminMenuSmokeTest.php
php artisan dusk tests/Browser/Auth
php artisan dusk --filter=test_admin_can_login_and_see_dashboard
```

### รัน Unit + Feature + Dusk (เทสต์ทั้งโปรเจกต์)

```bash
# ชั้น logic + HTTP
composer test
# หรือ
php artisan test

# ชั้น browser
php artisan dusk
```

รันต่อเนื่องในคำสั่งเดียว (PowerShell):

```powershell
php artisan test; if ($LASTEXITCODE -eq 0) { php artisan dusk }
```

### แสดงเบราว์เซอร์ขณะเทสต์ (ไม่ headless)

Windows PowerShell:

```powershell
$env:DUSK_HEADLESS_DISABLED = "true"
php artisan dusk
```

### อัปเดต ChromeDriver

```bash
php artisan dusk:chrome-driver --detect
```

---

## เมธอด Browser ที่ใช้บ่อย

| เมธอด | ตัวอย่างการใช้ |
|-------|----------------|
| `visit($url)` | เปิด URL |
| `type($name, $value)` | พิมพ์ในช่อง input |
| `press($text)` | กดปุ่มตามข้อความบนปุ่ม |
| `click($selector)` | คลิก element ตาม CSS selector |
| `clickLink($text)` | คลิกลิงก์ตามข้อความ |
| `assertSee($text)` | ตรวจว่ามีข้อความบนหน้า |
| `assertPathIs($path)` | ตรวจ path ปัจจุบัน |
| `waitFor($selector, $seconds)` | รอ element (AJAX / Vite) |
| `waitForLocation($path)` | รอ redirect |
| `screenshot($name)` | เก็บภาพ debug ใน `tests/Browser/screenshots/` |

---

## ข้อควรระวัง

1. **ฐานข้อมูล** — `DatabaseMigrations` จะ migrate ใหม่ทุกครั้ง ใช้ `tesgroup_dusk` เท่านั้น
2. **`.env.dusk.local`** — Dusk อ่านไฟล์นี้แทน `.env` ขณะรันเทสต์
3. **Seeder** — เรียก `$this->seed()` ใน `setUp()` หรือใช้ `RefreshDatabase` + seeder ให้ user มี role ครบ
4. **ChromeDriver** — error `session not created` → รัน `dusk:chrome-driver --detect`
5. **Timeout** — หน้าที่มี map/chart ช้า ใช้ `waitFor()` แทน `assertSee()` ทันที
6. **ExampleTest เดิม** — `tests/Browser/ExampleTest.php` ยัง assert คำว่า `Laravel` ซึ่งไม่ตรงกับหน้า login ของ tesgroup — แก้หรือลบก่อนรัน `php artisan dusk`

---

## ลำดับแนะนำเมื่อเริ่มเทสต์ทั้งระบบ

1. ตั้ง `.env.dusk.local` + สร้าง DB `tesgroup_dusk`
2. `migrate:fresh --seed --env=dusk.local`
3. เขียน `LoginTest` + `AdminMenuSmokeTest` ก่อน
4. ไล่เพิ่ม CRUD test ทีละโมดูล (transactions → hospitals → reports)
5. เพิ่ม `RoleAccessTest` สำหรับสิทธิ์
6. เพิ่ม public page test (`/track`, `/survey`)
7. รัน `composer test && php artisan dusk` ก่อน merge / deploy

---

## เอกสารอ้างอิง

- [Laravel Dusk Documentation](https://laravel.com/docs/dusk)
- [`docs/USER_ACCOUNTS.md`](USER_ACCOUNTS.md) — บัญชีทดสอบตาม role
- [`docs/UAT_LINE_COLLECTION.md`](UAT_LINE_COLLECTION.md) — checklist UAT flow LINE/มือถือ (ใช้คู่กับ Feature test)
