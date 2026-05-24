# ความปลอดภัยฐานข้อมูลตอนทดสob — ห้ามลบข้อมูลจริง

**อัปเดต:** พ.ค. 2026

เอกสารนี้กำหนดกฎ **บังคับ** สำหรับทุกคนที่รัน test / seed / migrate บนเครื่อง dev — เพื่อป้องกันข้อมูลหายแบบที่เกิดจาก `RefreshDatabase` กับ DB จริง

---

## สิ่งที่เกิดขึ้น (เหตุผลของเอกสารนี้)

PHPUnit trait `RefreshDatabase` จะรัน **`migrate:fresh`** = ลบตารางทั้งหมดแล้ว migrate ใหม่

ถ้ารัน test กับฐานข้อมูล **`tesgroup`** (ที่แอปใช้งานจริง) ข้อมูล user / โรงพยาบาล / transaction **จะหายหมด**

---

## กฎบังคับ

| # | กฎ |
|---|-----|
| 1 | **ห้าม** รัน test ที่ใช้ `RefreshDatabase` กับ `DB_DATABASE=tesgroup` |
| 2 | **ห้าม** สร้าง `phpunit.mysql.xml` ชั่วคราวชี้ไป DB จริง |
| 3 | **ห้าม** รัน `php artisan migrate:fresh` / `db:wipe` บน `tesgroup` ยกเว้น restore โดยตั้งใจ |
| 4 | Test บน MySQL ต้องใช้ **`tesgroup_test`** เท่านั้น |
| 5 | Test ทั่วไป (default) ใช้ **sqlite `:memory:`** ตาม `phpunit.xml` |
| 6 | ก่อน restore / wipe ให้ **backup ก่อนเสมอ** |

### ฐานข้อมูลที่ห้ามใช้กับ test แบบทำลาย

- `tesgroup` — dev หลัก (`.env`)
- `staging_wtms_tha` — staging
- ชื่อ production อื่น ๆ ที่มีข้อมูลจริง

---

## วิธีตั้งค่าที่ถูกต้อง

### 1) สร้าง DB สำหรับ test (ครั้งเดียว)

```bash
c:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS tesgroup_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 2) PHPUnit ค่าเริ่มต้น (ปลอดภัย)

`phpunit.xml` ใช้ sqlite in-memory — **ไม่แตะ MySQL**

```bash
php vendor/bin/phpunit
```

### 3) Integration test บน MySQL (เมื่อจำเป็น)

ใช้ **`phpunit.mysql.xml`** ที่ชี้ `tesgroup_test` เท่านั้น:

```bash
php vendor/bin/phpunit --configuration phpunit.mysql.xml
```

### 4) ไฟล์ `.env.testing`

Laravel โหลดเมื่อ `APP_ENV=testing` — กำหนด `DB_DATABASE=tesgroup_test` (ดู `.env.testing` ในโปรเจกต์)

---

## Guard ในโค้ด

`tests/TestCase.php` จะ **หยุด test ทันที** ถ้า class ใช้ `RefreshDatabase` + MySQL + ชื่อ DB ไม่ลงท้าย `_test` หรืออยู่ในรายการต้องห้าม

---

## Restore จาก backup

Backup ตัวอย่าง: [`docs/staging_wtms_tha.sql`](./staging_wtms_tha.sql) (dump จาก staging, พ.ค. 2026)

```bash
cmd /c "c:\xampp\mysql\bin\mysql.exe -u root tesgroup < docs\staging_wtms_tha.sql"
php artisan migrate
```

หลัง restore ให้รัน migration ที่ใหม่กว่าไฟล์ dump (ถ้ามี)

---

## คำสั่งที่อันตราย — ใช้ด้วยความระมัดระวัง

| คำสั่ง | ความเสี่ยง |
|--------|-----------|
| `migrate:fresh` | ลบข้อมูลทั้ง DB |
| `migrate:refresh` | rollback + migrate ใหม่ |
| `db:wipe` | ลบตารางทั้งหมด |
| PHPUnit + `RefreshDatabase` + MySQL จริง | เทียบเท่า migrate:fresh |

---

## Checklist ก่อนรัน test บน MySQL

- [ ] `DB_DATABASE` = `tesgroup_test` (ไม่ใช่ `tesgroup`)
- [ ] ใช้ `--configuration phpunit.mysql.xml` (ไม่แก้ชี้ DB จริง)
- [ ] ไม่มีไฟล์ config ชั่วคราวชี้ DB dev

---

## เอกสารที่เกี่ยวข้อง

- [`LARAVEL_DUSK.md`](./LARAVEL_DUSK.md) — E2E (ใช้ DB แยก / Dusk environment)
- [`PLAN_TRANSACTION_RECURRENCE_EDIT.md`](./PLAN_TRANSACTION_RECURRENCE_EDIT.md) — feature tests ของ recurrence series
