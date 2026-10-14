# Mockups

- 1 ฟีเจอร์ = 1 โฟลเดอร์: `docs/mockups/<feature>/index.html` + `README.md`
- เริ่มจาก `_shared/template.html` (หน้า list) หรือ `_shared/settings.html` (หน้าตั้งค่า: แถบ + panel + hint)
- CSS ใน mockup คัดลอกจาก `resources/css/ui-kit.css` อัตโนมัติ: `php scripts/sync-mockup-css.php` (ห้ามแก้ระหว่าง marker `ui-kit:start/end`)
- ต้องแสดง: มือถือ 360 / แท็บเล็ต 768 / เดสก์ท็อป 1280, สถานะ ว่าง / กำลังโหลด / error / validation error / ข้อมูลเยอะ
- ใช้ข้อความภาษาไทยจริง ห้าม lorem ipsum
- `README.md` ของแต่ละฟีเจอร์: ลิงก์ requirement + plan, รายการ state, **ผู้อนุมัติและวันที่อนุมัติ**
- ยังไม่อนุมัติ = ยังไม่เริ่มเขียน Blade
