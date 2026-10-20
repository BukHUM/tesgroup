# แผนงาน: ปรับ UX/UI หน้า Audit Log และ บำรุงรักษาและสคริปต์ ให้ตามกฎโปรเจกต์

- Requirement: ผู้ใช้สั่งปรับ UX/UI 2 เมนู (20 ต.ค. 2569) ให้ตาม `.ai/rules/50-ui-ux.md`, AGENTS.md ข้อ 11–13 และกฎ Settings & multi-section pages
- Mockup: ไม่ทำ mockup แยก — ใช้ UI kit ที่อนุมัติแล้ว (`<x-ui.tabs>`, `<x-ui.panel>`, `<x-ui.table>`, `<x-ui.pagination>`, `.form-control`, `.btn`) แบบเดียวกับหน้า settings/notifications และ system-health ที่ใช้งานอยู่
- วันที่: 20 ต.ค. 2569 · สถานะ: อนุมัติแล้ว (ผู้ใช้เลือกทำตามแผนทั้งหมด) — ทำเสร็จและ verify แล้ว ดู `docs/qa/verification-log/2026-10-20-ux-audit-log-system-tools.md`

## 1. สรุปความเข้าใจ
ปรับเฉพาะชั้นการแสดงผล (view + การประกอบข้อมูลแสดงผล) ไม่เปลี่ยน logic ธุรกิจ, route, POST actions หรือสิทธิ์ใด ๆ ทั้งสองหน้าเป็น "หน้าเครื่องมือ/ตั้งค่า" จึงใช้กฎ Settings pages: ระดับ 1 = แท็บ URL, ระดับ 2 = แผงพับได้ (ปิดเป็นค่าเริ่มต้น จำสถานะรายผู้ใช้), ส่วนที่เป็นรายการ = ตาราง kit + แบ่งหน้า kit

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว (ห้ามข้าม)
| สิ่งที่พบ | ไฟล์ | ตัดสินใจ | เหตุผล |
|---|---|---|---|
| Audit Log ทำแท็บเอง (pill สี primary + badge นับ alert) ไม่ใช้ `<x-ui.tabs>`; controller ตรวจ tab เองแบบ ad-hoc | `settings/audit-log.blade.php`, `SettingsController::auditLog()` | ขยาย | กฎบังคับ `<x-ui.tabs>` + `TabSelection` (ใช้แล้วใน system-health, system-tools) |
| ตาราง Audit Log เขียนมือ, บังคับเลื่อนแนวนอนบนมือถือ, วันที่ `d/m/Y` (ค.ศ.), avatar ใช้ gradient ฟ้า | view เดียวกัน | ขยาย | กฎตาราง kit + priority columns + mobile lite cards; วันที่ไทยต้องผ่าน `ThaiDate` เท่านั้น; ห้าม gradient |
| แบ่งหน้าเขียนมือ + fix 20/หน้าใน controller | view + controller | ขยาย | กฎบังคับ `<x-ui.pagination>` + `PerPage` (20/40/50/100) |
| การ์ด "การเก็บ Audit Log" (อายุ retention) เปิดโชว์ตลอด กินพื้นที่ก่อนตัวกรอง; ฝั่งแท็บแอปมีอีก 2 การ์ดตั้งค่า (retention ไฟล์ log, เปิดเคสอัตโนมัติ) เปิดโชว์เหมือนกัน | view + `partials/application-log-management`, `partials/audit-log-auto-feedback` | ขยาย | กฎ Settings: ระดับ 2 = `<x-ui.panel>` พับได้ ปิดเป็นค่าเริ่มต้น มี badge สถานะตอนพับ และ hint บอกเหตุผล |
| ช่องกรอง/select ใช้ `focus:ring-blue-500` เขียนเอง ไม่ใช้ `.form-control` | ทั้ง 3 ไฟล์ | ขยาย | กฎ focus indicator เดียว = ring ผ่าน `.form-control` (border ไม่เปลี่ยนสี) |
| การ์ด Archive 4 ใบใช้ `linear-gradient` 4 สี + ปุ่ม maintenance ใช้สีม่วง `#7c3aed` นอก token | `settings/partials/maintenance-content.blade.php` | ขยาย | กฎห้าม gradient เด็ดขาด; สีเดียวตามแบรนด์ `--color-brand-600` (#1f6f67) ผ่านคลาส `.btn` ของ kit |
| หน้า scripts: แถบค้นหาใช้ `backdrop-blur`, ชิปหมวด/การ์ดไล่สีรุ้ง 6 สีตามกลุ่ม | `settings/scripts/partials/index-content.blade.php` | ขยาย | ห้าม glassmorphism; ทิศทางภาพ = สีแบรนด์เดียว + สี semantic (ป้ายระดับอันตรายคงไว้) |
| เนื้อหา/JS ทุกฟังก์ชัน (ค้นหา, filter, SweetAlert, archive ขั้นตอน) ทำงานดีอยู่แล้ว | ทั้งสองหน้า | ใช้ซ้ำ | ย้าย/แต่งเฉพาะ markup และคลาส ไม่แตะ flow การทำงาน |

## 3. การเปลี่ยนแปลงฐานข้อมูล
ไม่มี (สถานะแผงพับใช้ `user_preferences` เดิมผ่าน `PanelState`)

## 4. ขั้นตอนการทำงาน
| # | งาน | ไฟล์ที่แตะ | วิธี verify |
|---|---|---|---|
| 1 | Audit: controller ใช้ `TabSelection` เลือกแท็บ (คงพฤติกรรมเดิม: ไม่ระบุแท็บแต่มี `log_file` → แท็บแอป), paginate ด้วย `PerPage::fromRequest()` | `SettingsController` | เทสต์ + เปิดเว็บจริง |
| 2 | Audit: แทนแท็บทำมือด้วย `<x-ui.tabs>` ในแถบ sticky แบบเดียวกับ system-tools; เพิ่มลิงก์ "กลับไปตั้งค่าระบบ" ให้เหมือนหน้าบำรุงรักษาและสคริปต์ | `audit-log.blade.php` | เปิดเว็บ 2 แท็บ |
| 3 | Audit: การ์ด retention → `<x-ui.panel key="settings.audit-log.retention">` มี badge "เก็บ N วัน" + `<x-ui.hint>`; ฝั่งแท็บแอปเปลี่ยน 2 การ์ดตั้งค่าเป็น panel (`settings.audit-log.app-log`, `settings.audit-log.auto-feedback` พร้อม badge เปิด/ปิด) | view + partials 3 ไฟล์ | เปิด/พับแผง รีเฟรชแล้วจำสถานะ |
| 4 | Audit: ตาราง → `<x-ui.table>` (วันที่/ผู้ใช้/การกระทำ = primary, โมเดล = secondary, IP/คำอธิบาย = ปรับตามที่เหมาะสม) + mobile lite cards + `<x-ui.pagination>` ใน footer; วันที่ใช้ `ThaiDate::short()` + เวลา; avatar พื้นเรียบ | `audit-log.blade.php` | เปิดเว็บ 360/768/1280 |
| 5 | Audit: ช่องกรอง/เลือกไฟล์ log ใช้ `.form-control`, ปุ่มใช้ `.btn` (primary/secondary/danger) | view + partials | กดค้นหา/ล้างตัวกรองจริง (ไม่กดล้างข้อมูล) |
| 6 | Maintenance: การ์ด Archive พื้นเรียบ (border + จุดสี semantic, ตัวเลข `tabular-nums`), ปุ่มทั้งหมดใช้ `.btn` ของ kit, SweetAlert ใช้สีแบรนด์, ลบ CSS ปุ่มเฉพาะกิจที่ซ้ำ kit | `maintenance-content.blade.php` | กดล้าง cache → popup ขึ้น (ยกเลิก) |
| 7 | Scripts: แถบค้นหาพื้นทึบ, ชิปหมวดสีเดียว (active = แบรนด์), การ์ดตัดแถบสีรุ้ง ปุ่มเปิดเครื่องมือสีแบรนด์เดียว, ช่องค้นหา `.form-control` | `index-content.blade.php` | ค้นหา/สลับหมวดจริง |
| 8 | เทสต์ Feature: แท็บ whitelist, per-page, มี panel keys, ไม่มี gradient/backdrop-blur เหลือใน 2 หน้า | `tests/Feature/SystemToolsUiRulesTest.php` ใหม่ | `php artisan test --filter=SystemToolsUiRulesTest` |

## 5. ความปลอดภัย (OWASP)
- ไม่แตะ route/middleware/สิทธิ์/POST actions; ค่า `tab` และ `per_page` ผ่าน whitelist เดิม (`TabSelection`, `PerPage`)
- การล้างข้อมูลทุกปุ่มคง flow ยืนยัน SweetAlert เดิม ไม่มีการยิง action จริงระหว่างทดสอบ

## 6. ประสิทธิภาพ
- Query เท่าเดิม (paginate รับขนาดหน้าจาก whitelist, นับ candidates เฉพาะแท็บ maintenance เหมือนเดิม)
- ไม่เพิ่ม asset ใหม่ ใช้ CSS kit ที่โหลดอยู่แล้ว ลบ CSS เฉพาะหน้าได้บางส่วน

## 7. ความเสี่ยงและแผนถอยกลับ
- `<x-ui.panel>` ใช้ Alpine `panel` + บันทึกสถานะลง DB — มีใช้แล้วใน settings/notifications, ความเสี่ยงต่ำ; ถ้า JS ไม่ทำงานแผงที่ปิดจะเปิดไม่ได้ → verify เปิด/พับจริงในเบราว์เซอร์
- ตาราง kit บนมือถือต้องมี mobile slot ไม่งั้นตารางซ่อนหาย → verify ที่ความกว้าง 360px
- ถอยกลับ: revert คอมมิตเดียว (ไม่มี migration)
