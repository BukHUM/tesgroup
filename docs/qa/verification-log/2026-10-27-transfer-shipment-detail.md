# Verification log: หน้ารายละเอียดรายการส่งต่อ (ดู → แก้ไข)

- แผน: `docs/plans/2026-10-27-transfer-shipment-detail-view-edit.md`
- Mockup: `docs/mockups/transfer-shipment-detail/` (อนุมัติ 27 ต.ค. 2569)
- วันที่: 27 ต.ค. 2569

## สิ่งที่เปลี่ยน
- `TransferShipment::departureBlockers()` — กฎ "ขาดอะไรก่อนออกเดินทาง" ที่เดียว ใช้ทั้ง `markDeparted` และเช็กลิสต์ในหน้า
- `TransferHubService::updateShipmentMeta` รับ `shipment_date` (เฉพาะเที่ยวร่าง); เพิ่ม `saveShipmentEdit()` บันทึกข้อมูลเที่ยว + เพิ่มรายการในครั้งเดียว (ไม่ผ่านแล้วไม่บันทึกอะไร)
- `TransferHubController`: ตัวเลือกคนขับ/รถ/ปลายทางใช้ร่วมกับหน้าเพิ่ม; `updateShipment` รับ `shipment_date` + `add_transaction_ids[]`
- `resources/js/components/shipment-crew-form.js` (`Alpine.data('shipmentCrewForm')`) ใช้ร่วมสองหน้า; ลบ inline script ออกจาก `shipment-create.blade.php`
- `shipment-show.blade.php`: โหมดดู/แก้ไขตาม mockup
- ไม่มี migration; Mobile API เรียก `updateShipmentMeta` เดิมได้ (พารามิเตอร์ใหม่เป็น optional ท้ายสุด)

## ผลการตรวจ
| รายการ | ผล |
|---|---|
| `php artisan test -c phpunit.mysql.xml --filter=TransferHubFlowTest` (24 tests, 301 assertions) | ผ่าน |
| `./vendor/bin/pint --test` เฉพาะไฟล์ที่แก้ (Controller, Model, Service, TransferHubFlowTest) | ผ่าน |
| `./vendor/bin/pint --test` ทั้งโปรเจกต์ | ล้มหลายไฟล์ที่ไม่ได้แตะ (มีอยู่ก่อนแล้ว) |
| `npm run build` | ผ่าน |
| `./vendor/bin/phpstan analyse` | รันไม่ได้ — ยังไม่ได้ติดตั้ง |
| 360 / 768 / 1280 px, keyboard, focus ring | **ยังไม่ได้ตรวจในเบราว์เซอร์** |
| หน้าเพิ่มรายการส่งต่อหลังเปลี่ยนมาใช้ script ร่วม | ครอบด้วย feature test เท่านั้น ยังไม่ได้ลองในเบราว์เซอร์ |
| `php artisan test` ทั้งชุด / `migrate:fresh` | ยังไม่ได้รัน |
