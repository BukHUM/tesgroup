#!/bin/bash
# Deploy staging ผ่าน webhook — คง owner www:www ตลอด (PHP-FPM / aaPanel)
# วางบน server แล้วชี้ webhook มาที่ script นี้ (หรือ copy เนื้อหาไปใช้)
set -euo pipefail

APP_DIR="/www/wwwroot/staging.wtms.thaien.co.th"
WWW_USER="www"
WWW_GROUP="www"
BACKUP_DIR="${APP_DIR}/storage/app/private/backups"
GIT_BRANCH="main"

# Webhook มักรันเป็น root — ใช้ HOME ของ root สำหรับคำสั่งที่จำเป็น
export HOME=/root

fix_ownership() {
    local target="${1:-$APP_DIR}"

    if [ -f "${target}/.user.ini" ]; then
        chattr -i "${target}/.user.ini" 2>/dev/null || true
    fi

    chown -R "${WWW_USER}:${WWW_GROUP}" "${target}"

    # โฟลเดอร์ที่ PHP ต้องเขียนได้ (DomPDF fonts, log, cache)
    chmod -R ug+rwx "${target}/storage" "${target}/bootstrap/cache" 2>/dev/null || true

    if [ -f "${target}/.user.ini" ]; then
        chattr +i "${target}/.user.ini" 2>/dev/null || true
    fi
}

ensure_www_git_safe_directory() {
    sudo -u "${WWW_USER}" git config --global --add safe.directory "${APP_DIR}" 2>/dev/null || true
}

load_db_credentials_from_env() {
    local env_file="${APP_DIR}/.env"
    if [ ! -f "${env_file}" ]; then
        echo "ERROR: .env not found at ${env_file}"
        exit 1
    fi

    DB_USERNAME="$(grep -E '^DB_USERNAME=' "${env_file}" | head -1 | cut -d= -f2- | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//' -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//")"
    DB_PASSWORD="$(grep -E '^DB_PASSWORD=' "${env_file}" | head -1 | cut -d= -f2- | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//' -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//")"
    DB_DATABASE="$(grep -E '^DB_DATABASE=' "${env_file}" | head -1 | cut -d= -f2- | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//' -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//")"

    if [ -z "${DB_DATABASE}" ] || [ -z "${DB_USERNAME}" ]; then
        echo "ERROR: DB_DATABASE / DB_USERNAME missing in .env"
        exit 1
    fi
}

on_deploy_error() {
    echo "!! Deployment FAILED — bringing site back online !!"
    sudo -u "${WWW_USER}" php "${APP_DIR}/artisan" up || true
    fix_ownership "${APP_DIR}"
}

trap on_deploy_error ERR

echo "=== Start Deployment for TES Group Staging ==="

cd "${APP_DIR}"

ensure_www_git_safe_directory

# Maintenance mode (เปิดเมื่อต้องการ)
# sudo -u "${WWW_USER}" php artisan down --secret="maintenance"

# Pull code — รัน git ในนาม www เพื่อไม่ให้ไฟล์กลายเป็น root
echo "Pulling ${GIT_BRANCH} as ${WWW_USER}..."
sudo -u "${WWW_USER}" git fetch origin "${GIT_BRANCH}"
sudo -u "${WWW_USER}" git reset --hard "origin/${GIT_BRANCH}"

# กันกรณี webhook / git ยังทิ้ง owner ผิด — บังคับ www ทั้ง tree
fix_ownership "${APP_DIR}"

# ติดตั้ง PHP deps (เช่น Filament) — ต้องรันทุกครั้งหลัง composer.lock เปลี่ยน
echo "Installing Composer dependencies..."
sudo -u "${WWW_USER}" composer install --no-dev --optimize-autoloader --no-interaction --working-dir="${APP_DIR}"

# Backup DB ก่อน migrate
echo "Backing up database..."
load_db_credentials_from_env
sudo -u "${WWW_USER}" mkdir -p "${BACKUP_DIR}"
BACKUP_FILE="${BACKUP_DIR}/pre-deploy-$(date +%Y%m%d-%H%M%S).sql"

if [ -n "${DB_PASSWORD}" ]; then
    mysqldump -u "${DB_USERNAME}" -p"${DB_PASSWORD}" "${DB_DATABASE}" > "${BACKUP_FILE}"
else
    mysqldump -u "${DB_USERNAME}" "${DB_DATABASE}" > "${BACKUP_FILE}"
fi

chown "${WWW_USER}:${WWW_GROUP}" "${BACKUP_FILE}"
chmod 640 "${BACKUP_FILE}"

echo "Backup saved: ${BACKUP_FILE}"
ls -la "${BACKUP_DIR}" | tail -5

echo "Cleaning old backups (keep last 3)..."
ls -t "${BACKUP_DIR}"/pre-deploy-*.sql 2>/dev/null | tail -n +4 | xargs -r rm -f

# Migrate & cache
echo "Checking migration status..."
sudo -u "${WWW_USER}" php artisan migrate:status

echo "Running pending migrations..."
sudo -u "${WWW_USER}" php artisan migrate --force

echo "Clearing caches..."
sudo -u "${WWW_USER}" php artisan optimize:clear

# Filament + Livewire frontend assets (idempotent)
# Livewire ต้อง publish เป็นไฟล์จริงใต้ public/vendor/livewire —
# aaPanel/nginx มักจับ *.js เป็น static แล้วคืน 404 ให้ /livewire/livewire.js (dynamic route)
# ทำให้ CMS (/cms) หน้าขาว — ดู docs/CORPORATE_WEB_DEVELOPMENT.md § CMS หน้าขาว
sudo -u "${WWW_USER}" php artisan filament:upgrade --no-interaction 2>/dev/null || true
sudo -u "${WWW_USER}" php artisan livewire:publish --assets --no-interaction 2>/dev/null || true

# Build assets (เปิดเมื่อ build บน server)
# fix_ownership "${APP_DIR}/node_modules" 2>/dev/null || true
# sudo -u "${WWW_USER}" npm ci && sudo -u "${WWW_USER}" npm run build
# fix_ownership "${APP_DIR}"

# ครั้งสุดท้ายก่อนจบ — ให้แน่ใจว่า owner ยังเป็น www
fix_ownership "${APP_DIR}"

sudo -u "${WWW_USER}" php artisan up

echo "=== Deployment Finished! ==="
