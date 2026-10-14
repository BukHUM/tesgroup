# สถาปัตยกรรม

## Stack
Laravel 13 · PHP 8.3+ · MariaDB 11.4 LTS+ · Blade + Alpine.js · Tailwind CSS v4 · Vite · Redis (cache/session/queue)

## โมดูล
| โมดูล | หน้าที่ | ตารางหลัก | ขึ้นกับ |
|---|---|---|---|

## Layer
Route → Controller (บาง) → Form Request → Action / Query → Model → DB
View = Blade components (`components/ui`) + Alpine (`resources/js/components`)

## Integration ภายนอก
| ระบบ | วิธีเชื่อม | Timeout / Retry | เจ้าของ |
|---|---|---|---|
