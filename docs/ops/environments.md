# Environments

| Env | URL | DB | APP_DEBUG | หมายเหตุ |
|---|---|---|---|---|
| local | | MariaDB local | true | Debugbar/Telescope ได้ |
| staging | | | false | ข้อมูลจำลองขนาดใกล้ production, เปิด slow query log |
| production | | | false | |

Credential ของแต่ละ environment: เก็บใน `docs/credentials/` (ไม่ขึ้น git) — ตารางนี้จดได้แค่ชื่อไฟล์ ห้ามจดค่า

ตัวแปรสำคัญ: `APP_TABLE_PREFIX`, `APP_LOCALE=th`, `APP_TIMEZONE=Asia/Bangkok`, `DB_CONNECTION=mariadb`, `SESSION_SECURE_COOKIE=true`
