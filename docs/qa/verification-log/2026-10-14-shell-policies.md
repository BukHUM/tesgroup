# Verification — Admin shell migrate + Hospital/Transaction Policy (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. ย้าย Blade ที่ `@extends('layouts.app')` ทั้งชุด admin → `<x-layouts.app>` (~85 ไฟล์ + `transactions/thermal-slip`)
2. `HospitalPolicy` / `TransactionPolicy` ลงทะเบียนใน `AppServiceProvider`
3. `authorize()` บน Hospital/Transaction CRUD (show archive ใช้ `viewAny`)

## Tests
```
php artisan view:cache → OK
php vendor/phpunit/phpunit/phpunit --filter "/(HospitalPolicyTest|TransactionPolicyTest)/"
→ OK (5 tests, 22 assertions)
```

## Note
Portal / corporate ยังใช้ layout ของตัวเอง — นอกขอบเขต admin shell
