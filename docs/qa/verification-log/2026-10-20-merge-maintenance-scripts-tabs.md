# Verification log: ยุบ "บำรุงรักษา" + "เครื่องมือสคริปต์" เป็นหน้าเดียวแบบแท็บ

- แผน: `docs/plans/2026-10-20-merge-maintenance-scripts-tabs.md`
- วันที่: 20 ต.ค. 2569

## สิ่งที่เปลี่ยน
- หน้าใหม่ `settings/system-tools.blade.php` (หัวข้อ "บำรุงรักษาและสคริปต์") ใช้ `<x-ui.tabs>` + `TabSelection` ชุดเดียวกับหน้า system-health, โหลดข้อมูลเฉพาะแท็บที่เปิด
- เนื้อหาเดิมแยกเป็น partial โดยไม่แก้ logic: `settings/partials/maintenance-content.blade.php`, `settings/scripts/partials/index-content.blade.php` (ลบ view เก่า 2 ไฟล์ทิ้ง)
- `SettingsController::systemTools()` กรองแท็บตามสิทธิ์ (`maintenance`/`scripts`/`settings`), แทนที่ `maintenance()` เดิม; `SettingsScriptController::index()` ลบออก
- Route: GET `/settings/maintenance` → หน้าแท็บ (middleware any: maintenance, scripts, settings), GET `/settings/scripts` → redirect ไป `?tab=scripts` (ชื่อ route เดิมคงไว้), POST actions และหน้ารายละเอียดสคริปต์คงเดิมทั้งหมด
- Sidebar กลุ่มเครื่องมือระบบเหลือ 3 รายการ: ตรวจสอบระบบ / Audit Log / บำรุงรักษาและสคริปต์; ปุ่มกลับในหน้ารายละเอียดสคริปต์และการ์ดในหน้าตั้งค่าระบบชี้ตรงแท็บสคริปต์

## ผลการตรวจ
| รายการ | ผล |
|---|---|
| `php artisan test --filter=SystemToolsPageTest` (6 tests, 25 assertions) | ผ่าน |
| `php artisan test --filter="PanelPreferenceTest\|NavigationConfigTest"` (8 tests) | ผ่าน |
| `./vendor/bin/pint --test` ไฟล์ที่แก้ (SettingsController, routes/web.php, test) | ผ่าน — `SettingsScriptController.php` fail ตั้งแต่ก่อนงานนี้ (fixers เดิม ไม่แตะ) |
| `php artisan view:cache` | ผ่าน |
| `php artisan route:list --name=settings.*` | route ครบ GET ใหม่ + POST เดิมไม่หาย |
| เปิดเว็บจริง `tesgroup.local` (user PAITOON): แท็บบำรุงรักษาแสดงปุ่มล้าง cache/queue/archive ครบ, กด "ล้าง cache" popup SweetAlert ถามยืนยันขึ้น (กดยกเลิก ไม่ได้ทำจริง) | ผ่าน |
| เปิดแท็บสคริปต์: ช่องค้นหา + ชิปหมวด + การ์ดสคริปต์ 11 รายการแสดงครบ | ผ่าน |
| เปิด URL เก่า `/settings/scripts` | redirect ไป `/settings/maintenance?tab=scripts` ถูกต้อง |
| หน้ารายละเอียดสคริปต์ `/settings/scripts/reset-equipment-status` เปิดได้, sidebar เมนูยุบ highlight ถูก | ผ่าน |
| `tests/Feature/Ui` | 8 ผ่าน, 2 fail (`UserMenuTest`) — ยืนยันด้วยการ stash โค้ดงานนี้ออกทั้งหมดแล้วรันซ้ำ: fail เหมือนเดิมจาก migration ใช้ syntax `MODIFY COLUMN` ของ MySQL บน sqlite ไม่เกี่ยวกับงานนี้ |
