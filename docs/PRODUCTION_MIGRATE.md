# Deploy บน Production — Migration อย่างไม่ให้ข้อมูลหาย

## สรุปสั้น ๆ

| คำสั่ง | Production |
|--------|------------|
| `php artisan migrate --force` | **ใช้ได้** — รันเฉพาะ migration ใหม่ที่ยังไม่เคยรัน |
| `php artisan migrate` | เหมือนกัน แต่ production มักถามยืนยัน — ใช้ `--force` ใน script |
| `php artisan migrate:fresh` | **ห้าม** — ลบตารางทั้งหมดแล้วสร้างใหม่ |
| `php artisan migrate:refresh` | **ห้าม** — rollback ทั้งหมดแล้ว migrate ใหม่ |
| `php artisan migrate:reset` | **ห้าม** — rollback ทุกตัว |
| `php artisan db:wipe` | **ห้าม** — ล้างฐานข้อมูล |
| `php artisan migrate:rollback` | **ระวัง** — ย้อน migration ล่าสุด อาจ drop ตาราง/คอลัมน์ |

`migrate` **ไม่ลบข้อมูลเดิม** โดยตัวมันเอง — จะรันเฉพาะไฟล์ใน `database/migrations/` ที่ยังไม่มีในตาราง `migrations`

ข้อมูลหายมักเกิดจาก:

1. ใช้คำสั่ง **fresh / refresh / wipe** โดยพลาด
2. Migration **ใหม่** มี `Schema::dropIfExists` / `drop` ตารางที่ยังมีข้อมูลใช้งาน
3. Restore DB ผิดไฟล์ / ชี้ `.env` ไปฐานข้อมูลคนละตัว
4. รัน migration ซ้ำบนฐานว่าง (เครื่องใหม่) โดยคิดว่าเป็น production เดิม

---

## ขั้นตอนแนะนำหลัง `git pull` (Production)

```bash
cd /path/to/tesgroup

# 1) สำรองฐานข้อมูลก่อนเสมอ
mysqldump -u USER -p DATABASE > backup_$(date +%Y%m%d_%H%M).sql

# 2) ดูว่ามี migration อะไรรอรัน + ตรวจว่าเสี่ยงลบข้อมูลหรือไม่
php artisan db:schema-audit --fail-on-error
php artisan migrate:check-pending

# 3) รันเฉพาะ migration ใหม่ (ไม่ถามยืนยัน)
php artisan migrate --force

# 4) หลัง deploy ทั่วไป
php artisan config:cache
php artisan route:cache
php artisan view:cache
# php artisan optimize  — ใช้เมื่อแน่ใจว่า config ถูกต้อง
```

---

## ตรวจก่อน migrate

```bash
php artisan migrate:status          # รายการ Ran / Pending
php artisan db:schema-audit --fail-on-error
php artisan migrate:check-pending   # แจ้ง migration ใหม่ + เตือนถ้ามีคำสั่งทำลาย
php artisan db:schema-audit --fail-on-error
php artisan migrate:check-pending --fail-on-destructive   # exit 1 ถ้าเสี่ยง (ใช้ใน CI/script)
```

---

## Migration ในโปรเจกต์ที่ทำลายข้อมูล (เมื่อรันครั้งแรก)

| ไฟล์ | ผลเมื่อรันครั้งแรก |
|------|---------------------|
| `2026_05_07_000002_normalize_table_names...` | ลบตาราง `tb_transaction_manual`, `tb_transaction_contract` (legacy ไม่ใช้ในโค้ด) |
| `2026_05_22_170000_drop_tb_transaction_entry_template` | **ลบตาราง** `tb_transaction_entry_template` และข้อมูล template ทั้งหมด |

ถ้า production รัน migration เหล่านี้ไปแล้ว (มีในตาราง `migrations`) — **จะไม่รันซ้ำ** ข้อมูลจะไม่หายจาก pull ครั้งถัดไป

ก่อน deploy ครั้งแรกที่มี migration ใหม่แบบ drop — อ่านไฟล์ใน `database/migrations/` แล้วสำรอง DB

---

## สิ่งที่ห้ามทำบน Production

```bash
# คู่มือติดตั้งครั้งแรก (README) — ใช้เฉพาะเครื่อง dev
php artisan migrate:fresh --seed
```

อย่าคัดลอกคำสั่งจาก README ไปรันบน production

---

## Staging ก่อน Production

1. Pull โค้ดเวอร์ชันเดียวกันไป staging  
2. `migrate:check-pending` → `migrate --force`  
3. ทดสอบฟีเจอร์หลัก  
4. ค่อย deploy production + backup + migrate  

---

## Scheduler (ไม่เกี่ยว migrate แต่ต้องมี cron)

```bash
* * * * * cd /path/to/tesgroup && php artisan schedule:run >> /dev/null 2>&1
```

เช่น ปิดเคส feedback อัตโนมัติ (`feedback:auto-close-resolved`) ต้องมี cron นี้

---

## เมื่อข้อมูลหายแล้ว

1. หยุดรัน migrate / fresh ทันที  
2. Restore จากไฟล์ backup ล่าสุด (`mysql ... < backup.sql`)  
3. ตรวจ `.env` ว่า `DB_DATABASE` ชี้ฐาน production จริง  
4. ตรวจตาราง `migrations` ว่า batch ตรงกับที่คาดหรือไม่  
