# Verification log: ปรับ UX/UI Audit Log และ บำรุงรักษาและสคริปต์ ตามกฎโปรเจกต์

- แผน: `docs/plans/2026-10-20-ux-audit-log-system-tools.md`
- วันที่: 20 ต.ค. 2569

## สิ่งที่เปลี่ยน
**Audit Log** (`settings/audit-log.blade.php`, partials 2 ไฟล์, `SettingsController::auditLog`)
- แท็บทำมือ → `<x-ui.tabs>` + `TabSelection` (คงพฤติกรรม: ไม่ระบุแท็บแต่มี `log_file` เปิดแท็บแอป), แถบแท็บ sticky แบบเดียวกับหน้าอื่น, เพิ่มลิงก์กลับไปตั้งค่าระบบ
- การ์ดตั้งค่าทั้ง 3 ส่วน → `<x-ui.panel>` พับได้ ปิดเป็นค่าเริ่มต้น จำสถานะรายผู้ใช้: `settings.audit-log.retention` (badge "เก็บ 7 วัน"), `settings.audit-log.app-log` (badge "เก็บ 14 วัน"), `settings.audit-log.auto-feedback` (badge เปิดใช้งาน/ปิดอยู่) — ทุกแผงมี `<x-ui.hint>` อธิบายเหตุผล
- ตารางเขียนมือ → `<x-ui.table>` + `<x-ui.th/td>` แบบ priority (โมเดล/คำอธิบายซ่อนใต้ md, IP ซ่อนใต้ lg) และ mobile lite cards; วันที่แสดงผ่าน `ThaiDate` (พ.ศ.) ทั้งตารางและการตั้งค่า; avatar พื้นเรียบสีแบรนด์ (ตัด gradient)
- แบ่งหน้าเขียนมือ → `<x-ui.pagination>` + ตัวเลือกแสดงหน้าละ 20/40/50/100 ผ่าน `PerPage` ใน controller
- ช่องกรอง/ฟอร์มทุกจุดใช้ `.form-control` (focus ring เดียว สีแบรนด์), ปุ่มใช้ `.btn` ของ kit

**บำรุงรักษาและสคริปต์** (`maintenance-content`, `scripts/partials/index-content`)
- การ์ด Archive ตัด `linear-gradient` 4 สี → พื้นขาว border เรียบ hover สีแบรนด์, ตัวเลข `tabular-nums`
- ปุ่ม maintenance จาก CSS เฉพาะกิจสีม่วง `#7c3aed` → `.btn` ของ kit (สีแบรนด์ teal #1f6f67), SweetAlert ใช้สีแบรนด์, ไอคอนหัวข้อเป็นโทนกลาง
- หน้า scripts ตัด `backdrop-blur` (แถบค้นหาพื้นทึบ), รวมสีประจำกลุ่ม 6 สี → สีแบรนด์เดียว (ชิป active, ปุ่มเปิดเครื่องมือ), ช่องค้นหา `.form-control` — ป้ายระดับอันตราย (semantic) คงไว้

## ผลการตรวจ
| รายการ | ผล |
|---|---|
| `php artisan test --filter="SystemToolsUiRulesTest\|SystemToolsPageTest\|PanelPreferenceTest\|NavigationConfigTest"` (19 tests, 105 assertions) | ผ่าน |
| `./vendor/bin/pint --test` (SettingsController + เทสต์ใหม่) | ผ่าน |
| `php artisan view:cache` | ผ่าน |
| เว็บจริงแท็บประวัติการใช้งาน: แท็บ kit, แผง retention พับอยู่พร้อม badge, กดเปิด→ขยายได้ กดอีกครั้ง→พับกลับ, ตาราง 212 รายการ วันที่ "20 ต.ค. 2569", ตัวเลือกแสดงหน้าละ 20/40/50/100 | ผ่าน |
| เว็บจริงแท็บ Log แอปพลิเคชัน: แผงตั้งค่า 2 แผงพับพร้อม badge (เปิดใช้งาน / เก็บ 14 วัน), ส่วนแจ้งเตือน log และฟอร์มเลือกไฟล์ log ใช้งานได้ | ผ่าน |
| เว็บจริงหน้าบำรุงรักษา: ปุ่มล้าง cache/queue/archive แสดงครบ (ปุ่มสี kit), แท็บสคริปต์การ์ด 11 รายการ ชิปหมวดสีเดียว | ผ่าน |
| มือถือ 360px (emulation): ตาราง desktop ถูกซ่อน สลับเป็น card list, ไม่มี horizontal scroll (`scrollWidth` ไม่เกินจอ) | ผ่าน |
| ระหว่างทดสอบไม่มีการยิง action ทำลายข้อมูล (ล้าง log/cache จริง) — กดเฉพาะเปิด/พับและดูหน้า | — |

## เพิ่มเติม (ผู้ใช้ทักว่าปุ่มไอคอนสีดำ)
- สาเหตุ: `resources/css/app.css` ตั้งใจ import เฉพาะ subset ของ `ui-kit.css` (tabs/panel/hint/form-control) — คลาส `.btn*` และ `.badge*` ไม่เคยถูก copy เข้ามา ปุ่มที่ใช้คลาส kit จึงแสดงเป็นปุ่ม default ของเบราว์เซอร์ (กระทบทุกหน้าที่ใช้ `.btn` อยู่ก่อนแล้วด้วย เช่น ตัวเลือกแสดงหน้าละในโหมด noscript)
- แก้: copy `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.btn-sm`, `.badge`, `.badge-muted`, `.badge-success`, `.badge-warning` จาก `ui-kit.css` เข้า `@layer components` ใน `app.css` + `npm run build` ใหม่ และเพิ่มเทสต์ `test_app_css_defines_kit_button_and_badge_classes` กันซ้ำ
- หมายเหตุสี: token `--color-brand-*` ของโปรเจกต์นี้ alias ไปสีน้ำเงิน TES (`#1e88e5`) ไม่ใช่ teal ของ kit ต้นฉบับ — ระหว่างแก้พบว่า SweetAlert/hover การ์ด Archive ถูกใส่ `#1f6f67` ไว้ จึงแก้เป็น `#1e88e5` ให้ตรงแบรนด์
- ตรวจซ้ำในเบราว์เซอร์: ปุ่มบันทึก computed style = พื้น `rgb(30, 136, 229)` ตัวอักษรขาว, badge "เปิดใช้งาน" มีพื้น/ตัวอักษร semantic ถูกต้อง
