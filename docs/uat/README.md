# UAT — เอกสารทดสอบระบบ WTMS

โฟลเดอร์นี้รวมแผนและ checklist สำหรับทดสอบก่อน go-live

| เอกสาร | ใช้เมื่อ |
|--------|----------|
| [**MOBILE_FULL_LOOP_UAT.md**](./MOBILE_FULL_LOOP_UAT.md) | ทดสอบแอปมือถือ **ครบลูป** ตั้งแต่เช้าถึงปิดวัน |
| [**TEST_DATA.md**](./TEST_DATA.md) | รายการ user / QR / รายการขนส่ง สำหรับทดสอบ (อัปเดตจาก DB) |
| [UAT_LINE_COLLECTION.md](../UAT_LINE_COLLECTION.md) | ทดสอบ LINE + ติดตามรถ + 4 สถานะ (แยกจากลูปหลัก) |
| [ANDROID_EMULATOR_RUN.md](../ANDROID_EMULATOR_RUN.md) | รันแอปบน emulator + ต่อ API |
| [USER_ACCOUNTS.md](../USER_ACCOUNTS.md) | บัญชีทดสอบเว็บ (admin, manager) |
| [MOBILE_IMEI_LOGIN_REQUIREMENTS.md](../MOBILE_IMEI_LOGIN_REQUIREMENTS.md) | ตั้งค่า IMEI / ช่องทางล็อกอินแอป |

## อัปเดตข้อมูลทดสอบจากฐานข้อมูล

```powershell
cd c:\xampp\htdocs\tesgroup
php scripts/uat_export_test_data.php
```

นำผล JSON ไปเทียบกับ [TEST_DATA.md](./TEST_DATA.md) ก่อนเริ่มรอบทดสอบ

## PDF ชุดทดสอบพร้อม QR จริง (แนะนำสำหรับภาคสนาม)

สร้าง PDF ที่มี **QR Code จากฐานข้อมูลจริง** (คนขับ, เก็บขน, รถ, ถัง) + checklist ย่อ — พิมพ์หรือเปิดบนแท็บเล็ตแล้วสแกนได้เลย:

```powershell
cd c:\xampp\htdocs\tesgroup
php artisan uat:export-mobile-pdf
```

ไฟล์ผลลัพธ์: [UAT_TEST_KIT.pdf](./UAT_TEST_KIT.pdf)  
ระบุ path อื่น: `php artisan uat:export-mobile-pdf --output=storage/app/uat-kit.pdf`

> รันคำสั่งนี้ใหม่ก่อนแต่ละรอบทดสอบ — QR และรายการขนส่งอ้างอิงจาก DB ปัจจุบัน
