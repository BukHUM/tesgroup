# Verification: Transfer Hub / ศูนย์พักขนถ่าย

วันที่: 19 ต.ค. 2569
แผน: `docs/plans/2026-10-19-transfer-hub-staging.md`
REQ: `docs/requirements/REQ-transfer-hub-staging.md`

## Commands run

| Command | Result |
|---|---|
| `php artisan test -c phpunit.mysql.xml --filter=TransferHub` | 6 passed (Unit enums + Feature flow) |
| Feature: receive at hub / block complete / load split + NON complete | ✔ |

## อัปเดต 20 ต.ค. 2569 — ศูนย์พักใช้ลิสต์เดียวกับโรงกำจัด

- ช่อง "ศูนย์พัก / ขนถ่าย" ในฟอร์มเพิ่ม/แก้ไขรายการเปลี่ยนจาก `<select>` แยก (กรองเฉพาะโรงที่ติ๊ก `can_receive_transfer` ทำให้ลิสต์ว่าง/ไม่ตรงสายงาน) เป็น dropdown ค้นหาชุดเดียวกับช่องโรงกำจัด (`transfer-factory-picker.blade.php` ใช้ partial ร่วมทั้ง create/edit)
- แหล่งข้อมูลชุดเดียวกัน: `allFactories` (`$factories` จาก `factoriesForTransactionForm`) และตัวกรองตัวเดียวกัน `factoryMatchesSelectedHospital` (สัญญาโรงพยาบาล → สายงาน → ภูมิภาค → ทั้งหมด) ใน `create-scripts.blade.php` (type `transfer_factory`) — แสดงเฉพาะโรงของสายงาน/ภูมิภาคที่เลือก, ล้างค่าอัตโนมัติเมื่อเปลี่ยนโรงพยาบาล/สายงาน, เปิดใช้เมื่อเลือกโรงพยาบาลแล้วและโหมดเป็น "พักที่ศูนย์ขนถ่าย"
- เซิร์ฟเวอร์: `TransactionDeliveryRules::afterValidation` เลิกบังคับธง `can_receive_transfer` และตรวจศูนย์พักด้วย `TransactionFactorySelectionService::factoryIsAllowed` ตัวเดียวกับโรงกำจัด (error เมื่ออยู่นอกสายงาน/ภูมิภาค); `TransferHubService` (receive/shipment) เลิกบังคับธงเดียวกัน มิฉะนั้นโรงที่เลือกจากลิสต์จะจบขาเก็บไม่ได้
- Verify: `php artisan test -c phpunit.mysql.xml --filter=TransferHub` → **8 passed** (เพิ่มเคส: รับศูนย์โดยโรงไม่ติ๊กธง ✔, ศูนย์พักใน/นอกสายงานตามลิสต์โรงกำจัด ✔) · Blade compile 4 ไฟล์ ✔ · Node `--check` สคริปต์ฟอร์ม ✔ · Pint ✔

## อัปเดต 20 ต.ค. 2569 — ตัวเลือกทีมงานถัดไป (ทีมลาก)

- เดิม: `tb_transfer_shipment.driver_id` + API รองรับ แต่หน้าเว็บไม่มีตัวเลือกเลย (ฟอร์มสร้างเที่ยวที่คิวศูนย์และหน้ารายละเอียดเที่ยวมีแค่หัว/พ่วง/ปลายทาง)
- เพิ่มช่อง "คนขับทีมลาก (ทีมงานถัดไป)" (ตำแหน่ง 501) ในฟอร์มสร้างเที่ยว (คิวศูนย์พัก) และหน้ารายละเอียดเที่ยว (แก้ได้ก่อนปิดเที่ยว), แสดงคอลัมน์ "ทีมลาก" ในรายการเที่ยว, API มือถือคืน `driver_name` และแอปทีมลากแสดงชื่อคนขับ
- `markDeparted` บังคับต้องมีคนขับทีมลากก่อนออกจากศูนย์ (เดิมบังคับแค่ปลายทาง+หัว+พ่วง)
- ฟอร์มรายการเก็บขนเพิ่มคำใบ้ว่า ทีมงานถัดไปไม่ได้เลือกในหน้านี้ — เลือกตอนสร้างเที่ยวส่งต่อ
- Verify: `php artisan test -c phpunit.mysql.xml --filter=TransferHub` → **9 passed** (เพิ่มเคส: ไม่ระบุทีมลาก → ออกเดินทางไม่ได้, ระบุแล้วออกได้ ✔) · Blade compile ✔ · Pint ✔

## อัปเดต 20 ต.ค. 2569 — ปลายทางโหมดพักศูนย์เลือกได้ทุกโรง

- โหมด `via_transfer`: ช่องโรงกำจัดมูลฝอย (ปลายทาง) ไม่กรองตามโรงพยาบาล/สายงาน/ภูมิภาคอีก — เลือกได้ทุกโรงที่ใช้งานอยู่ (เจ้าหน้าที่ส่งต่อหลายที่หลายภาค) และเลือกได้แม้ยังไม่เลือกโรงพยาบาล; โหมดส่งตรงยังกรองแบบเดิม, ศูนย์พักยังกรองตามสายงานแบบเดิม
- JS: เพิ่ม `factoryMatchesDestination` (ใช้เฉพาะช่องปลายทาง), `clearFactoryIfInvalid` เคารพโหมด, แสดงคำใบ้สีฟ้าใต้ช่องปลายทางเมื่อเป็นโหมดพักศูนย์, สลับโหมดแล้วตรวจค่าที่เลือกไว้ใหม่
- เซิร์ฟเวอร์: `TransactionWriteGuard::assertRouteHospitalAndFactory(..., $allowAnyFactory)` — Create/Update/CompleteEdit ส่ง `true` เมื่อ `delivery_mode=via_transfer` ข้ามการตรวจปลายทางในสายงาน (ยังตรวจว่าเป็นโรงที่ใช้งานอยู่)
- Verify: `php artisan test -c phpunit.mysql.xml --filter=TransferHub` → **10 passed** (เพิ่มเคส: ส่งตรงปฏิเสธโรงนอกภาค / พักศูนย์ผ่านโรงนอกภาค ✔) · Node `--check` ✔ · Blade compile ✔ · Pint ✔

## อัปเดต 20 ต.ค. 2569 — เมนูไม่แสดงในแถบข้างจริง

- ต้นเหตุ: เมนูเดิมเพิ่มไว้เฉพาะ `config/navigation.php` (ใช้กับ sidebar component ใหม่) แต่ทุกหน้าที่ใช้งานจริงใช้ `layouts/partials/authenticated-shell` → `sidebar-nav.blade.php` ซึ่งเป็นเมนู hardcoded อีกชุด จึงไม่มีลิงก์ศูนย์พักเลย
- แก้: เพิ่มลิงก์ คิวศูนย์พัก/ขนถ่าย · เที่ยวส่งต่อ · รายงานขนถ่าย ใต้กลุ่ม "รายการเก็บขน" ใน `sidebar-nav.blade.php` และเพิ่ม `transfer-hub.*` ในเงื่อนไขเปิดกลุ่มอัตโนมัติ
- Verify: Blade compile ✔ · route ทั้ง 3 เส้นสร้าง URL ได้ ✔ · `NavigationConfigTest` ผ่าน ✔

## Covered behaviour

- `hub_received_at` ตั้งแล้ว · `completed_at` ยัง null
- `completeAtFactory` ถูกบล็อกหลังรับที่ศูนย์ (ยกเว้นจาก shipment complete)
- แยก Manifest ไป 2 พ่วง → สร้างเที่ยว → depart → NON หัว/พ่วง → `completed_at` ทั้ง TX
- Mobile list exclude `hub_received_at` (`MobileOpenTransactionListQuery`)
- API `/api/mobile/transfer-hub/*` + เมนู remote `menu_transfer_hub` / `menu_transfer_haul`
- เว็บ: คิวศูนย์ / เที่ยว / รายงาน + ปุ่มจบขาเก็บบนหน้า show

## Not verified here

- UAT สนามสาย NE-PL เทียบแถว Excel จริง (เที่ยว 10, 119–123)
- Flutter UI บน emulator (analyze/test แยกถ้ามีเครื่อง)
- `phpstan` / full suite / `npm run build` — รันตาม AGENTS §3 เมื่อ merge

## Risks

- MVP: 1 พ่วงหลักต่อ shipment — เที่ยวหลายพ่วงใน Excel อาจต้องขยาย `shipment_unit` ภายหลัง

## UI spacing fix (2026-10-20)
- Root cause: 4 transfer-hub views used class `page-gutter` which is defined only in resources/css/ui-kit.css (not imported by app.css) -> horizontal padding computed 0px; content flush/clipped at sidebar edge, filter form pushed off right edge.
- Fix: wrappers changed to standard `p-6 space-y-6` (same as transactions/hospitals/factories); page titles aligned to standard `text-2xl font-bold text-gray-900` + `text-gray-600` subtitle.
- Browser-verified (tesgroup.local, 1536px): before h1 x=256 pad=0; after h1 x=280 y=89 pad=24px, tables/panels inset 24px both sides on yard/shipments/report. Sidebar submenu links measured identical spacing (h=34, step 35-36px) for old and new items.
- Tests: php artisan test -c phpunit.mysql.xml --filter=TransferHub -> 10 passed (35 assertions).

## Shipments list columns per user annotation (2026-10-20)
- Columns now: trip, date, license plates head/trailer (car_no, fallback to loaded-onto cars), next team (haul driver), destination factory full name, weight renamed Manifest -> 'weight (kg)', NON column removed, latest status badge + timestamp.
- Status reads tb_transfer_shipment.status, the same row updated by mobile haul actions (depart/arrive/complete), so web list always shows the latest mobile status.
- New feature test: shipments list shows plate/team/destination/weight/latest status (departed via service = same write path as mobile). TransferHub suite: 11 passed (50 assertions). Pint passed.

## Demo seed script + real-data UAT (2026-10-20)
- New: php scripts/seed-transfer-hub-demo.php (artisan transfer-hub:seed-demo) — random current open transactions -> via_transfer + hub received; dry-run default, production guard, backup JSON + --undo. Demo manifest 50.00 kg detail created when missing (deleted on undo). NOTE: CLI shell points to tesgroup_test; run with DB_DATABASE=tesgroup for the web-visible dev DB.
- Found+fixed: hub dropdowns empty because no factory has can_receive_transfer=1; hubs list now = all active factories (same list as disposal) in web controller (3 queries) + mobile controller.
- Browser UAT on real data: seeded TN-2610180005, TN-2610020003, TN-2608310006; created load (1ฒธ 1343, 50 kg, remaining -> 0.00); created shipment 1/69 from web form; shipments list row verified: plate fallback, transport officer, destination full name, weight 50.00, latest status badge.
- Tests: TransferHub suite 11 passed (50 assertions); Pint passed.

## Dismissible flash alerts (2026-10-20)
- New shared component resources/views/components/ui/flash-alerts.blade.php (x-ui.flash-alerts): success/error flash with Alpine close button. Replaced inline alerts in transfer-hub yard/shipments/shipment-show; partials/form-flash-alerts.blade.php now delegates to it (mb-4) so equipment/vehicle/tank forms get dismiss too.
- Browser-verified: after creating a load, success alert shows close (x); clicking hides it (display:none).
- Tests: TransferHub suite 11 passed (50 assertions).

## Transfer overview UX merge + sidebar simplify (2026-10-20)
- Sidebar submenu under collection now only 4 items: collection list, at-disposal list, transfer list (new combined page), cancel requests (removed hub queue / shipments / transfer report sub-items; synced config/navigation.php).
- transfer-hub.yard rebuilt as 'transfer list' overview like factory-visits page: x-page-header, 5 status-group cards (awaiting load-on, awaiting grouping, awaiting depart, in transit, completed) with real counts + anchors, 3 grouped panels (backlog/load form, grouping/create shipment, recent shipments with latest mobile status). Shipments table extracted to partial shared with shipments page.
- Tests: TransferHub 12 passed (61 assertions) incl. new overview grouping test; NavigationConfigTest + SidebarPreferenceTest pass (earlier failures were leaked DB_DATABASE env in shell, cleared). Browser-verified counts 3/1/1/0/0 with demo data.

## Transfer groups as tabs (2026-10-20)
- Yard overview converted from 3 stacked panels to URL-driven tabs (x-ui.tabs + TabSelection): backlog / grouping / shipments, labels include pending counts; hub filter preserved across tabs (fullUrlWithQuery); stat cards link into matching tabs; filter card aligned to transactions-index pattern.
- Tests: TransferHub 12 passed (66 assertions) incl. per-tab assertions; Pint fixed+passed.

## Merge load-on + grouping into one step (2026-10-20)
- Field feedback: crew knows vehicle/trailer in advance, so 'loaded, awaiting grouping' as separate status/tab is redundant. Removed that card+tab; load recording and trip creation now live in the same 'awaiting vehicle' tab (record load -> tick loaded items -> create trip in one screen). Cards 5->4, tabs 3->2.
- Tests: TransferHub 12 passed (64 assertions); browser-verified single-tab flow.

## Row-level forward action + modal (2026-10-20)
- Removed the separate 'create trip from loaded items' grouping card entirely. Backlog table now has an action column with a 'forward' button per transaction; it opens one shared modal (hub prefilled from the transaction creation choice, weight = remaining manifest) to pick trailer and/or head vehicle, haul officer, destination and photo. Submitting = load onto vehicle + enter trip in one step; if a draft trip for the same trailer at the same hub is open, the load joins it instead of creating a new trip.
- Changing the hub in the modal syncs back to the collection transaction (transfer_factory_id), per requirement that both sides stay identical. New service path: TransferHubService::forwardTransaction + attachLoadsToShipment (shared with the load path); new route POST transfer-hub/transactions/{transaction}/forward (authorize update, thin controller validation; validation fixed to use tb_user table for driver exists).
- Backlog now only lists transactions whose manifest is not fully loaded yet (fully-loaded ones no longer linger showing 0.00 remaining).
- Legacy rows that were already loaded but not yet grouped (from the previous two-step UI) still appear with a 'loaded, awaiting trip' badge; their modal skips weight/trailer/photo and attaches the pending loads to a trip (joining an open draft for that trailer when possible) without creating duplicate loads.
- Tests: TransferHub 14 passed (97 assertions) incl. new forward test (hub sync + trip create + join existing draft + backlog cleanup) and pending-load reuse test. Pint passed. SidebarPreference/NavigationConfig pass on default sqlite config (8 passed); they fail only when forced onto phpunit.mysql.xml because CreatesPreferenceSchema drops tb_user while transfer tables hold FKs — pre-existing infra limitation, not a regression.
- Browser UAT on real data: forwarded TN-2608310006 (50 kg onto 1ฒธ 1343) -> created trip 2/69; forwarded legacy pending TN-2610020003 via the simplified modal -> joined trip 2/69; backlog cleared to 0.

## Shipment detail back link -> transfer overview trips tab (2026-10-20)
- shipment-show 'back to trip list' link now points to transfer-hub.yard?tab=shipments (the combined transfer list page, trips tab) instead of the standalone shipments index, per user request.
- Tests: TransferHub 14 passed (99 assertions) incl. href assertion on the detail page. Browser-verified: opened trip 2/69, clicked the back link, landed on yard?tab=shipments with the trips tab active.

## Clearer tab name + standardized shipment reference (2026-10-20)
- Renamed the shipments tab from trips wording to 'awaiting delivery to disposal plant'; shipments table and report now use an 'item code' column header. Detail heading now reads 'item TS-...'.
- Transfer shipment references now follow the collection transaction shape (TN-yymmddxxxx) with a TS- prefix: TS-yymmddxxxx, where xxxx is a 4-digit daily sequence. Added App\Support\TransferShipmentRefNo and TransferHubService::nextRefNo(); auto-generated shipment refs use the new format while explicit manual labels remain supported.
- Added data migration 2026_10_20_130000 to convert existing non-standard labels by shipment date/order. Applied to local development DB: 1/69 -> TS-2610200001, 2/69 -> TS-2610200002.
- Tests: Pint passed; TransferHub + TransferShipmentRefNo 16 passed (108 assertions). Browser-verified the renamed tab, item-code column, TS values, and detail heading.

## Transfer chain on collection transaction detail (2026-10-20)
- Added a 'transfer to disposal plant' panel on the collection transaction detail page for via_transfer items only, placed after location/time and before personnel. It tracks: transfer hub + receive time, destination plant (shipment value, otherwise the origin item's planned destination), latest progress, TS reference with status badge, head/trailer plates, haul officer, shipment creation/departure/arrival/completion times, NON total when completed, and this transaction's loaded weight vs the whole shipment.
- Loads are shown per shipment; unassigned legacy loads remain visible as awaiting linkage. The TS code links to the shipment detail and the panel footer opens the transfer tracking page filtered to the hub. Controller eager-loads hub/load/shipment relations only for live via_transfer transactions to avoid N+1 and archive-table issues.
- Tests: TransferHub 15 passed (115 assertions) incl. new detail-page linkage test (panel contents, shipment link, direct-delivery item hides the panel); Pint passed. Browser-verified TN-2608310006 -> TS-2610200002 on real data and clicked through to the shipment detail.
