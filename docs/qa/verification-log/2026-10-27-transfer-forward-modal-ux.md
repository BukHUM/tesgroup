# Verification log: ปรับ UX/UI modal "ส่งต่อรายการ"

- แผน: `docs/plans/2026-10-27-transfer-forward-modal-ux.md`
- Mockup: `docs/mockups/transfer-forward-modal/` (อนุมัติ 27 ต.ค. 2569)
- วันที่: 27 ต.ค. 2569

## สิ่งที่เปลี่ยน
- `TransferHubService`: แยกเงื่อนไขหาเที่ยวร่างที่รวมได้เป็น `mergeableDraftsQuery()` / `findMergeableDraft()` — ใช้ทั้งตอนบันทึกและพรีวิว
- `TransferHubController::yardQueue`: payload ปุ่มส่งต่อสร้างที่เดียว (`forwardPayload()` — ใช้ทั้งปุ่มท้ายแถวและเปิดอัตโนมัติ), ส่งรายการเที่ยวร่างของศูนย์พักที่มองเห็นไปพรีวิว; คำนวณเฉพาะแท็บรอขึ้นรถ
- `TransferHubController::forward`: บันทึกไม่ผ่าน → `withInput()` (ไม่รวมรูป) + `forward_transaction_id` → modal เปิดค้างพร้อมค่าที่กรอก
- `resources/js/components/transfer-forward.js` (`Alpine.data('transferForward')`): พรีวิวเปิดเที่ยวใหม่/รวมเที่ยวเดิม, ตรวจฟอร์มก่อนส่ง, กันกดซ้ำ, Esc ปิด, focus trap, คืน focus ให้ปุ่มเดิม
- `transfer-hub/yard.blade.php`: modal ใหม่ตาม mockup — สรุปรายการ, ศูนย์พักแก้ได้เมื่อกด "เปลี่ยน", 2 ส่วนตามลำดับงาน, ช่องน้ำหนักมีหน่วย/เพดาน/ปุ่มใช้ยอดคงเหลือ, ช่องรูปแบบปุ่ม, footer ติดล่าง, มือถือเป็นแผ่นจากด้านล่าง
- ไม่มี migration และไม่เปลี่ยนกฎธุรกิจ

## ผลการตรวจ
| รายการ | ผล |
|---|---|
| `php vendor/bin/phpunit -c phpunit.mysql.xml tests/Feature/TransferHubFlowTest.php` (16 tests, 206 assertions — รวมเทสต์ใหม่ `test_forward_modal_previews_draft_trip_and_keeps_input_after_failed_save`) | ผ่าน |
| `./vendor/bin/pint --test` (ไฟล์ที่แก้) | ผ่าน |
| `npm run build` | ผ่าน |
| `php artisan test` (SQLite) | 1041 ผ่าน / 83 ล้ม — ล้มเหมือนเดิมก่อนแก้ (migration ใช้ `ALTER ... MODIFY` ของ MySQL บน SQLite, `DropdownKeyboardNavWiringTest` ตรวจ layout เก่า) ยืนยันด้วย `git stash` แล้วรันชุดเดียวกัน |
| `php artisan test --parallel` | รันไม่ได้ — ไม่ได้ติดตั้ง `brianium/paratest` |
| `./vendor/bin/phpstan analyse` | รันไม่ได้ — โปรเจกต์ยังไม่ได้ติดตั้ง Larastan/PHPStan |
| `git check-ignore docs/credentials/probe.txt` + `git ls-files docs/credentials` (เฉพาะ `.gitignore`, `README.md`) | ผ่าน |
| เว็บจริง: เปิด modal ไม่มี JS error; กดบันทึกโดยไม่เลือกรถ → ไม่ส่งฟอร์ม, กรอบแดง + ข้อความใต้ช่อง; เลือกพ่วง → error หาย, พรีวิว "จะเปิดเที่ยวใหม่", ปุ่ม "ส่งต่อ · เปิดเที่ยวใหม่" | ผ่าน |
| เว็บจริง: เลือกพ่วงที่มีเที่ยวร่างที่ศูนย์พักเดียวกัน → "รวมเข้าเที่ยว TS-2610200003" พร้อมจำนวนรายการ/กก./ลิงก์ และคนขับ "(ตามเที่ยวเดิม)" | ผ่าน |
| 360 / 768 / 1280 px: modal อยู่ในจอทั้งหมด, footer ติดล่าง, ปุ่มสูง 40px | ผ่าน (แก้ `max-h-dvh` → `max-h-full` หลังพบว่าล้นขอบบน 10px ที่ 360px) |
| Esc ปิด modal และ focus กลับไปที่ปุ่ม "ส่งต่อ" | ผ่าน |
| ไม่ได้กดบันทึกส่งต่อจริงบนฐานข้อมูล local (กันข้อมูลจริงเปลี่ยน) — ฝั่งบันทึกครอบด้วย feature test | — |

## หมายเหตุ
- Mockup ปักเวอร์ชัน Tailwind CDN `@4.1.13` + `@import "tailwindcss"` เพราะ `_shared/template.html` (CDN `@4` ล่าสุด) ขึ้น `Cannot apply unknown utility class` และไม่มีสไตล์ — ควรแก้ template กลางแยกต่างหาก
