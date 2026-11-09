# Verification log — Mobile transfer hub: สายงาน, ภูมิภาค, ป้ายประเภทรถ

- วันที่: 2026-10-20
- แผน: [docs/plans/2026-10-20-mobile-transfer-hub-scope.md](../../plans/2026-10-20-mobile-transfer-hub-scope.md)
- ขอบเขต: API `api/mobile/transfer-hub/*` และหน้ารายการหน้าลานในแอป Flutter

## สิ่งที่เปลี่ยน

| ไฟล์ | การเปลี่ยนแปลง |
|---|---|
| `app/Enums/VehicleKind.php` | เพิ่ม `labelOf(?string)` |
| `app/Services/Transfer/TransferHubService.php` | `receiveAtHub` / `createLoad` ตรวจสายงาน; `createShipment` ตรวจสายงานรายการ + ภูมิภาคคนขับ/หัว/พ่วง; `updateShipmentMeta` ตรวจ crew ทั้งชุดกับปลายทางที่มีผล; แยก `crewRouteScopeError` / `scopedCrewError` ใช้ร่วมกับ `createShipmentWithItems` |
| `app/Http/Controllers/Api/MobileTransferHubController.php` | `yardQueue` กรอง `yard` + `unassigned_loads` ตามสายงาน; เพิ่ม `vehicle_kind_label` ใน `cars[]` และ `unassigned_loads[]` |
| `mobile_app/lib/transfer_hub/transfer_hub_yard_page.dart` | dropdown ถ่ายขึ้นรถแสดง `ทะเบียน · ป้ายไทย` แทนค่าดิบ (`transferCarOptionLabel`) |
| `docs/design/api/MOBILE_API_CONTRACT.md` | ระบุกฎสายงาน/ภูมิภาค และตารางค่า `vehicle_kind` |

ไม่มีการเปลี่ยน schema และไม่มี migration

## เทสต์ที่รันจริง

| คำสั่ง | ผล |
|---|---|
| `php artisan test -c phpunit.mysql.xml --filter="TransferHub\|VehicleKind\|CarPolicy\|MobileTransferHub"` | ผ่าน 38 / 38 (457 assertions) รวม 4 เทสต์ใหม่: `mobile yard queue and loads show only officer work routes`, `mobile receive and load are blocked outside officer work route`, `mobile yard queue sends thai vehicle kind labels`, `mobile shipment rejects crew outside destination region` |
| `./vendor/bin/pint --test` (ไฟล์ PHP ที่แก้) | ผ่าน |
| `php artisan test -c phpunit.mysql.xml tests/Feature/MobileMenuAccessMiddlewareTest.php` | ผ่าน 5 / 5 |
| `php artisan test -c phpunit.mysql.xml tests/Feature/MobileBacklogResolutionHttpTest.php` | ผ่าน (รันเดี่ยว) |
| `dart format` (ไฟล์ Flutter ที่แก้) | ผ่าน (จัดรูปแบบ 1 ไฟล์) |
| `flutter analyze` (ไฟล์ที่แก้) | No issues found |
| `flutter test test/transfer_car_label_test.dart test/transfer_hub_yard_page_test.dart` | ผ่าน 4 / 4 |

### หมายเหตุเรื่องการรันชุด Mobile ทั้งหมด

การรัน `--filter=Mobile` ทั้งชุดในครั้งเดียวมีเทสต์ล้มจำนวนมาก สาเหตุคือเทสต์บางไฟล์สร้างตาราง (`Schema::create`) เองโดยไม่ใช้ RefreshDatabase แล้วตารางค้างไปกระทบไฟล์ถัดไป (เช่น `personal_access_tokens already exists`) และมีเทสต์ logging config ที่ล้มเมื่อรันร่วมกับไฟล์อื่น เมื่อรันแยกไฟล์ `MobileMenuAccessMiddlewareTest`, `MobileBacklogResolutionHttpTest` และชุด TransferHub ผ่านหมด จึงไม่พบว่าการแก้รอบนี้ทำให้เทสต์ Mobile อื่นล้ม แต่ยังไม่ได้ทดสอบ baseline ก่อนแก้ซ้ำเพื่อยืนยัน ปัญหานี้เป็นหนี้ทางเทสต์ที่มีอยู่ก่อนรอบนี้

## ยังไม่ได้ทำ / ข้อควรรู้

- ยังไม่ได้รันแอป Flutter บนอุปกรณ์จริง (ตรวจด้วยเทสต์ widget/unit และ analyze เท่านั้น)
- `receiveAtHub` ตรวจสายงานของผู้กระทำ (actor) ตามกฎเดียวกับหน้ารายการเก็บขน ผู้ใช้ที่ไม่ได้ผูกสายงานยังทำได้ทุกรายการตามเดิม
