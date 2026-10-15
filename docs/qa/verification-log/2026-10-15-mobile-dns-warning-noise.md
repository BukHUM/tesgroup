# Verification — Mobile DNS / transport log noise (2026-10-15)

## Symptom
`mobile-app-*.log` เต็มด้วย Warning:
`Failed host lookup: 'staging.wtms.thaien.co.th'` บน `GET api/mobile/config/public`

## Cause
- เครื่องลูกค้า resolve DNS ของ staging ไม่ได้ (offline / DNS มือถือ / Private DNS)
- แอปยังส่ง log ขึ้นเซิร์ฟเวอร์ได้เมื่อเน็ตกลับมา → เห็น Warning ย้อนหลัง
- `_logConfigFetch` ใช้ level Warning ทุกกรณีที่ไม่ใช่ HTTP 200

## Fix (app)
- `MobileApiRetry.isTransportFailure` — DNS / socket / timeout
- config fetch ที่พังเพราะ transport → log **info** (ยังส่งขึ้น Laravel ตามกฎ)
- HTTP 4xx/5xx ยังเป็น Warning

## Ops note
ถ้า staging resolve ไม่ได้ทั้งวันบนสนาม → ตรวจ DNS A record ของ `staging.wtms.thaien.co.th` และ DNS บนมือถือ

## Tests
```
flutter test test/mobile_api_retry_transport_test.dart test/login_failure_message_test.dart
→ All tests passed (3)
```
