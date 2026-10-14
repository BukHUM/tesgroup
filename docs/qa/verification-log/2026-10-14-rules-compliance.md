# Verification log — Rules compliance (เฟส 0–4 เริ่มต้น)

- วันที่: 14 ต.ค. 2569

## Commands run
- `php artisan test --filter="SidebarPreference|PanelPreference|ThaiDate|TablePrefix|NavigationConfig|PerPage|GlobalSearchHighlight|DateTimeHelper"`
- `php artisan test --filter="BatchCheckoutStatus|LoginThrottle|QueryMonitorAsserts"` → 4 passed
- `php artisan about` (ระหว่างเฟส 0)

## สิ่งที่ทำแล้ว
- Security: login throttle, generic auth errors, XSS highlight escape, CSP Report-Only, SecurityHeaders registered
- Kit: ProjectServiceProvider, preferences routes, tb_user_preferences, ThaiDate delegate, navigation real routes + heroicons
- Perf: batchCheckoutStatus, sanitizeRouteFilter memoize, hydrator provinces eager, PerPage on transactions index, portal tab counts one query
- UI DRY: Alpine components registered, brand/ink tokens in app.css, list toolbar/pagination aligned to PerPage + x-ui.pagination
- DB docs: ERD/dictionary จริงขึ้น, ADR-0001, FK phase-1 plan
- Arch: Form Request offline create, Enum FactoryVisitStatus, Action RecordLoginFailure, Query wrapper TransactionIndexQuery

## รอบต่อ (หลัง commit แรก)
- รวม equipment print-QR modal (tank/scale/printer/inverter) เป็น `<x-equipment-print-qr-modal>`
- Enum `CollectionCancelStatus`, Form Request weights offline
- เทส LoginThrottle + BatchCheckoutStatus + AssertsQueries

## Not verified / risks
- Sidebar/Panel preference tests ใช้ schema ย่อ (sqlite) ไม่ใช่ RefreshDatabase เต็ม
- TablePrefix schema scan ข้ามบน sqlite
- CSP ยัง Report-Only — enforce ทีหลัง
- users/vehicles print-QR และ equipment form-content ยังแยก (ต่างโครง)
- FK Phase 1 ยังไม่รัน migration
- ย้าย shell หน้าอื่นยังไม่ครบ
