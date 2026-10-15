# Deployment

## แบบ push แล้ว pull (ไม่มี deploy script)

Source Code badge:
1. **commit บน badge** ตาม working tree — อ่านไฟล์ใน `.git` (ไม่ shell `git`) หลัง `git pull` จะขึ้น commit ใหม่เอง
2. **`storage/app/deploy.json`** ยังมีประโยชน์สำหรับ hostname / ข้อความ commit — เขียนด้วย git hooks หรือ `deploy:write-manifest`

ดังนั้น **ไม่ต้องรัน `deploy:write-manifest` ทุกครั้งที่ pull** แค่เพื่อให้ตัวเลข commit บน badge ตรง — ถ้า pull แล้วโค้ดใหม่ขึ้น แล้ว badge ยังเป็นตัวเก่า ให้ hard-refresh / เคลียร์ view cache

### Git hooks (ทางเลือก เสริม)

ติดตั้งครั้งเดียวต่อเครื่อง ด้วย **PHP ตัวเดียวกับที่รันเว็บ**:

```bash
php artisan deploy:install-git-hooks
```

คำสั่งนี้จะ:
1. ตั้ง `core.hooksPath = scripts/git-hooks`
2. บันทึก path ของ PHP ลง `scripts/git-hooks/.php-cli` (git-ignored)
3. เขียน `deploy.json` ทันทีหนึ่งครั้ง

หลังนั้น `git pull` แบบ merge จะรัน `post-merge` เขียน manifest  
`git fetch` + `reset --hard` / บาง panel deploy **ไม่ยิง hook** — badge commit ยังตาม `.git` อยู่ดี

ถ้าต้องการรีเฟรช manifest มือ:

```bash
php artisan deploy:write-manifest
```

## แบบมีขั้นตอนเต็ม

```bash
php artisan down --render="errors::503"   # ถ้าจำเป็น
git pull
php artisan deploy:write-manifest         # optional — sync deploy.json metadata
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize          # config / route / view / event cache
php artisan queue:restart
php artisan up
```
- Reload PHP-FPM (OPcache `validate_timestamps=0`)
- Migration ที่แก้ตารางใหญ่: ระบุ online DDL และช่วงเวลาที่ทำ
