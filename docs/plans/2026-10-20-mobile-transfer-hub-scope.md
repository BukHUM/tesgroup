# แผน: ปิดช่องว่างกฎสายงาน/ภูมิภาค และชื่อประเภทรถ ฝั่ง mobile app (Transfer Hub)

- วันที่: 2026-10-20
- ขอบเขต: `app/Services/Transfer/TransferHubService.php`, `app/Http/Controllers/Api/MobileTransferHubController.php`, `app/Enums/VehicleKind.php`, `mobile_app/lib/transfer_hub/transfer_hub_yard_page.dart`, เทสต์ทั้งสองฝั่ง, `docs/design/api/MOBILE_API_CONTRACT.md`

## เป้าหมาย

1. เจ้าหน้าที่สายงานเห็นและทำรายการได้เฉพาะรายการในสายงานตัวเอง ทั้งบนเว็บและ API มือถือ (Super Admin ยังเห็นทั้งหมด)
2. การรับเข้าศูนย์พัก (`receive`) และการถ่ายขึ้นรถ (`loads`) บังคับกฎสายงานฝั่งเซิร์ฟเวอร์
3. API ส่ง `vehicle_kind_label` ภาษาไทยมาให้แอป แอปไม่แสดงค่าดิบ เช่น `head_10w`
4. การสร้าง/แก้เที่ยวผ่าน API ต้องบังคับให้คนขับและหัว/พ่วงอยู่ในภูมิภาคเดียวกับโรงกำจัดปลายทาง เหมือนที่เว็บบังคับแล้ว

## ของที่ใช้ซ้ำ (Reuse)

- `TransactionUnifiedQueryService::applyWorkRouteScope()` (กรองรายการ/loads ตามสายงาน)
- `TransferHubService::actorRouteScopeError()` (ตรวจรายการตามสายงานของผู้กระทำ) ใช้ทั้งเว็บและมือถือ
- `App\Support\FactoryRouteScope` (กรองคนขับ/รถตามภูมิภาคโรงกำจัด)
- `App\Enums\VehicleKind::label()` (ป้ายภาษาไทย) เพิ่ม `labelOf(?string)` เพื่อให้ controller ใช้ซ้ำได้

## ขั้นตอน

1. `VehicleKind`: เพิ่ม `labelOf(?string $value): ?string`
2. `TransferHubService`
   - `receiveAtHub()`: หลังเช็คกรณีรับแล้ว เรียก `actorRouteScopeError([$transaction], $actorId)`
   - `createLoad()`: เรียก `actorRouteScopeError([$transaction], $actorId)` ก่อนเขียนข้อมูล (ครอบคลุม `forwardTransaction` ด้วย)
   - แยก `crewRouteScopeError(Factory, ?User, array<label, Car>)` จากโค้ดใน `createShipmentWithItems` ให้ใช้ร่วมกัน
   - `createShipment()` (loads-based): ตรวจ scope ของ transaction ใน loads และตรวจภูมิภาคของคนขับ/หัว/พ่วงเมื่อมีปลายทาง
   - `updateShipmentMeta()`: ถ้าการเรียกนี้ส่ง destination หรือ crew มา ให้ตรวจ crew ทั้งชุดกับปลายทางที่มีผลหลังอัปเดต
3. `MobileTransferHubController`
   - inject `TransactionUnifiedQueryService`
   - `yardQueue`: กรอง `yard` และ `unassigned_loads` ด้วย `applyWorkRouteScope` (loads ผ่าน `whereHas('transaction')`)
   - เพิ่ม `vehicle_kind_label` ใน `cars` และ `unassigned_loads`
4. แอป Flutter: `transferCarOptionLabel(car)` แสดง `car_no · ป้ายไทย` (ถ้าไม่มีประเภทแสดงแค่ทะเบียน) ใช้ใน dropdown ถ่ายขึ้นรถ
5. เทสต์ backend ใหม่ 4 รายการใน `tests/Feature/TransferHubFlowTest.php` (ใช้ helper `seedViaTransferTransaction` / `ensureCar` ร่วมกับเทสต์เดิม ไม่แยกไฟล์เพื่อไม่ให้ซ้ำโค้ด)
6. เทสต์ Flutter ใหม่ `mobile_app/test/transfer_car_label_test.dart`
7. อัปเดต `docs/design/api/MOBILE_API_CONTRACT.md` และ `docs/qa/verification-log/2026-10-20-mobile-transfer-hub-scope.md`

## DB

ไม่มีการเปลี่ยน schema และไม่เพิ่ม index (ใช้คอลัมน์ `route_parent_zone_id` และตารางสายงานเดิม)

## ความปลอดภัย (OWASP)

- A01 Broken Access Control: การตรวจสายงานทำฝั่งเซิร์ฟเวอร์ ไม่พึ่งแอป; ตอบ 422 พร้อมข้อความไทย เมื่อนอกสาย
- A03 Injection: ไม่มี raw SQL; ใช้ query builder เดิม
- A04 Insecure Design: ตรวจภูมิภาคใน service ที่ใช้ร่วม เพื่อไม่ให้มีทางเลี่ยงทาง API

## ความเสี่ยง

- `updateShipmentMeta` ถูกใช้โดยหน้าเว็บแก้เที่ยวด้วย การตรวจ crew ใหม่จะมีผลกับเว็บด้วย ต้องรันเทสต์ TransferHub ทั้งชุดเพื่อดูว่าไม่มี fixture เดิมพัง
- ข้อความ error เดิมของ `createShipmentWithItems` ต้องคงเดิม (เทสต์เดิมตรวจข้อความ)

## การตรวจสอบ (Verification)

- Backend: `php artisan test -c phpunit.mysql.xml --filter=TransferHub` และ `--filter=MobileTransferHubScope`, `./vendor/bin/pint --test` สำหรับไฟล์ที่แก้
- Flutter: `dart format --set-exit-if-changed` บนไฟล์ที่แก้, `flutter analyze`, `flutter test test/transfer_car_label_test.dart test/transfer_hub_yard_page_test.dart`
