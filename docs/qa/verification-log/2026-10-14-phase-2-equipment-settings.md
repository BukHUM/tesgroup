# Verification — Phase 2 equipment form DRY + settings notifications kit (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. Shared equipment form tokens: `partials/equipment-form-field-classes.blade.php`
2. Shared layout: `<x-equipment-form-layout>` — used by tanks / scales / printers / inverters / vehicles `form-content`
3. Settings notifications: `<x-ui.tabs>` + three `<x-ui.panel>` (in-app retention, dispatcher, import-env) with DB panel prefs
4. Imported tabs/panel/hint/chevron CSS subset into `resources/css/app.css`
5. Settings mobile: `<x-ui.tabs>` + `field-subsection` → `<x-ui.panel>` (DB prefs แทน localStorage)
6. Shell bridge: `layouts/partials/authenticated-shell.blade.php` — parity ร่วมกันระหว่าง `layouts.app` และ `<x-layouts.app>`
7. Form Request `UpdateMobileSettingsRequest` สำหรับ `settings.mobile.update` (+ authorize web permission)
8. ย้าย `settings/mobile.blade.php` → `<x-layouts.app>`

## Tests
```
php artisan view:cache → OK
php vendor/phpunit/phpunit/phpunit --filter "/(PanelPreferenceTest|TabSelection|UpdateMobileSettingsRequestTest|AuthenticatedShellLayoutTest)/"
→ OK (UpdateMobileSettingsRequestTest 5 + PanelPreference 7 + AuthenticatedShellLayoutTest 1)
```

## Note
`npm run build` may be needed locally to pick up new CSS utilities for `.tabs` / `.panel`.
