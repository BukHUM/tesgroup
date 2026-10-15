# Verification — FeedbackTicketActivity timestamps under shouldBeStrict (2026-10-15)

## Problem
Staging spam: `MassAssignmentException` — `created_at, updated_at` on `FeedbackTicketActivity`  
จาก `FeedbackTicketActivityService::logCreated()` (cron auto-from-log)

## Fix
`createActivity()` ใช้ `make()` + ตั้ง timestamps ตรงบน model แล้ว `save()` — ไม่ mass-assign timestamps

## Tests
```
php artisan test --filter=FeedbackTicketActivityServiceTest
→ PASS 1 test, 4 assertions
```
