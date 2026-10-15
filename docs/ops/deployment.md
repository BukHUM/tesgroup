# Deployment

## แบบ push แล้ว pull (ไม่มี deploy script)

Source Code badge อ่านจาก `storage/app/deploy.json` — **ไม่อ่าน git บนทุก page request**

ติดตั้งครั้งเดียวต่อเครื่อง (local + เซิร์ฟเวอร์):

```bash
php artisan deploy:install-git-hooks
```

หลังนั้น:
- `git pull` → hook `post-merge` เขียน manifest ให้เอง
- `git commit` → hook `post-commit` อัปเดตบนเครื่อง local

ถ้ายังไม่ได้ติด hook หรืออยากรีเฟรชมือ:

```bash
php artisan deploy:write-manifest
```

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
