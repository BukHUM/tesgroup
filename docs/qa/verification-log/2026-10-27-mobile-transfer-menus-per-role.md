# Verification log: เมนูส่งต่อบนมือถือแยกตามบทบาท

- แผน: `docs/plans/2026-10-27-mobile-transfer-menus-per-role.md`
- วันที่: 27 ต.ค. 2569

| รายการ | ผล |
|---|---|
| `php artisan test --filter="MobileMenuAccessMiddlewareTest\|MobileHomeLayoutResolverTest"` (7 tests รวม 2 ข้อใหม่: ค่าเริ่มต้น/บันทึกต่อบทบาท และสิทธิ์ API ตามเมนู) | ผ่าน |
| `php artisan test --filter="Mobile\|SettingsMobile"` | 295 ผ่าน / 12 ล้ม / 20 ข้าม — 12 ข้อล้มเหมือนเดิมเมื่อ stash การแก้ออก (293 ผ่าน / 12 ล้ม) |
| `./vendor/bin/pint --test` middleware + test | ผ่าน |
| `./vendor/bin/pint --test app/Support/MobileHomeLayoutDefinition.php` | ไม่ผ่าน — ไฟล์ใน HEAD ไม่ผ่านด้วย fixer ชุดเดียวกันอยู่แล้ว |
| เปิดหน้าตั้งค่าในเบราว์เซอร์ / ลองบนแอป | **ยังไม่ได้ตรวจ** |
