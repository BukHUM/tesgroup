# Verification log: หน้าปิดงาน / คืนอุปกรณ์

- แผน: [`docs/plans/2026-11-09-end-of-day-ui.md`](../../plans/2026-11-09-end-of-day-ui.md)
- Mockup: [`docs/mockups/end-of-day/`](../../mockups/end-of-day/index.html) (อนุมัติ 9 พ.ย. 2569)
- วันที่: 9 พ.ย. 2569

## สิ่งที่เปลี่ยน (แอปอย่างเดียว ไม่แตะเซิร์ฟเวอร์/API)
- `lib/widgets/tes_status_card.dart` (ใหม่): โครงการ์ด ปุ่ม หัวข้อ ตัวเลข skeleton — ย้ายมาจาก `home_next_action_card.dart` หน้าตาเดิม; ปุ่มเพิ่ม `busy`
- `lib/widgets/tes_group_heading.dart` (ใหม่): หัวข้อกลุ่ม + ไอคอนสีในกรอบ — ย้ายมาจาก `home_menu.dart`
- `lib/home/home_greeting_row.dart`: `clock` ไม่บังคับ, ตั้ง `padding` ได้
- `lib/endofday/end_of_day_ui.dart`: เขียนใหม่ — การ์ดสถานะ (ค้าง / ครบ / โหลดไม่ได้ / กำลังโหลด), กลุ่มรายการ, แถวรถ/อุปกรณ์/พนักงาน, แผ่นยืนยัน (ลบ `DataTable` และ `EndOfDaySectionCard`)
- `lib/endofday/end_of_day_page.dart`: จัดหน้าใหม่ตาม mockup; หัวแอป "ปิดงาน"; โหลดไม่ได้ไม่บอกว่า "ไม่มีค้าง"; ยืนยันก่อนปิดงานเมื่อยังมีค้าง; สแกนสำเร็จ/ปิดงานสำเร็จแจ้งด้วย snackbar แทนกล่องให้กดตกลง; ลบฟิลด์ที่ไม่ได้ใช้ (`_requireEquipmentReturn`, `_canEndDay`, ตัวนับ)

## ผลการตรวจ
| รายการ | ผล |
|---|---|
| `flutter test test/end_of_day_ui_test.dart` (10 ข้อ: ค้าง/ครบ/โหลดไม่ได้/กำลังปิด/skeleton/แถว/กลุ่ม/แผ่นยืนยัน/จอ 360 + ตัวอักษร 2 เท่า) | ผ่าน — พบและแก้ป้ายสถานะดันแถวล้น 29 px ตอนตัวอักษรใหญ่ |
| `home_next_action_card_test`, `home_menu_factory_visit_visibility_test`, `home_next_action_test` หลังย้าย widget | ผ่านทั้งหมด (35 ข้อรวมไฟล์ปิดงาน) |
| `flutter test` ทั้งชุด | 475 ผ่าน / 2 ล้ม — 2 ข้อเดิม (`home_menu_parity`, `home_checkin_gate_banner`) ล้มที่ `MobileOfflineStatusBanner` เปิด sqflite ใน test เหมือนก่อนงานนี้ |
| `dart analyze` ไฟล์ที่แก้ | 0 error / 0 warning — info `use_build_context_synchronously` ในหน้าปิดงานเหลือ 7 (เดิม 13) เป็นรูปแบบเดิม `Services().postData(context)` |
| `dart format` ไฟล์ใหม่/เขียนใหม่ | จัดรูปแล้ว — `end_of_day_page.dart` ไม่ผ่านตั้งแต่ HEAD จึงไม่จัดทั้งไฟล์ |
| ภาพ render จาก widget test (ฟอนต์ไทยของ Windows) 4 สถานะ | ตรงกับ mockup |
| ลองบนเครื่องจริง / emulator | **ยังไม่ได้ทำ** — เครื่องนี้ไม่มี AVD |
