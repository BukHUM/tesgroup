# Verification log: มือถือ — เที่ยวส่งต่อเฉพาะคนขับ + รายการในเที่ยว

- แผน: `docs/plans/2026-10-27-mobile-transfer-driver-scope.md`
- วันที่: 27 ต.ค. 2569

## สิ่งที่เปลี่ยน
- `MobileTransferHubController`: `shipmentsVisibleTo()` (แอดมินเห็นทั้งหมด / คนอื่นเฉพาะคนขับหรือผู้สร้าง) ใช้ใน `shipments()` และ `updateShipment()` (เที่ยวของคนอื่น = 404); `shipments()` ส่ง `items[]` เพิ่ม
- `transfer_hub_haul_page.dart`: การ์ดเที่ยวแสดงรายการเก็บขน (เลขที่ · โรงพยาบาล · น้ำหนัก)
- ไม่มี migration

## ผลการตรวจ
| รายการ | ผล |
|---|---|
| `php artisan test -c phpunit.mysql.xml --filter=TransferHubFlowTest` (25 tests, 304 assertions; มี `test_mobile_shipments_are_scoped_to_driver_and_list_items`) | ผ่าน |
| `./vendor/bin/pint --test` (ไฟล์ที่แก้) | ผ่าน |
| `flutter analyze lib/transfer_hub` | ผ่าน |
| `flutter test` | 426 ผ่าน / 3 ล้ม — 3 ข้อเป็น test หน้าโฮม (`home_checkin_gate_banner`, `home_menu_factory_visit_visibility`, `home_menu_parity`) ล้มเหมือนเดิมเมื่อ stash การแก้ออก |
| `dart format --set-exit-if-changed` ไฟล์ที่แก้ | ไม่ผ่าน — ไฟล์เดิมใน HEAD ก็ไม่ผ่านอยู่แล้ว (ไม่ได้จัดรูปทั้งไฟล์เพื่อไม่ให้ diff ปน) |
| ลองบนเครื่อง/อีมูเลเตอร์ (เปิดหน้าเที่ยวส่งต่อ ตรวจรายการในการ์ด) | **ยังไม่ได้ตรวจ** |
| mockup ของการ์ดที่เพิ่มรายการ | ไม่ได้ทำ — เพิ่มข้อความในการ์ดเดิม ไม่ใช่หน้าใหม่ |
