# Verification — LINE/rules Form Requests + Car/Supplier Policy (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. Form Requests: `UpdateLineChannelSettingsRequest`, `UpdateNotificationRulesRequest`, `TestLinePushRequest`, `TestEmailRequest`, `TestEmailConnectionRequest`, `ImportNotificationSettingsFromEnvRequest`
2. `CarPolicy` (`cars`/`car`) + `SupplierPolicy` + `authorize()` บน CRUD
3. Settings notifications write paths ใช้ Form Request ครบชุด

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(CarPolicyTest|SupplierPolicyTest|UpdateLineChannelSettingsRequestTest|UpdateNotificationRulesRequestTest|FactoryPolicyTest)/"
→ OK (8 tests, 24 assertions)
```
