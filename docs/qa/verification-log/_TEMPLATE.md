# Verification: <ฟีเจอร์> — 29 ก.ย. 2569

Requirement / Plan / Mockup: 

| ตรวจ | คำสั่ง / วิธี | ผล |
|---|---|---|
| Code style | `./vendor/bin/pint --test` | |
| Static analysis | `./vendor/bin/phpstan analyse` | |
| Tests | `php artisan test --parallel` | |
| Migration | `php artisan migrate:fresh --seed --env=testing` | |
| Build | `npm run build` | |
| Queries | Debugbar / AssertsQueries / EXPLAIN | จำนวน query, duplicate, index ที่ใช้ |
| UI | 360 / 768 / 1280, keyboard, focus ring | |
| Security | policy tests, OWASP checklist | |

ยังไม่ได้ตรวจ / ความเสี่ยง:
