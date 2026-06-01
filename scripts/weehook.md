#!/bin/bash
set -e
export HOME=/root

# ถ้า script พังที่ไหนก็ตาม ให้ artisan up เสมอ
trap 'sudo -u www php artisan up && echo "!! Deployment FAILED, site restored !!"' ERR

export HOME=/root
git config --global --add safe.directory /www/wwwroot/staging.wtms.thaien.co.th

echo "=== Start Deployment for TES Group Staging ==="

cd /www/wwwroot/staging.wtms.thaien.co.th
BACKUP_DIR="/www/wwwroot/staging.wtms.thaien.co.th/storage/app/private/backups"

# Maintenance mode
# sudo -u www php artisan down --secret="maintenance"

# Pull code
git fetch origin main
git reset --hard origin/main

# Backup DB ก่อน migrate
echo "Backing up database..."
echo "DEBUG: BACKUP_DIR=$BACKUP_DIR"
mkdir -p "$BACKUP_DIR" && echo "mkdir OK" || echo "mkdir FAIL"
BACKUP_FILE="$BACKUP_DIR/pre-deploy-$(date +%Y%m%d-%H%M%S).sql"
mysqldump -u staging_wtms_tha -p"b4a82099ec2a5" staging_wtms_tha > "$BACKUP_FILE" 2>/dev/null || true
if [ -s "$BACKUP_FILE" ]; then
    chown www:www "$BACKUP_FILE"
    echo "dump OK"
else
    rm -f "$BACKUP_FILE"
    echo "dump FAIL"
fi
ls -la "$BACKUP_DIR" | tail -5

# เก็บแค่ 3 ไฟล์ล่าสุด ลบที่เหลือ
echo "Cleaning old backups (keep last 3)..."
ls -t "$BACKUP_DIR"/pre-deploy-*.sql 2>/dev/null | tail -n +4 | xargs -r rm -v

# Migrate
echo "Checking migration status..."
sudo -u www php artisan migrate:status

echo "Running pending migrations..."
sudo -u www php artisan migrate --force

# Clear cache
sudo -u www php artisan optimize:clear

# Build assets
#chown -R www:www /www/wwwroot/staging.wtms.thaien.co.th/node_modules
#rm -rf node_modules/.vite-temp
#chown -R www:www public/build
#sudo -u www npm run build

# กลับ online
sudo -u www php artisan up

# คืน owner www:www — ทุกไฟล์ ทุกโฟลเดอร์ในโปรเจกต์ (รวม .git vendor storage public ฯลฯ)
[ -f .user.ini ] && chattr -i .user.ini
[ -f public/.user.ini ] && chattr -i public/.user.ini
chown -R www:www /www/wwwroot/staging.wtms.thaien.co.th
chmod -R ug+rwx storage bootstrap/cache
[ -f .user.ini ] && chattr +i .user.ini
[ -f public/.user.ini ] && chattr +i public/.user.ini

echo "=== Deployment Finished! ==="