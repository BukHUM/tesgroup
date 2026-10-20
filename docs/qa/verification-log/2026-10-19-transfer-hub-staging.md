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

## Yard add-item action + remove marked buttons (2026-10-20)
- Removed the top-right transfer report button and the duplicate green 'view all trips' button from the transfer list page, as marked by the user. The report link remains at the bottom of the trips tab.
- Added a primary 'add transfer item' button in the page header. It opens a modal listing eligible items (via_transfer, checked out from hospital, not hub-received, not completed; latest 100 when more exist) with hospital, collection vehicle, manifest weight and checkout time. Confirming posts to the existing hub-receive action, optionally changing the hub, so the item enters the 'awaiting load-on' queue ready for the row-level forward modal.
- Tests: TransferHub 16 passed (136 assertions) incl. new add-item HTTP flow and eligibility exclusions (direct / completed / not checked out); Pint passed; `npm run build` passed (new cyan button utilities compiled).
- Browser-verified on tesgroup.local: header shows the new add button, both marked buttons are gone, the modal opens with the correct empty state (no eligible items in the current dev DB).

## Larger multi-site demo seed (2026-10-20)
- Expanded `transfer-hub:seed-demo`: defaults now select 24 open pending transactions (was 3), spread across hospitals (max 2 per hospital in the first pass) and up to 6 transfer hubs. Hub assignment prefers factories serving the transaction region, prioritizes transfer-enabled/default factories, and balances use; `--hub-id` still forces one hub, and `--count` / `--hub-count` / `--per-hospital` can scale the run (count capped at 200).
- Eligibility now excludes completed, backlog-resolved/merged, factory-checked-in, already hub-received, and already-loaded transactions. Dry-run prints the eligible pool and selected hospital/hub distribution before writing. Demo manifest weights for transactions without details are randomized (18.5-92.5 kg) instead of a flat 50 kg; all writes run in one DB transaction and append to the existing undo backup.
- Real dev DB (`tesgroup`) dry-run found 435 eligible items from 15 hospitals; execute seeded 24 items from 13 hospitals across 5 hubs. Browser-verified the transfer list backlog shows 24 items with pagination.
- Tests: TransferHub 17 passed (144 assertions) incl. new seed-command spread + undo test; Pint passed.

## Add transfer item now selects from the load-on queue (2026-10-20)
- User feedback: with 24 items already waiting to load, the add modal still said no item was ready. Root cause: the modal listed only via_transfer items that had not been received at the hub yet, while the visible queue contains items that are already hub-received.
- Corrected the header action to match the queue semantics: the modal now lists hub-received backlog items (latest 100) with hospital, transfer hub, remaining manifest weight, and pending-load state. Selecting one and pressing 'prepare to forward' returns to the backlog tab with `forward_transaction_id`, automatically opening that item's existing forward modal (hub, remaining weight, trailer/head, haul officer, destination, photo).
- Tests: TransferHub 17 passed (144 assertions) incl. replaced add-item test (backlog item selectable from the trips tab, non-received item excluded, auto-forward payload verified); Pint passed. Browser-verified with real seeded data: chose TN-2608240012 from the queue and the forward modal opened with 40.50 kg prefilled.

## Add transfer item opens the TS detail page for multi-item management (2026-10-20)
- User feedback: pressing 'add transfer item' must land on the shipment detail page (the TS page from the screenshot), where the operator can choose the destination, head/trailer registration, driver, and add several backlog items at once. This supersedes the picker behaviour above.
- Header button now opens a create-draft modal (transfer hub required; destination, trailer, head vehicle, driver and note optional). Submitting creates an empty draft shipment via `TransferHubService::createDraftShipment()` (standard TS ref via `nextRefNo()`) and redirects to `transfer-hub.shipments.show`.
- Detail page reorganised per UI rules and brand: page header with status badge, meta panel retitled 'shipment detail' with fields destination / head registration / trailer / driver (hauling officer) and brand-coloured save. New draft-only panel 'add items to this trip' lists the same-hub load-on queue with checkboxes (multi-select), remaining manifest weight, hub-receive time and pending-load state; submitting calls `addBacklogTransactionsToShipment()` which attaches pending loads as-is or creates loads onto the trailer (or head when no trailer) at remaining manifest weight, syncs the destination onto transactions missing one, and recalculates the shipment manifest. A warning shows when neither trailer nor head is chosen yet.
- New routes: `POST /transfer-hub/shipments/draft` and `POST /transfer-hub/shipments/{shipment}/items`. The per-row forward modal on the queue tab is unchanged.
- Tests: TransferHub 17 passed (163 assertions) incl. replaced add-item test (draft creation + redirect to detail, multi-select adding 50 + 30 kg = manifest 80.00, destination sync, queue cleanup, no-vehicle draft blocked); Pint passed on service, controller, routes and test files.
- Browser-verified on tesgroup.local with real seeded data: created TS-2610200003 (hub Bangpu, trailer 1ฒธ 1343, driver Katesadub Naruvorawong), multi-selected TN-2608240012 and TN-2609050002, submitted — success flash shown, items moved into the trip panel with '2 items · 112.50 kg', and the weight panel updated to Manifest 112.50.

## Add transfer item is now a full create page (no modal) (2026-10-20)
- User feedback: the add flow must behave like creating a collection transaction — pressing 'add transfer item' opens a dedicated create page, not a modal. The transfer hub is never chosen on this page because backlog items already sit at the hub selected during collection; the shipment hub is derived from the selected items (all selected items must share one hub, enforced in UI and server).
- New page `GET /transfer-hub/shipments/create` (view `shipment-create`, layout mirrored from the collection create page: two-column sections, step guide, sticky summary/actions, mobile bottom bar). Fields: destination factory (required), shipment date, driver (required), head registration, trailer, note — then a hub-grouped multi-select table of the load-on queue with per-hub select-all and a live count/kg/hub summary.
- Destination-first crew filtering: choosing a destination filters driver/head/trailer options to users/cars whose work routes belong to that factory's served region(s) (`App\Support\FactoryRouteScope`, built on `Factory::servedRegionIds()` + route zones). The same rule is enforced server-side in the new `TransferHubService::createShipmentWithItems()`, which creates the shipment (hub derived from items) and attaches all selected items in one transaction; the extracted `attachBacklogTransactions()` is shared with the detail-page add-items panel. The modal, `POST /shipments/draft`, `storeDraftShipment()` and `createDraftShipment()` were removed as dead code.
- Tests: TransferHub 17 passed (172 assertions) incl. replaced create-page test (no hub field, wrong-region driver rejected, mixed-hub selection rejected, multi-item create derives hub and totals 80.00 kg, redirect to TS detail); Pint passed.
- Browser-verified on tesgroup.local: the yard button now navigates to the create page (no modal). Choosing destination Udon Thani showed region 'Northeast' and cut driver options 83 → 13 and car options 53 → 13. Selected driver Katesadub Naruvorawong, trailer 1ฒธ 1343, and two Udon Thani hub items (TN-2610050007 + TN-2609290007); other hubs' checkboxes disabled automatically, summary showed 2 items · 122.00 kg. Submitted → landed on TS-2610200004 detail with both items loaded (122.00 kg).

## Searchable crew/vehicle pickers on the create page (2026-10-20)
- User feedback: driver and vehicle selection should be searchable like the collection create form, and car plates must not show a `(truck)` kind suffix.
- Driver, head and trailer fields on `shipment-create` are now search inputs with suggestion dropdowns (same interaction as the collection form: type to filter, click to select, clear-choice button, click-outside/Escape to close). Suggestions remain limited to the destination region's work routes, groups keep Thai headers (หัว 10 ล้อ / พ่วง / ทะเบียนอื่น ๆ), and plates render without the kind suffix — the suffix was also removed from the yard forward modal for consistency.
- Tests: TransferHub 17 passed (176 assertions) incl. new create-page assertions (search placeholders present, `(truck)` absent).
- Browser-verified on tesgroup.local: chose destination Udon Thani, typed 'Katesa' → single suggestion Katesadub Naruvorawong; typed '1343' in the trailer search → '1ฒธ 1343' without suffix; checked TN-2610090006 and submitted → created TS-2610200005 with the searched driver/trailer values.

## Transfer tables restyled to match the collection list (2026-10-20)
- User feedback: the yard shipments-tab table must look like the collection transaction list (`transactions/partials/index-table`).
- Rewrote `transfer-hub/partials/shipments-table`: white-card typography throughout — `bg-gray-50` header with `px-6 py-3 text-xs font-medium uppercase tracking-wider text-gray-500`, body cells `px-6 py-4 text-sm text-gray-900` (secondary text `text-gray-500`), rows are whole-row clickable via `<x-list-row>` (`hover:bg-gray-50`), TS ref is plain `font-medium` text (no blue link), plates render on two lines with grey `หัว:` / `พ่วง:` labels (fallback to loaded plates, else ไม่ระบุ), weight right-aligned `tabular-nums`, status badge + timestamp under it.
- `partials/shipment-status-badge` now uses the index badge shape (`rounded-full px-2 py-0.5 ring-1 ring-inset` with `bg-*-50 text-*-800 ring-*-200`; draft is grey).
- Yard page: both tabs now sit in the same card structure as the collection list — section header (`border-b px-6 py-4` + `text-lg font-semibold` heading + intro), table, then a pagination/report footer (`border-t px-6 py-4`, 'แสดง X ถึง Y จากทั้งหมด Z รายการ'). The backlog table got the same treatment (row click opens the collection detail; the per-row ส่งต่อ button is wrapped in `.tes-list-row-actions` so it opens the forward modal without navigating). The standalone shipments page uses the same card + footer.
- Tests: TransferHub 17 passed (176 assertions; plate assertions simplified because the label span splits the raw HTML). Pint passed on the test file, `FactoryRouteScope`, service, controller and routes.
- Browser-verified on tesgroup.local: shipments tab renders as clickable rows (clicked a row → landed on TS-2610200005 detail); backlog tab renders in the same style, clicking ส่งต่อ opened the forward modal (TN-2608260007) while staying on `yard?tab=backlog`. Screenshots: `page-2026-10-20T07-05-18-794Z.png` (shipments), `page-2026-10-20T07-06-10-973Z.png` (backlog).

## Create-page backlog scoped to the officer's work routes (2026-10-20)
- User feedback: when adding a transfer item, an officer must only see backlog items from their own work routes; Super Admin keeps the original see-everything rule.
- Implemented with the same scope rule the collection list already uses (`TransactionUnifiedQueryService::applyWorkRouteScope`: Admin/System Admin unfiltered, users without assigned routes unfiltered, others limited to `route_parent_zone_id` in their work routes). The helper signature was widened to also accept an Eloquent builder (body only calls `whereIn`, so existing Query Builder callers are unaffected).
- Applied at three points: `TransferHubController::createShipmentForm()` (backlog list), `showShipment()` (add-items panel on the TS detail page), and server-side enforcement in `TransferHubService::attachBacklogTransactions()` via the new `actorRouteScopeError()` — posting another route's transaction ids (create or add-to-shipment) is rejected with 'บางรายการไม่ได้อยู่ในสายงานของคุณ…'. The create page shows a hint 'ตอนนี้แสดงเฉพาะรายการในสายงานของคุณเท่านั้น' when the viewer is scoped.
- Tests: TransferHub 18 passed (191 assertions) incl. new scope test (officer sees only own-route items + hint, cross-route and mixed POSTs rejected with no shipment created, own-route POST succeeds, Admin with the same route attached still sees everything and no hint). `TransactionUnifiedQueryServiceTest` 11 passed (27 assertions). Pint passed.
- Browser-verified on tesgroup.local with real data: temporary officer account bound to route อุดรธานี (126) saw only the Udon Thani hub group (7 items) with the scope hint; the same page under the System Admin account showed all 5 hubs (19 items) with no hint. The temporary officer account and its probe role were deleted from the dev DB afterwards. Screenshot: `page-2026-10-20T07-27-56-218Z.png`.

## Date fields use the standard d/m/Y picker (2026-10-20)
- User feedback: the create-page shipment date still showed the browser-native picker (10/20/2026) while other pages use day/month/year.
- Replaced the native `<input type="date">` with the shared `partials.flatpickr-date-field` (text display `d/m/Y` + hidden `Y-m-d`, same control as the collection create form and report pages) on `shipment-create` (วันที่ส่งต่อ), and applied the same fix to the two remaining native date inputs in the transfer flow: `shipment-show` (วันที่ลงขยะ) and `report` (จาก/ถึง). Each page includes `partials.flatpickr-dmy-assets` once; submitted values stay `Y-m-d` so controllers/services needed no changes.
- Tests: TransferHub 18 passed (191 assertions).
- Browser-verified on tesgroup.local: the field now renders `20/10/2026` with placeholder วว/ดด/ปปปป; opening the calendar and picking the 25th set display `25/10/2026` and hidden value `2026-10-25`. Screenshot: `page-2026-10-20T07-32-11-219Z.png`.

## Crew dropdown no longer hidden under the next section (2026-10-20)
- User feedback: the head/trailer search dropdown on the create page was painted underneath the 'รายการที่รอส่งต่อ' card below it. Root cause: `x-transaction-show-section` renders `relative z-0`, so the dropdown's `z-50` only wins inside its own card and the following card (also `z-0`, later in the document) painted over the overflowing dropdown.
- Fix is local to `shipment-create`: the first section (destination + crew) is wrapped in `relative z-20`, lifting the whole card above later sections without touching the shared section component. 
- Tests: TransferHub 18 passed (191 assertions). Browser-verified on tesgroup.local: chose destination นนทบุรี 1, opened the head-vehicle dropdown — it now floats over the amber backlog card and selecting '1ฒธ 1343' filled the field (car id 29). Screenshot: `page-2026-10-20T07-33-22-103Z.png`.

## Vehicle kinds expanded + bulk classification on the vehicle list (2026-10-20)
- User feedback: cars must be distinguishable by kind (กระบะ, บรรทุก, สิบล้อ, พ่วง, หัวพ่วง, ตัวพ่วง…) so the transfer create form can filter by kind. Investigation found the schema/enum/form field already existed, but all 53 real cars were still `truck` (ทั่วไป), so the head/trailer groups were always empty.
- `App\Enums\VehicleKind` expanded to 7 kinds with the user's chosen set: `pickup`=กระบะ, `truck_4w`=บรรทุก 4 ล้อ, `truck_6w`=บรรทุก 6 ล้อ, `head_10w`=สิบล้อ (value kept, relabelled), `head`=หัวพ่วง (new), `trailer`=ตัวพ่วง (value kept, relabelled), `truck`=รถทั่วไป. Added helpers `countsAsHead()`, `isTrailer()`, `headGroupValues()`, `trailerGroupValues()`, `tryFromValue()`; `TransferHubService` manifest head/trailer split now uses `countsAsHead()` (2 places). Car store/update validation now derives from `VehicleKind::values()` instead of a hardcoded list; no migration needed (existing values remain valid).
- `vehicles/index` (ข้อมูลรถ/QR): new ประเภทรถ filter (also wired into the Excel export filter), a kind badge column (sky for head kinds, violet for ตัวพ่วง, grey otherwise), row checkboxes + select-all, and a bulk bar posting to the new `POST /vehicles/bulk-vehicle-kind` (`CarController::bulkVehicleKind`, `CarPolicy::bulkUpdate`, sentinel excluded, kind validated against the enum). The transfer create page now groups หัวพ่วง/สิบล้อ as primary head groups and ตัวพ่วง as the trailer group; the yard forward modal optgroups match (หัวพ่วง / สิบล้อ / ตัวพ่วง).
- Tests: TransferHub suite 20 passed (231 assertions incl. updated enum tests), `TransferHubEnumsTest` + `CarPolicyTest` 5 passed, new `VehicleKindManagementTest` (list filter, badge, bulk assign, invalid kind rejected, edit form shows new kinds) passed. Pint passed on all touched PHP.
- Browser-verified on tesgroup.local: vehicle list shows the 7-kind filter and badges; assigned `1ฒธ 1343` to ตัวพ่วง via the bulk bar (success flash 'กำหนดประเภท "ตัวพ่วง" ให้รถ 1 คันแล้ว'), then on the transfer create page (destination อุดรธานี) the trailer search showed group 'ตัวพ่วง' with `1ฒธ 1343`. The car's kind was reverted to รถทั่วไป afterwards so staff can classify the fleet themselves. Screenshots: `page-2026-10-20T07-59-14-524Z.png`.
- Follow-up (not in scope): the Flutter app receives `vehicle_kind` as a raw string from the mobile API; new values `pickup`/`head` will flow through unlabelled until the app maps them.
