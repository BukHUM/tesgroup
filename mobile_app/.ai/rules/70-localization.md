---
description: Thai localization for Flutter — ThaiDate (29 ก.ย. 2569, Buddhist year), time, Asia/Bangkok display, ISO 8601 +07:00 transport via ApiDate, numbers and money (satang), ARB/gen-l10n setup, Thai UI text and pagination labels. Read before displaying dates/numbers/money or writing any UI text.
globs: lib/core/formatting/**/*.dart, lib/l10n/**, l10n.yaml, lib/app.dart, lib/ui/**/*.dart, lib/features/**/presentation/**/*.dart, lib/features/**/data/**/*.dart
alwaysApply: false
---

# Localization (Thai)

## Configuration
- `l10n.yaml`: `arb-dir: lib/l10n`, `template-arb-file: app_th.arb`, `output-localization-file: app_localizations.dart`,
  `nullable-getter: false`; `pubspec.yaml`: `flutter: generate: true`. Run `flutter gen-l10n` (also runs on build).
- `MaterialApp.router(locale: const Locale('th'), supportedLocales: AppLocalizations.supportedLocales,
  localizationsDelegates: [AppLocalizations.delegate, ...GlobalMaterialLocalizations.delegates])` —
  with `material_ui`, `GlobalMaterialLocalizations.delegates` already includes the Cupertino and Widgets delegates.
- Thai is the template language; `app_en.arb` is the fallback. Every key exists in both files.
- Data is stored and transmitted in Gregorian (`2026-09-29`). **Never store or send Buddhist years.**

## Dates — only through `ThaiDate` (`lib/core/formatting/thai_date.dart`)
| Use | Output | Code |
|---|---|---|
| Short date (default) | `29 ก.ย. 2569` | `ThaiDate.short(date)` / `date.toThaiDate()` |
| Short date + time | `29 ก.ย. 2569 14:30 น.` | `ThaiDate.shortDateTime(date)` / `date.toThaiDateTime()` |
| Long date | `29 กันยายน 2569` | `ThaiDate.long(date)` / `date.toThaiDateLong()` |
| Relative (activity feeds only) | `3 นาทีที่แล้ว` | `ThaiDate.relative(date)` |

- Buddhist year = Gregorian + 543. Short months: ม.ค. ก.พ. มี.ค. เม.ย. พ.ค. มิ.ย. ก.ค. ส.ค. ก.ย. ต.ค. พ.ย. ธ.ค.
  Day without a leading zero (`1 ม.ค. 2570`).
- Display time zone is always Asia/Bangkok (fixed UTC+07:00, no DST), whatever the device time zone:
  `ThaiDate` converts any instant with `toUtc() + 7 h`. Date-only values are UTC midnight (`ApiDate.parseDate`,
  `ApiDate.dateOnly(picked)`) so they never shift to the previous/next day.
- `null` displays `—` (handled by ThaiDate), never an empty string or `1 ม.ค. 2513`.
- Never format dates with `DateFormat`, `toString()`, `toIso8601String()` or string concatenation in widgets —
  always ThaiDate (DRY). `DateFormat` is allowed only inside `lib/core/formatting/` (convention test).
- Date pickers: `showDatePicker(locale: const Locale('th'))`; store `ApiDate.dateOnly(picked)`; always show the
  ThaiDate text in the field (the picker's own header may show the Gregorian year — the field is the source of truth).

## Transport — only through `ApiDate` (`lib/core/formatting/api_date.dart`)
- `ApiDate.format(instant)` → `2026-09-29T14:30:00+07:00`; `ApiDate.parse(text)` → UTC `DateTime`.
- `ApiDate.formatDate(date)` → `2026-09-29`; `ApiDate.parseDate(text)` → UTC midnight.
- drift stores instants as UTC ISO text (`store_date_time_values_as_text: true`).

## Numbers & money
- `ThaiNumber.integer(1234)` → `1,234`; `ThaiNumber.decimal(1250.5)` → `1,250.50`;
  `ThaiNumber.money(125000)` (satang) → `฿1,250.00`. Built on `intl` `NumberFormat` with locale `th` (Latin digits).
- Money is `int` satang everywhere in Dart; API decimal strings convert with `Money.parseMinor` / `Money.formatDecimal`.
- Numbers in tables are end-aligned with tabular figures.

## Text — ภาษาไทยที่คนไทยอ่านแล้วเข้าใจทันที
- All UI text comes from ARB (`AppLocalizations.of(context)`), not hard-coded strings scattered in widgets.
  Exceptions: Thai month names inside `ThaiDate`, provider field names quoted exactly in hints.
- Validation messages in Thai, naming the field («กรุณากรอกอีเมล»), shown under the field.
- **เขียนภาษาไทยแบบ native** — สั้น ชัด สุภาพ; ไม่ใช่ประโยคแปลตรงจากอังกฤษ
  (รายละเอียดและตัวอย่าง: Laravel `.ai/rules/70-localization.md` § Text — ใช้หลักเดียวกันกับแอปมือถือ).
- ชื่อเมนู / ปุ่ม / hint / empty state: คนขับรถหรือเจ้าหน้าที่สนามอ่านแล้วรู้เรื่องโดยไม่ต้องถาม
- Pagination labels: «ก่อนหน้า», «ถัดไป», «แสดง 1–20 จาก 356 รายการ», «แสดงหน้าละ», «หน้า 3 จาก 12».
- Use ARB placeholders for numbers/dates and pass already-formatted strings (ThaiNumber/ThaiDate) so formatting stays DRY.
- `Info.plist` permission descriptions and store listing text in Thai.
