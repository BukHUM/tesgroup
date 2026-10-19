# สลับ CSP เป็น enforce

อ้างอิง: `config/security.php`, `App\Http\Middleware\SecurityHeaders`, แผน harden P4

## ลำดับที่ปลอดภัย

1. Staging: `SECURITY_CSP_MODE=report-only` (ค่าเริ่มต้น) + ถ้าต้องการทดสอบบนเครื่อง local ให้ `SECURITY_CSP_FORCE_LOCAL=true`
2. เปิดหน้าเว็บหลัก (login, รายการเก็บขน, ตั้งค่า, รายงาน) ดู console ว่าไม่มี CSP violation ค้าง
3. เมื่อสะอาดแล้ว: ตั้ง `SECURITY_CSP_MODE=enforce` บน staging หนึ่งรอบ
4. Production: ตั้ง `enforce` หลัง staging ผ่าน

## ถอยกลับทันที

```env
SECURITY_CSP_MODE=report-only
# หรือชั่วคราว
# SECURITY_CSP_MODE=off
```

แล้ว `php artisan config:clear` (หรือรีสตาร์ท PHP-FPM ตามขั้นตอน deploy)
