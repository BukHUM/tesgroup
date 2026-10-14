---
description: Thai localization — Thai date format with Buddhist year (29 ก.ย. 2569), time, numbers, currency, timezone, Thai UI text and pagination labels. Read before displaying dates/numbers or writing UI text.
globs: app/Support/**/*.php, resources/views/**/*.blade.php, lang/**, app/Http/Resources/**/*.php
alwaysApply: false
---

# Localization (Thai)

## Configuration
- `.env`: `APP_LOCALE=th`, `APP_FALLBACK_LOCALE=en`, `APP_TIMEZONE=Asia/Bangkok`.
- Database stores Gregorian dates/datetimes (`2026-09-29`). **Never store Buddhist years.**
- Validation messages in Thai: `lang/th/validation.php` (+ attribute names).

## Dates — only through `App\Support\ThaiDate`
| Use | Output | Code |
|---|---|---|
| Short date (default) | `29 ก.ย. 2569` | `ThaiDate::short($date)` / `$date->toThaiDate()` / `@thaidate($date)` |
| Short date + time | `29 ก.ย. 2569 14:30 น.` | `ThaiDate::shortDateTime($date)` |
| Long date | `29 กันยายน 2569` | `ThaiDate::long($date)` |
| Relative (activity feeds only) | `3 นาทีที่แล้ว` | `$date->locale('th')->diffForHumans()` |

- Buddhist year = Gregorian + 543. Short month names: ม.ค. ก.พ. มี.ค. เม.ย. พ.ค. มิ.ย. ก.ค. ส.ค. ก.ย. ต.ค. พ.ย. ธ.ค.
- Null dates display `—` (handled by ThaiDate), never an empty string or `01 ม.ค. 2513`.
- Do not format dates with `date()`, `->format()` or inline arrays in views — always ThaiDate (DRY).
- APIs return ISO 8601; formatting is done at the view layer.
- Date pickers submit `Y-m-d`; show the Thai-formatted value to the user.

## Numbers & money
- `Number::format($value, 2, locale: 'th')` for decimals, `Number::currency($value, 'THB', 'th')`
  for money (or show `฿1,250.00`). Right-align with `tabular-nums` in tables.

## Text
- UI text in Thai via `__()` / `lang/th/*.php` (or `lang/th.json`) — not hard-coded strings scattered in views.
- Tone: short, clear, polite; avoid machine-translated phrasing.
- Pagination labels: "ก่อนหน้า", "ถัดไป", "แสดง 1–20 จาก 356 รายการ", "แสดงหน้าละ".
