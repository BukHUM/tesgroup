# Verification — Duplicate queries log triage (2026-10-14)

- Related plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md) (เฟส 1)

## Verdict
คำเตือน `Duplicate queries` ใน system-health / `laravel.log` **ส่วนใหญ่เป็น noise จาก QueryMonitor** (flag ทุก SQL ที่รัน ≥ 2 ครั้ง) **ไม่ใช่หลักฐาน N+1 ทั้งระบบ** — ไม่ต้อง audit schema/query ทั้งโปรเจกต์จากภาพ log อย่างเดียว

## Flags (local)
ตรวจแล้วใน runtime:
- `QUERY_MONITOR` / `PERF_LOGGING_ENABLED` / `DB_QUERY_LOGGING_ENABLED` = **ไม่ได้ตั้ง** → config **false**
- เปิดเฉพาะตอน debug ตาม `.env.example`

## Noise vs real
| แบบ | ตัวอย่าง | จัดการ |
|---|---|---|
| Monitor noise | twin COUNT (summary + paginate), `sessions` ×2 | ปล่อยผ่าน; QueryMonitor ไม่ report จนกว่า count ≥ 3 และข้าม sessions/cache |
| Mild duplicate | reports `time_out` COUNT ใน kpis + statusChart | memoize `completedCount()` ใน ReportsHubService |
| Mild duplicate | dashboard `exists` เรียกซ้ำใน setView | memoize ใน DashboardAccessResolver |
| Known twin (ไม่แก้รอบนี้) | collection-satisfaction summary + paginate COUNT | ต้นทุนต่ำ; บันทึกไว้ |

## Code changes
- [`app/Support/QueryMonitor.php`](../../app/Support/QueryMonitor.php) — `duplicate_min_count` (default 3), ignore sessions/cache/jobs
- [`config/project.php`](../../config/project.php) — `QUERY_MONITOR_DUPLICATE_MIN_COUNT`
- [`ReportsHubService`](../../app/Services/Reports/ReportsHubService.php) / [`DashboardAccessResolver`](../../app/Services/Dashboard/DashboardAccessResolver.php)

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(QueryMonitorNoiseFilterTest|QueryMonitorAssertsQueries|RequestDiagnosticsGating)/"
→ OK (7 tests, 15 assertions)
```

## เมื่อไหร่ควรเปิด QUERY_MONITOR
- ไล่ N+1 บนหน้าเฉพาะชั่วคราว แล้วปิดทันที
- อย่าเปิดคู่กับ `DB_QUERY_LOGGING_ENABLED` (listener ซ้ำ)
- Warning ใน log = สัญญาณ triage ไม่ใช่ gate บังคับแก้ทุกบรรทัด
