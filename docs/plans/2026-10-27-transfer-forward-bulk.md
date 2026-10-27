# แผนงาน: เลือกหลายรายการแล้วส่งต่อพร้อมกัน

- Requirement: คำขอในแชต 27 ต.ค. 2569 — "เลือกหลายรายการเพื่อนำขึ้นรถ ไม่ต้องทำทีละรายการ" (ต่อยอด `docs/plans/2026-10-27-transfer-forward-modal-ux.md`)
- Mockup: [`docs/mockups/transfer-forward-bulk/`](../mockups/transfer-forward-bulk/index.html)
- วันที่: 27 ต.ค. 2569 · สถานะ: อนุมัติแล้ว (implement เสร็จ — ดู `docs/qa/verification-log/2026-10-27-transfer-forward-bulk.md`)

## 1. สรุปความเข้าใจ

หน้างานจริงมักนำหลายรายการขึ้นพ่วง/หัวคันเดียวกันในรอบเดียว แต่ปุ่ม "ส่งต่อ" ทำได้ทีละรายการ ต้องเปิด modal และเลือกรถซ้ำทุกครั้ง

แนวทาง: ติ๊กเลือกหลายแถวในแท็บรอขึ้นรถ → แถบ "ส่งต่อที่เลือก (N)" → modal เดียว เลือกรถ/คนขับ/ปลายทางครั้งเดียว ทุกรายการเข้าเที่ยวเดียวกัน (ใช้กฎรวมเที่ยวร่างเดิมที่มีอยู่)

ข้อตกลงที่ตอบแล้ว (27 ต.ค. 2569):
1. เลือกได้เฉพาะศูนย์พักเดียวกัน — แถวที่ศูนย์พักต่างกันจะติ๊กไม่ได้ (บอกเหตุผลที่ tooltip)
2. น้ำหนักเริ่มต้น = Manifest คงเหลือของแต่ละรายการ แก้รายแถวได้ (ถ่ายขึ้นบางส่วนได้)
3. บางรายการไม่ผ่าน → บันทึกรายการที่ผ่านก่อน modal เปิดค้างเหลือเฉพาะรายการที่ไม่ผ่านพร้อมเหตุผลรายแถว กดซ้ำจะรวมเข้าเที่ยวเดิม

สมมติฐานเพิ่ม (ยืนยันได้ตอนอนุมัติ mockup):
- โหมดหลายรายการไม่เปลี่ยนศูนย์พัก (แสดงอย่างเดียว) — การย้ายศูนย์พักยังทำได้ในโหมดทีละรายการ
- รูปถ่ายเป็นรูปเดียวใช้ร่วมทุกรายการ
- จำกัดไม่เกิน 50 รายการต่อครั้ง
- ปุ่ม "ส่งต่อ" ท้ายแถวเดิมยังอยู่ (เปิด modal เดียวกัน ด้วย 1 รายการ)
- รายการที่ "ขึ้นรถแล้ว รอผูกเที่ยว" เลือกรวมได้ (ไม่ต้องกรอกน้ำหนัก ใช้รถเดิมของรายการนั้น — ถ้ารถไม่ตรงกับที่เลือก ให้แจ้งเป็นรายการไม่ผ่าน)

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว

| สิ่งที่พบ | ไฟล์ / ตาราง | ตัดสินใจ | เหตุผล |
|---|---|---|---|
| ส่งต่อรายการเดียว (สร้างโหลด + เข้าเที่ยว/รวมเที่ยวร่าง) | `TransferHubService::forwardTransaction` | ใช้ซ้ำ เรียกวนต่อรายการ | รายการแรกสร้างเที่ยว รายการถัดไปรวมเข้า (`findMergeableDraft`) อยู่แล้ว ไม่ต้องเขียนกฎซ้ำ |
| Modal ส่งต่อ + Alpine `transferForward` | `yard.blade.php`, `resources/js/components/transfer-forward.js` | ขยาย | เพิ่มโหมดหลายรายการใน component เดิม ไม่ทำ modal ที่สอง |
| คอลัมน์ติ๊กเลือก + คลิกแถวไม่ชน | `components/list-row-select.blade.php`, `.tes-list-row-select`, `list-clickable-rows.js` | ใช้ซ้ำ | pattern เดิมของโปรเจกต์ (เช่น หน้ารถ) |
| `forwardPayload()` / `mergeableDraftsForPreview()` | `TransferHubController` | ขยาย (เพิ่ม `hubId` ต่อแถว มีอยู่แล้ว) | |
| Validation ใน `forward()` | `TransferHubController::forward` | แยกเป็น Form Request ใช้ร่วมกับ endpoint ใหม่ | กฎ: validation ของ create/update ใช้ที่เดียว |
| รูปถ่ายโหลด | `TransferHubService::createLoad` | ขยาย: รับ path ที่เก็บแล้วได้ | เก็บไฟล์ครั้งเดียวใช้ร่วมทุกรายการ |

## 3. การเปลี่ยนแปลงฐานข้อมูล

ไม่มี — ใช้ตาราง/ดัชนีเดิม (`tb_transfer_load`, `tb_transfer_shipment`, `tb_transaction`)

## 4. ขั้นตอนการทำงาน

| # | งาน | ไฟล์ที่แตะ | วิธี verify |
|---|---|---|---|
| 1 | `TransferHubService::forwardTransactions()` — วนต่อรายการ (แต่ละรายการ `DB::transaction` ของตัวเอง), เก็บรูปครั้งเดียว, คืนผลรายแถว (ok/ข้อความ/เที่ยวที่เข้า) | `TransferHubService.php` | unit/feature test |
| 2 | `ForwardTransactionsRequest` (Form Request) + route `POST /transfer-hub/forward-batch` + `forwardBatch()` ใน controller (`authorize('update', $tx)` ต่อรายการ, จำกัด 50, ปฏิเสธรายการที่ศูนย์พักไม่ตรง) | Request, Controller, `routes/web.php` | feature test: ผ่านทั้งหมด / บางส่วน / ศูนย์พักไม่ตรง / ไม่มีสิทธิ์ |
| 3 | ผลลัพธ์บางส่วน: flash สรุป + `withInput` เฉพาะรายการที่ไม่ผ่าน + ข้อความรายแถว | Controller, Blade | feature test |
| 4 | JS: เลือกหลายแถว, เลือกทั้งหมด (เฉพาะศูนย์พักเดียวกับรายการแรกที่เลือก), ล็อกแถวต่างศูนย์พัก, แถบ sticky, โหมด modal หลายรายการ (รายการ/น้ำหนักรายแถว/เอาออก) | `transfer-forward.js` | `npm run build`, ทดสอบหน้าจริง |
| 5 | Blade: คอลัมน์ checkbox, แถบเลือก, modal ตาม mockup | `yard.blade.php` | 360/768/1280, keyboard |
| 6 | Tests + verification log | `TransferHubFlowTest.php`, `docs/qa/verification-log/` | AGENTS.md §3 |

## 5. ความปลอดภัย (OWASP)

- Broken Access Control: `authorize('update')` ทุกรายการ; รายการที่ไม่มีสิทธิ์ถูกรายงานเป็น "ไม่ผ่าน" ไม่ทำให้ทั้งชุดล้ม
- Input: `transaction_ids`/`items` เป็นรายการ id ที่ `exists`, ไม่เกิน 50, ไม่ซ้ำ; น้ำหนักตรวจเทียบ Manifest คงเหลือฝั่ง server (เดิม) — ไม่เชื่อ client
- Race/ซ้ำ: ตรวจสถานะรายการ ณ ตอนบันทึกต่อรายการ (service เดิมตรวจ `hub_received_at`/`completed_at` และน้ำหนักเกิน) — กดซ้ำไม่สร้างโหลดซ้ำเพราะยอดคงเหลือลดแล้ว
- ไฟล์รูป: `image|max:5120` เหมือนเดิม เก็บใน disk `local`

## 6. ประสิทธิภาพ

- Query ต่อรายการเท่ากับ `forwardTransaction` เดิม × N (สูงสุด 50) บน request เดียว — ยอมรับได้ (งานเขียนไม่ใช่ hot path) แต่ eager load `transferLoads`/`details` ของรายการที่เลือกครั้งเดียวด้วย `whereIn`
- หน้ารายการ: ไม่มี query เพิ่ม (ข้อมูลแถวมีใน payload อยู่แล้ว)

## 7. ความเสี่ยงและแผนถอยกลับ

- บางส่วนสำเร็จแล้วล้ม (เครือข่ายตัดกลาง): เที่ยวที่สร้างแล้วยังคงอยู่ รายการที่เหลือยังอยู่ในรอขึ้นรถ — เปิดหน้าใหม่แล้วเลือกต่อได้ ไม่มีข้อมูลค้างครึ่งทาง เพราะแต่ละรายการเป็นหน่วยเดียวกัน
- ถอยกลับ: revert Blade/JS/Controller/route/Request — ไม่มี migration
