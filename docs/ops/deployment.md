# Deployment

```bash
php artisan down --render="errors::503"   # ถ้าจำเป็น
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize          # config / route / view / event cache
php artisan queue:restart
php artisan up
```
- Reload PHP-FPM (OPcache `validate_timestamps=0`)
- Migration ที่แก้ตารางใหญ่: ระบุ online DDL และช่วงเวลาที่ทำ
