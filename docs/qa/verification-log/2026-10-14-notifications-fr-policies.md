# Verification — Notification Form Requests + Factory/User Policy (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. Form Requests (settings): `UpdateInAppNotificationRetentionRequest`, `UpdateDeliveryLogRetentionRequest`, `UpdateEmailChannelSettingsRequest`, `UpdateDispatcherToggleRequest`, `ApplyNotificationRulesPresetRequest` (+ trait `AuthorizesSettingsAccess`)
2. `FactoryPolicy` + `ManagedUserPolicy` ลงทะเบียน Gate; `authorize()` บน Factory/User CRUD
3. User update/edit/destroy ใช้ Policy แทน `abort(403)` / soft error สำหรับ hierarchy

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(FactoryPolicyTest|ManagedUserPolicyTest|UpdateEmailChannelSettingsRequestTest|HospitalPolicyTest)/"
→ OK (10 tests, 28 assertions)
```
