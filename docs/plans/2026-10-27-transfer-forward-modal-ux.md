# แผนงาน: ปรับ UX/UI modal "ส่งต่อรายการ"

- Requirement: คำขอในแชต 27 ต.ค. 2569 — "modal ส่งต่อใช้งานยาก" (ต่อยอด `docs/requirements/REQ-transfer-hub-staging.md`)
- Mockup: [`docs/mockups/transfer-forward-modal/`](../mockups/transfer-forward-modal/index.html)
- วันที่: 27 ต.ค. 2569 · สถานะ: อนุมัติแล้ว (implement เสร็จ — ดู `docs/qa/verification-log/2026-10-27-transfer-forward-modal-ux.md`)

## 1. สรุปความเข้าใจ

หน้า รายการส่งต่อ → แท็บ รอขึ้นรถ → ปุ่ม "ส่งต่อ" เปิด modal ที่ถ่ายของขึ้นพ่วง/หัว และเปิดหรือรวมเที่ยวในขั้นตอนเดียว
ฟอร์มเดิมใช้ยากเพราะ:

1. ช่องเรียงแบบกริด 2 คอลัมน์ไม่มีลำดับ — ศูนย์พัก (ซึ่งแทบไม่ต้องแก้) อยู่ช่องแรก ส่วนพ่วง/หัว (สิ่งที่ต้องเลือกจริง) อยู่แถวสอง
2. กฎ "เลือกพ่วงหรือหัวอย่างน้อย 1 คัน" อยู่เป็น hint ใต้ช่องหัวรถ ไม่บอกตอนกด — ผิดแล้วต้องรอ redirect กลับมาแล้ว modal ปิดและค่าที่กรอกหาย
3. ไม่รู้ล่วงหน้าว่าจะ "เปิดเที่ยวใหม่" หรือ "รวมเข้าเที่ยวที่เปิดอยู่" — บอกแค่ในคำอธิบายหัว modal
4. ไม่เห็นข้อมูลประกอบ (โรงพยาบาล, Manifest คงเหลือ) ต้องจำจากตาราง
5. ช่องน้ำหนักไม่มีหน่วย/เพดาน, ช่องรูปเป็น file input ดิบ (Choose File / No file chosen)
6. ไม่กันกดซ้ำ, ไม่เลื่อนเนื้อหาเมื่อจอเตี้ย, บนมือถือ modal ไม่เหมาะกับการกด

สมมติฐาน: ไม่เปลี่ยนกฎธุรกิจใน `TransferHubService::forwardTransaction` — แก้เฉพาะหน้าจอ, การส่งข้อมูลกลับเมื่อบันทึกไม่ผ่าน, และข้อมูลเที่ยวร่างสำหรับพรีวิว

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว

| สิ่งที่พบ | ไฟล์ / ตาราง | ตัดสินใจ | เหตุผล |
|---|---|---|---|
| Modal inline + `x-data` | `resources/views/transfer-hub/yard.blade.php` | ขยาย → ย้าย logic เป็น `Alpine.data('transferForward')` | กฎ UI: ไม่ใส่ `x-data` ยาว inline |
| Payload `openForward(tx)` | `yard.blade.php`, `TransferHubController::yard` (`$autoForward`) | ขยาย (เพิ่ม hospital, carNo, remainingKg, hubReceivedAt) | ปัจจุบันสร้าง payload ซ้ำ 2 ที่ → รวมเป็น helper เดียว |
| กฎรวมเที่ยวร่าง | `TransferHubService::attachLoadsToShipment` | ใช้ซ้ำ (แยก query เป็น method `findMergeableDraft`) | พรีวิวกับตอนบันทึกต้องใช้เงื่อนไขเดียวกัน |
| `forward()` | `TransferHubController` | ขยาย: error → `withInput()` + flag เปิด modal ค้าง | ค่าที่กรอกไม่หาย |
| `.form-control`, `.form-control-invalid`, `.btn` | `resources/css/app.css` | ใช้ซ้ำ | — |
| Test | `tests/Feature/TransferHubFlowTest.php` | ขยาย | — |

ตาราง/คอลัมน์: ไม่มีของใหม่

## 3. การเปลี่ยนแปลงฐานข้อมูล

ไม่มี — พรีวิวเที่ยวร่างใช้ index เดิม `tb_transfer_shipment (transfer_factory_id, status, shipment_date)`

## 4. ขั้นตอนการทำงาน

| # | งาน | ไฟล์ที่แตะ | วิธี verify |
|---|---|---|---|
| 1 | แยก `findMergeableDraft()` ใน service + ใช้ใน `attachLoadsToShipment` | `TransferHubService.php` | test เดิมผ่าน |
| 2 | Controller: ส่งรายการเที่ยวร่าง (ศูนย์พัก, พ่วง/หัว, trip_label, จำนวน, กก., คนขับ) 1 query + eager load; รวม payload ปุ่มส่งต่อเป็น helper เดียว | `TransferHubController.php` | feature test, ไม่มี N+1 |
| 3 | `forward()` ผิดพลาด → `back()->withInput()->with('forward_open', id)` | `TransferHubController.php` | feature test: error เปิด modal ค้าง |
| 4 | `resources/js/components/transfer-forward.js` (state, พรีวิวเที่ยว, ตรวจฟอร์มฝั่ง client, กันกดซ้ำ, focus trap) + ลงทะเบียนใน `shell.js` | JS | `npm run build` |
| 5 | Blade modal ใหม่ตาม mockup | `yard.blade.php` | ตรวจ 360/768/1280, keyboard, Esc |
| 6 | Tests + verification log | `TransferHubFlowTest.php`, `docs/qa/verification-log/` | AGENTS.md §3 |

## 5. ความปลอดภัย (OWASP)

- Validation ฝั่ง server คงเดิม (client validation เป็นตัวช่วยเท่านั้น); policy `update` คงเดิม
- ข้อมูลเที่ยวร่างที่ส่งไปหน้าเว็บจำกัดเฉพาะศูนย์พักที่ผู้ใช้เห็นอยู่แล้ว, ใช้ `@js()` escape
- รูป: `image|max:5120` คงเดิม

## 6. ประสิทธิภาพ

- เพิ่ม 1 query (เที่ยว draft ที่ active) + eager load `trailerCar/headCar/driver` + `withCount/withSum` items → ไม่มี N+1
- ไม่มี AJAX ต่อการเลือกรถ — พรีวิวคำนวณจากข้อมูลที่ฝังมากับหน้า

## 7. ความเสี่ยงและแผนถอยกลับ

- พรีวิวอาจไม่ตรงถ้ามีคนสร้างเที่ยวระหว่างเปิดหน้า → ข้อความ success หลังบันทึกยังบอกผลจริง (รวม/สร้างใหม่) เหมือนเดิม
- ถอยกลับ: revert ไฟล์ Blade/JS/Controller — ไม่มี migration
