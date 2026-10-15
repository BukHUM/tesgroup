# Deployment

## แบบ push แล้ว pull (ไม่มี deploy script)

Source Code badge อ่านจาก `storage/app/deploy.json` — **ไม่อ่าน git บนทุก page request**

ติดตั้งครั้งเดียวต่อเครื่อง (local + เซิร์ฟเวอร์) ด้วย **PHP ตัวเดียวกับที่รันเว็บ**:

```bash
php artisan deploy:install-git-hooks
```

คำสั่งนี้จะ:
1. ตั้ง `core.hooksPath = scripts/git-hooks`
2. บันทึก path ของ PHP ลง `scripts/git-hooks/.php-cli` (git-ignored) — สำคัญบน Windows/Laragon ที่ Git Bash มักไม่เจอ `php` ใน PATH
3. เขียน `deploy.json` ทันทีหนึ่งครั้ง

หลังนั้น:
- `git pull` → `post-merge` (และ `post-checkout` กรณี rebase) เขียน manifest ให้เอง
- `git commit` → `post-commit` อัปเดตบนเครื่อง local

ถ้า badge ไม่อัปเดตหลัง pull:
1. เปิด `storage/logs/deploy-manifest-hook.log`
2. รัน `php artisan deploy:install-git-hooks` ใหม่ (หลังเปลี่ยนเวอร์ชัน PHP)
3. รีเฟรชมือ: `php artisan deploy:write-manifest`

> หมายเหตุ: `git fetch` + `git reset --hard` **ไม่ยิง** `post-merge` — ใช้ `git pull` หรือรัน `deploy:write-manifest` เอง

## แบบมีขั้นตอนเต็ม

```bash
php artisan down --render="errors::503"   # ถ้าจำเป็น
git pull
php artisan deploy:write-manifest         # ถ้ายังไม่ติด git hooks
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize          # config / route / view / event cache
php artisan queue:restart
php artisan up
```
- Reload PHP-FPM (OPcache `validate_timestamps=0`)
- Migration ที่แก้ตารางใหญ่: ระบุ online DDL และช่วงเวลาที่ทำ
