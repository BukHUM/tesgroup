# แผนงาน: ยุบ "บำรุงรักษา" + "เครื่องมือสคริปต์" เป็นหน้าเดียวแบบแท็บ

- Requirement: ผู้ใช้เลือกจากตัวเลือกในแชต (20 ต.ค. 2569) — เมนูกลุ่ม "เครื่องมือระบบ" เหลือ 3 รายการ
- Mockup: ไม่ทำ mockup แยก — ใช้รูปแบบแท็บ `<x-ui.tabs>` + `TabSelection` ที่อนุมัติและใช้อยู่แล้วในหน้า `/system-health` (งานก่อนหน้า) และเนื้อหา 2 หน้าย้ายมาทั้งดุ้น ไม่เปลี่ยนหน้าตาภายใน
- วันที่: 20 ต.ค. 2569 · สถานะ: อนุมัติแล้ว (ผู้ใช้เลือกแนวทาง merge_ops_tabs)

## 1. สรุปความเข้าใจ
- Sidebar กลุ่ม "เครื่องมือระบบ" ปัจจุบันมี 4 รายการ: ตรวจสอบระบบ, Audit Log, บำรุงรักษา, เครื่องมือสคริปต์
- รวม "บำรุงรักษา" (ล้าง cache / queue / archive) กับ "เครื่องมือสคริปต์" (รันสคริปต์ CLI) ซึ่งเป็นงานดูแลระบบของแอดมินกลุ่มเดียวกัน ใช้ไม่บ่อย ให้เป็นหน้าเดียว 2 แท็บ เมนูเหลือ 3 รายการ
- ชื่อเมนูที่ยุบแล้ว: "บำรุงรักษาและสคริปต์" · แท็บ: `maintenance` = บำรุงรักษา, `scripts` = เครื่องมือสคริปต์
- URL หลักใช้ของเดิม `/settings/maintenance?tab=...` เป็น canonical (ของเดิมคือหน้า maintenance อยู่แล้ว ผู้ใช้คุ้นเคย) ส่วน `/settings/scripts` redirect มาที่ `?tab=scripts` — bookmark เดิมไม่พัง
- หน้ารายละเอียดสคริปต์ `/settings/scripts/{slug}` และ POST actions ทั้งหมดคงเดิม แค่ลิงก์ "กลับ" ชี้มาหน้ายุบแท็บ scripts

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว (ห้ามข้าม)
| สิ่งที่พบ | ไฟล์ / ตาราง | ตัดสินใจ: ใช้ซ้ำ / ขยาย / สร้างใหม่ | เหตุผล |
|---|---|---|---|
| หน้า maintenance (เนื้อหา+JS ครบ) | `resources/views/settings/maintenance.blade.php`, `SettingsController::maintenance()` | ขยาย | แยกเนื้อหาเป็น partial แล้วฝังในแท็บ |
| หน้ารายการสคริปต์ (ค้นหา/กรองหมวด) | `resources/views/settings/scripts/index.blade.php`, `SettingsScriptController::index()` (`ConsoleScriptRegistry::grouped()`) | ขยาย | แยกเนื้อหาเป็น partial แล้วฝังในแท็บ |
| รูปแบบแท็บ URL-driven | `<x-ui.tabs>`, `App\Support\TabSelection` (ใช้ใน system-health) | ใช้ซ้ำ | ไม่เขียน JS สลับแท็บเอง ลิงก์แชร์ได้ รีเฟรชไม่หาย |
| สิทธิ์แยกกัน: maintenance ใช้ `maintenance`, scripts ใช้ `scripts`, ทั้งคู่ยอม `settings` | `routes/web.php`, `User::hasAnyWebPermission()` | ใช้ซ้ำ | แท็บแสดงเฉพาะที่ผู้ใช้มีสิทธิ์ แท็บเริ่มต้น = แท็บแรกที่มีสิทธิ์ |
| POST routes ของ maintenance/scripts ทั้งหมด | `routes/web.php` | คงเดิม | ไม่แตะ logic การทำงานจริงเลย |

- ฟีเจอร์ที่ซ้ำซ้อน/ทับซ้อน: ไม่มีเทสต์เดิมอ้าง route 2 หน้านี้ และไม่มี entry ใน `config/navigation.php` (เมนูอยู่ใน Blade อย่างเดียว)

## 3. การเปลี่ยนแปลงฐานข้อมูล
ไม่มี — ไม่แตะตารางใด ๆ

## 4. ขั้นตอนการทำงาน
| # | งาน | ไฟล์ที่แตะ | วิธี verify |
|---|---|---|---|
| 1 | แยกเนื้อหา maintenance เป็น partial `settings/partials/maintenance-content.blade.php` (รวม @push styles/scripts) และ scripts index เป็น `settings/scripts/partials/index-content.blade.php` | 2 partial ใหม่ | `php artisan view:cache` |
| 2 | หน้า shell ใหม่ `settings/system-tools.blade.php`: หัวข้อ "บำรุงรักษาและสคริปต์" + `<x-ui.tabs>` (เฉพาะแท็บที่มีสิทธิ์) + include partial ตามแท็บ | view ใหม่ | เปิดเว็บจริงทั้ง 2 แท็บ |
| 3 | `SettingsController::systemTools()`: ประกอบข้อมูลเฉพาะแท็บที่เปิดและมีสิทธิ์, `SettingsScriptController::index()` ลบออก (ย้าย logic grouped มาที่นี่) | controllers 2 ไฟล์ | route:list ตรวจ |
| 4 | Routes: GET `/settings/maintenance` ออกจากกลุ่ม middleware maintenance-only → กลุ่ม any(maintenance, scripts, settings) ชี้ `systemTools` (คงชื่อ `settings.maintenance`); GET `/settings/scripts` เปลี่ยนเป็น redirect ไป `?tab=scripts` (คงชื่อ `settings.scripts.index` ให้ route() เดิมไม่พัง) | `routes/web.php` | `php artisan route:list --name=settings` |
| 5 | Sidebar: ลบเมนูย่อย 2 อัน ใส่เมนูเดียว "บำรุงรักษาและสคริปต์" → ลิงก์แท็บตามสิทธิ์แรกที่มี; ลบ view เก่า 2 ไฟล์ (dead code) | `sidebar-nav.blade.php`, ลบ 2 view | เปิดเว็บจริง เมนูเหลือ 3 รายการ |
| 6 | ลิงก์อ้างอิง: ปุ่มกลับใน `settings/scripts/show.blade.php` → `?tab=scripts`, การ์ดใน `settings/index.blade.php` → ลิงก์ตรงแท็บ | 2 view | คลิกลิงก์จริง |
| 7 | เทสต์ Feature ใหม่: เมนูยุบ/แท็บตามสิทธิ์ + redirect URL เก่า | `tests/Feature/SystemToolsPageTest.php` | `php artisan test --filter=SystemToolsPageTest` |

## 5. ความปลอดภัย (OWASP)
- Authorization คงเดิมและเข้มเท่าเดิม: route หลักตรวจ any(maintenance, scripts, settings), แท็บในหน้ากรองตามสิทธิ์รายแท็บอีกชั้น — ผู้ใช้ที่มีสิทธิ์เดียวเห็นแท็บเดียว และขอ `?tab=` ของแท็บที่ไม่มีสิทธิ์จะถูก whitelist กันกลับไปแท็บที่มีสิทธิ์ (TabSelection ทำงานบนชุดแท็บที่กรองแล้ว)
- POST actions ทุกตัวยังอยู่ใต้ middleware กลุ่มเดิม (maintenance-only / scripts-only) ไม่มีการเปิดสิทธิ์เพิ่ม
- ไม่มีการรับ input ใหม่ — `tab` ผ่าน whitelist เท่านั้น

## 6. ประสิทธิภาพ
- โหลดข้อมูลเฉพาะแท็บที่เปิด: แท็บสคริปต์ไม่ต้องนับ archive candidates / cache stats, แท็บ maintenance ไม่ต้องประกอบ grouped scripts — เร็วกว่าโหลดรวม
- Query เพิ่ม: ไม่มี query ใหม่ (grouped เป็น config array ล้วน)

## 7. ความเสี่ยงและแผนถอยกลับ
- @push styles/scripts ที่อยู่ใน partial ที่ถูก include ต้องยังทำงาน — verify ด้วยการเปิดเว็บจริงแล้วกดปุ่มล้าง cache (SweetAlert ต้องขึ้น)
- ถอยกลับ: revert คอมมิตเดียวจบ (ไม่มี migration)
