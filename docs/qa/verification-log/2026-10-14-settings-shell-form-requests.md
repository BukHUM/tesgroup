# Verification — Settings shell migrate + Login/Security Form Requests (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. ย้าย settings views ทั้งหมดจาก `@extends('layouts.app')` → `<x-layouts.app>`  
   (index, audit-log, backup, maintenance, thailand-provinces, billing-rules/*, scripts/*, + mobile/notifications ที่ทำก่อนหน้า)
2. `LoginRequest` สำหรับ `LoginController@login`
3. `UpdateSecuritySettingsRequest` สำหรับ `SettingsController@updateSecurity`

## Tests
```
php artisan view:cache → OK
php vendor/phpunit/phpunit/phpunit --filter "/(LoginRequestTest|UpdateSecuritySettingsRequestTest|AuthenticatedShellLayoutTest)/"
→ OK (5 tests, 22 assertions)
```
