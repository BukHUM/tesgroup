# Flutter AI Rules Kit — สรุปสำหรับเริ่มแชตใหม่

ใช้ไฟล์นี้เป็นบริบทเมื่อคุยต่อในแชตใหม่ (อ่านคู่กับ `flutter-ai-rules-kit/README.md` และ `AGENTS.md`)
อ้างอิงต้นแบบ: Laravel AI Rules Kit (กฎข้อ 1–17 เลขเดียวกัน)

## เป้าหมาย
ชุดกฎ + ไฟล์ตั้งต้นสำหรับพัฒนาแอป Flutter ด้วย AI (Cursor, Claude Code, Antigravity, Codex) นำไปใช้ซ้ำได้ทุกโปรเจกต์
และต่อกับ backend kit ได้ (`flutter + laravel api`) ผ่านสัญญา API เดียวกัน

## โครงสร้างกฎ
- `AGENTS.md` = กฎหลัก (ข้อ 1–17 ตรงกับ Laravel kit + ข้อ 18–19 เฉพาะ Flutter) + workflow 6 ขั้น + คำสั่ง verify
- `.ai/rules/*.md` = ต้นฉบับกฎรายหัวข้อ: 10 architecture, 20 data, 30 security, **40 networking** (แทน api เพราะแอปเป็นผู้เรียก API), 50 ui-ux, 55 layout, 60 performance, 70 localization, 80 testing, 90 docs
- `dart run scripts/sync_ai_rules.dart` สร้าง `.cursor/rules`, `.claude/rules`, `.agents/rules` (`--check` ใน CI)
- `dart run scripts/sync_mockup_tokens.dart` สร้าง `lib/ui/theme/app_tokens.g.dart` + `docs/mockups/_shared/tokens.css` จาก `design/tokens.json`
- กฎสำหรับ AI เป็นภาษาอังกฤษ, เอกสารสำหรับคนเป็นภาษาไทย, AI ตอบผู้ใช้เป็นไทย

## สิ่งที่ตกลงกันแล้ว (ตามลำดับที่ขอ)
1. Stack: Flutter 3.47+ (Dart 3.13+), `material_ui` แทน `flutter/material.dart`, Riverpod 3 (ไม่ใช้ codegen), go_router, drift + drift_flutter, dio, flutter_secure_storage, intl, url_launcher, lucide_icons_flutter; dev: build_runner, drift_dev, mocktail, integration_test
2. กฎข้อ 1–17 ครบ ไม่มี N/A; เพิ่มข้อ 18 (`material_ui`) และ 19 (ห้ามแก้ไฟล์ที่สร้างอัตโนมัติ)
3. วันที่ไทย `29 ก.ย. 2569` ผ่าน `ThaiDate` เท่านั้น แสดงเวลา Asia/Bangkok เสมอ (+7 คงที่); รับส่งด้วย `ApiDate` ISO 8601 `+07:00`; วันที่ล้วนเป็น UTC เที่ยงคืน
4. Prefix ทุกตาราง drift ในเครื่อง (`tableName` เป็นข้อความตรง ๆ), `sqlite_*`/`android_metadata` คงชื่อ, มี `TablePrefixTest`
5. ข้อมูล: 3NF, FK (`PRAGMA foreign_keys = ON`), index + EXPLAIN QUERY PLAN, ห้าม N+1 / query ซ้ำ / request ซ้ำ (`QueryMonitor`, `RequestMonitor`, `ApiClient` รวม GET ที่ซ้ำขณะรอ), เงินเป็น `int` สตางค์
6. ความปลอดภัย: OWASP Mobile Top 10 (2024) + MASVS 2.1.0 ครบ M1–M10, + OWASP Top 10:2025 เมื่อมี web; ไม่มีความลับในแอป; https เท่านั้น; release ใช้ `--obfuscate --split-debug-info`
7. Workflow 6 ขั้นเหมือน Laravel kit; mockup เป็น HTML ใช้ token ชุดเดียวกับแอป
8. Focus มีแค่ ring (`RingFocus`, theme ตั้ง `focusedBorder` = `enabledBorder`), ปุ่มแสดง ring เฉพาะโฟกัสจากคีย์บอร์ด
9. Pagination 20/40/50/100 (`PerPage` whitelist), สถานะหน้าอยู่ใน query ของ route; มือถือใช้ ก่อนหน้า/หน้า x จาก y หรือ infinite scroll ขนาดเดิม
10. ตาราง responsive: คอลัมน์ primary/secondary (< 768 ซ่อน)/tertiary (< 1024 ซ่อน), < 640px เป็นการ์ด + bottom sheet รายละเอียด
11. UI ไม่ดูเป็น AI: ห้าม gradient, glass (`BackdropFilter`), emoji, seed ม่วงของ Material, FAB gradient ฯลฯ; elevation 0 + เส้นขอบ 1px
12. เมนู: `nav_config.dart` ที่เดียว, กลุ่มปิดเป็นค่าเริ่มต้น กลุ่มของหน้าปัจจุบันเปิดเอง (ถ้าผู้ใช้ปิดจะปิดเฉพาะหน้านั้น), จำต่อผู้ใช้ผ่าน `UserPreferences` (มี backend → `RemotePreferenceStore`, ไม่มี → ตาราง `{prefix}user_preferences`), ไม่มี scrollbar, ≥ 1024 สลับเต็ม ↔ แถบไอคอน + tooltip + flyout, < 1024 drawer
13. หน้าตั้งค่า: `AppTabs` (`?tab=` whitelist) → `AppPanel` (ปิดเป็นค่าเริ่มต้น, จำต่อผู้ใช้ key `panels`, มี error เปิดเอง, badge เห็นตอนปิด) → `AppHint` (ทำไม + ลิงก์ทางการจาก `ExternalLinks` + ขั้นตอน + `CopyField`); `SecretField` ไม่แสดงค่าซ้ำ
14. `docs/credentials/` + keystore, `key.properties`, `env/*.json`, `build/symbols` กัน git 2 ชั้น, AI ห้ามอ่าน (`.cursorignore`, `.aiexclude`, `.claude/settings.json`)
15. App shell: เนื้อหาเต็มความกว้าง, top bar + body ใช้ `AppGutter` เดียวกัน (16/24/32), เมนูบัญชีมุมขวาบน (โปรไฟล์, เปลี่ยนรหัสผ่าน, ความปลอดภัยบัญชี, ออกจากระบบท้ายสุด) ไม่มีใน sidebar
16. ค่าตั้งต่อผู้ใช้ไม่ลบตอน logout (ADR-0002); ข้อมูลผู้ใช้อื่นลบผ่าน `logoutCleanupProvider`
17. 401 = ออกจากระบบ (ไม่มี refresh token เป็นค่าเริ่มต้น); retry เฉพาะ GET/HEAD หรือคำขอที่มี `Idempotency-Key`
18. Touch target ขั้นต่ำ 48 dp; ไอคอน Lucide; ฟอนต์ IBM Plex Sans Thai ฝังในแอป; สีแบรนด์ `#1f6f67`

## เวอร์ชันที่ตรวจแล้ว (14 ต.ค. 2569)
| รายการ | เวอร์ชันล่าสุดที่พบ | แหล่ง |
|---|---|---|
| Flutter / Dart | 3.47.1 / 3.13.1 (stable ส.ค. 2569; 3.50 กำหนด พ.ย. 2569) | docs.flutter.dev, dart.dev |
| material_ui | 1.6.0 (ต้อง Flutter ≥ 3.47) | flutter/packages (GitHub) |
| go_router | 18.0.2 (ขึ้นกับ material_ui) | pub.dev, flutter/packages |
| flutter_riverpod | 3.4.x | pub.dev, GitHub |
| drift / drift_flutter | 2.34.x / 0.3.1 (`QueryInterceptor`, `make-migrations`, `store_date_time_values_as_text` ตรวจจากซอร์ส) | pub.dev, GitHub |
| dio | 5.9.x | pub.dev |
| flutter_secure_storage | 11.2.0 (constructor เป็น const) | GitHub |
| lucide_icons_flutter | 3.1.x (ชื่อไอคอนทุกตัวใน `AppIcons` ตรวจจากซอร์ส) | GitHub |
| mocktail | 1.0.5 | pub.dev |
| osv-scanner | 2.7.0 (`scan source -L pubspec.lock` รองรับ Dart) | GitHub |
| OWASP Mobile Top 10 / MASVS | 2024 (final) / 2.1.0 | owasp, GitHub |

## สถานะการตรวจสอบ
**ผ่าน (รันจริงใน sandbox)**
- ไฟล์กฎทุกไฟล์ ≤ 12,000 ตัวอักษร (ยาวสุด `50-ui-ux.mdc` 9,327; `AGENTS.md` 11,996), frontmatter ครบ (`description`, `globs`, `alwaysApply`)
- contrast ของคู่สีใน token ≥ 4.5:1 ทุกคู่
- Mockup (`template.html`, `settings.html`) ด้วย Playwright ที่ 360 / 768 / 1280 / 1920: ขอบขวาเนื้อหาตรงกับ top bar, ไม่มี scroll แนวนอน, focus แล้ว border สีเดิม + มี ring, ไม่มี JS error, drawer / แถบไอคอน + flyout / เมนูผู้ใช้ / bottom sheet / สถานะว่าง-โหลด-ผิดพลาด / validation ทำงาน
- JSON (`.claude/settings.json`, ARB ทั้งสองไฟล์มี 37 key ตรงกัน, `tokens.json`) parse ได้

**ยังไม่ได้รัน** — sandbox ไม่มี Dart/Flutter SDK และเข้า pub.dev / storage.googleapis.com ไม่ได้
| สิ่งที่ยังไม่ได้รัน | คำสั่งในโปรเจกต์จริง |
|---|---|
| วิเคราะห์โค้ด starter ทั้งหมด | `flutter analyze --fatal-infos` |
| เทสต์ทั้งหมด (11 ไฟล์) | `flutter test` |
| สคริปต์ Dart ทั้งสองตัว | `dart run scripts/sync_ai_rules.dart --check` และ `dart run scripts/sync_mockup_tokens.dart --check` |
| drift codegen + migration | `dart run build_runner build --delete-conflicting-outputs` แล้ว `dart run drift_dev make-migrations` |
| gen-l10n | `flutter gen-l10n` (ตรวจว่าไฟล์ออกที่ `lib/l10n/app_localizations.dart`) |
| build | `flutter build apk --debug` (+ `ios --no-codesign` บน macOS) |
| integration test | `flutter test integration_test` (ตอนนี้ skip ไว้จนกว่าจะมีหน้ารายการแรก) |

ข้อควรรู้:
- `.cursor/ .claude/rules/ .agents/`, `tokens.css`, `app_tokens.g.dart` ในชุดนี้สร้างด้วยสคริปต์ Python ชั่วคราวใน sandbox ที่เลียนตรรกะสคริปต์ Dart — รัน sync ด้วย Dart หนึ่งครั้ง ถ้า `--check` ฟ้องให้รันแบบไม่มี `--check` เพื่อเขียนทับ
- จุดที่อาจขึ้น lint ครั้งแรก: `unnecessary_import` ของ `package:flutter/services.dart` / `dart:ui` (ถ้า `material_ui` export ให้แล้ว), ลำดับ import หลังแทน `{{PACKAGE_NAME}}` (แก้ด้วย `dart fix --apply`), `const` ของ `GlobalMaterialLocalizations.delegates`

## ข้อควรรู้ตอนติดตั้ง
- แทน `{{PROJECT_NAME}}`, `{{PACKAGE_NAME}}`, `{{TABLE_PREFIX}}`, `{{TARGETS}}`, `{{BACKEND}}`, `{{APP_ID}}` (รวม `lib/`, `test/`, ARB, docs)
- `cp -rn` แล้ว **ทับ** `analysis_options.yaml` ด้วยของ kit; ต่อ `.gitignore.kit` เข้า `.gitignore`
- `flutter pub add …` ตาม README §5, รวม `pubspec.kit.yaml` (environment, `generate: true`, fonts), ใส่ไฟล์ฟอนต์ใน `assets/fonts/`
- `main.dart` → `void main() => bootstrap();`
- มี backend: override `preferenceStoreProvider` เป็น `RemotePreferenceStore` และให้ backend มี `GET me/preferences`, `PATCH me/preferences/{name}`, `GET me`, `DELETE auth/token`
- สำหรับ `flutter + laravel api` ในอนาคต: ต้องเพิ่ม 4 endpoint ข้างบนใน Laravel kit (API resource, Sanctum token) และใช้รูปแบบ pagination/error/วันที่เดียวกัน (ตรงกับ Laravel kit อยู่แล้ว)

## ไฟล์ zip
`flutter-ai-rules-kit.zip` ฉบับล่าสุดอยู่ในแชตนี้ (โปรเจกต์เก็บเฉพาะไฟล์กฎข้อความ) — ถ้าแชตใหม่ต้องใช้โค้ดครบชุด ให้แนบ zip ไปด้วย
ไฟล์ข้อความที่ควรอัปโหลดเข้า project files: `flutter-ai-rules-kit_AGENTS.md`, `_README.md`, `_HANDOFF.md`, `flutter-ai-rules-kit__ai_rules_<NN-topic>.md` × 10
