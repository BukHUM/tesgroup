# Flutter AI Rules Kit

ชุดกฎและไฟล์ตั้งต้นสำหรับพัฒนาแอป Flutter (Android / iOS + web/desktop เมื่อระบุ) ด้วย AI
(Cursor, Claude Code, Google Antigravity, OpenAI Codex) ให้ทุกเครื่องมือทำงานตามมาตรฐานเดียวกัน
ใช้โครงสร้าง ความลึก และเลขกฎเดียวกับ Laravel AI Rules Kit (กฎข้อ 1–17 ตรงกันทุก kit)

> ไฟล์กฎสำหรับ AI เขียนเป็นภาษาอังกฤษ (AI ทำตามได้แม่นกว่า และ Antigravity จำกัด 12,000 ตัวอักษรต่อไฟล์)
> ส่วนเอกสารสำหรับคน (README นี้และ `docs/`) เขียนเป็นภาษาไทย และกฎกำหนดให้ AI ตอบผู้ใช้เป็นภาษาไทย

---

## 1. สรุปกฎทั้งหมด (กฎกลาง → ใช้กับ Flutter อย่างไร → อยู่ไฟล์ไหน)

| # | กฎกลาง | กฎที่ใช้จริงใน Flutter | ไฟล์ |
|---|---|---|---|
| 1 | วางแผนก่อนเขียนโค้ด | Workflow 6 ขั้น: เข้าใจ → วิเคราะห์ของเดิม → แผนทีละขั้น → mockup → ลงมือทีละขั้น → เอกสาร | `AGENTS.md` §2, `docs/plans/_TEMPLATE.md` |
| 2 | Mockup ก่อนลงโค้ด | mockup HTML ใน `docs/mockups/` ใช้ token ชุดเดียวกับแอป (`design/tokens.json` → `tokens.css` + `app_tokens.g.dart`) | `50-ui-ux`, `scripts/sync_mockup_tokens.dart` |
| 3 | ใช้ซ้ำก่อนเขียนใหม่ | ค้น widget/provider/repository/formatter ก่อน, ใช้ครั้งที่ 2 ต้องแยก, แยก widget เป็น class | `10-architecture` |
| 4 | ไม่แตะ core | ห้ามแก้ Flutter SDK / `~/.pub-cache` / `src/` ของแพ็กเกจอื่น, `dependency_overrides` ต้องมี ADR, `flutter upgrade` + `dart fix` ต้องปลอดภัย | `10-architecture`, `analysis_options.yaml` |
| 5 | Prefix ทุกตาราง | ตาราง drift ในเครื่อง `{prefix}{ชื่อ}` ระบุ `tableName` ตรง ๆ, `sqlite_*`/`android_metadata` คงชื่อเดิม, มี test บังคับ | `20-data`, `TablePrefixTest` |
| 6 | คุณภาพข้อมูล | 3NF, FK จริง (`PRAGMA foreign_keys = ON`), index ทุก list, EXPLAIN QUERY PLAN, ห้าม N+1/query ซ้ำ/**request ซ้ำ**, เงินเป็นสตางค์ `int` | `20-data`, `QueryMonitor`, `RequestMonitor` |
| 7 | มาตรฐานความปลอดภัย | **OWASP Mobile Top 10 (2024) + MASVS 2.1** ครบ M1–M10 + OWASP Top 10:2025 เมื่อมี web | `30-security`, `docs/security/` |
| 8 | เร็วโดยค่าเริ่มต้น | frame p90 < 16 ms, cold start < 2 s, ≤ 5 request / ≤ 15 query ต่อหน้าจอ, ขนาดแอป Android < 20 MB | `60-performance` |
| 9 | Verify ทุกครั้ง | format, analyze (strict), codegen ไม่ค้าง, test, sync `--check`, build, osv-scanner, ตรวจ credentials + รายงาน verification | `AGENTS.md` §3, `80-testing` |
| 10 | UI ไม่ดูเป็น AI | โทนเรียบ 1 สีแบรนด์, M3 แบบไม่มี tint/เงา, รายการ "ห้ามใช้" ปรับเป็นแบบมือถือ (glass `BackdropFilter`, FAB gradient, seed ม่วง ฯลฯ) | `50-ui-ux`, `docs/design/ui/` |
| 11 | Focus มีแค่ ring | theme ตั้ง `focusedBorder` = `enabledBorder`, `RingFocus` วาด ring, ปุ่มแสดง ring เฉพาะโฟกัสจากคีย์บอร์ด | `RingFocus`, `app_theme.dart`, `ring_focus_test` |
| 12 | Pagination 20/40/50/100 | `PerPage.resolve` (ค่าอื่น → 20), `PageQuery` ใน query ของ route, `AppPagination` ภาษาไทย, มือถือใช้ ก่อนหน้า/หน้า x จาก y หรือ infinite scroll ขนาดเดิม | `per_page.dart`, `app_pagination.dart` |
| 13 | วันที่ไทย `29 ก.ย. 2569` | `ThaiDate` ที่เดียว แสดงเวลากรุงเทพเสมอ (UTC+7 คงที่), ส่ง/รับด้วย `ApiDate` (ISO 8601 `+07:00`), วันที่ล้วนเป็น UTC เที่ยงคืน | `70-localization`, `thai_date.dart`, `api_date.dart` |
| 14 | เมนูจำต่อผู้ใช้ | `nav_config.dart` ที่เดียว, กลุ่มปิดเป็นค่าเริ่มต้น กลุ่มของหน้าปัจจุบันเปิดเอง, จำต่อผู้ใช้ (มี backend → API, ไม่มี → ตาราง `user_preferences` ในเครื่อง), ไม่มี scrollbar, ≥ 1024 สลับเต็ม ↔ แถบไอคอน + tooltip + flyout, < 1024 drawer | `55-layout`, `NavState`, `UserPreferences` |
| 15 | หน้าตั้งค่า | `AppTabs` (`?tab=` whitelist) → `AppPanel` (ปิดเป็นค่าเริ่มต้น จำต่อผู้ใช้ มี error เปิดเอง) → `AppHint` (ทำไม + ลิงก์ทางการ + ขั้นตอน + ค่าที่ต้องคัดลอก), `SecretField` ไม่แสดงค่าซ้ำ | `50-ui-ux`, `lib/ui/kit/` |
| 16 | Credentials ไม่ขึ้น git | `docs/credentials/` + keystore, `key.properties`, `env/*.json` กัน 2 ชั้น, AI ห้ามอ่าน, **ไม่มีความลับในแอป** (`--dart-define` อ่านออกได้จาก binary) | `90-docs`, `.gitignore.kit` |
| 17 | App shell | เนื้อหาเต็มความกว้าง, top bar + body ใช้ `AppGutter` เดียวกัน, เมนูบัญชีมุมขวาบนเท่านั้น ออกจากระบบอยู่ท้ายสุด | `55-layout`, `AppShell`, `UserMenu` |
| 18 | (เฉพาะ Flutter) design package แยก | ใช้ `package:material_ui` ไม่ใช้ `package:flutter/material.dart` (Flutter 3.47 แยกออกจาก SDK) | `AGENTS.md`, ADR-0001 |
| 19 | (เฉพาะ Flutter) โค้ดที่สร้างอัตโนมัติ | ห้ามแก้ `*.g.dart`, ไฟล์ l10n, `tokens.css`, กฎที่ sync — รันใหม่แล้ว CI ต้องไม่มี diff | `AGENTS.md`, §3 |

ไม่มีกฎข้อไหนเป็น N/A — ทุกข้อใช้กับแอปมือถือได้ (ข้อ 5 และ 6 ใช้กับฐานข้อมูลในเครื่อง + การเรียก API)

## 2. โครงสร้างของ kit

```
.
├── AGENTS.md                      ← กฎหลัก (ทุกเครื่องมืออ่าน) — แก้ส่วน "Project facts" ต่อโปรเจกต์
├── CLAUDE.md                      ← @AGENTS.md + ข้อเฉพาะ Claude Code
├── .gitignore.kit                 ← บรรทัดที่ต้องเพิ่มใน .gitignore (credentials, keystore, env, symbols)
├── .cursorignore  .aiexclude      ← กัน AI อ่านความลับ
├── .claude/settings.json          ← deny Read/Edit ไฟล์ความลับ
├── .ai/rules/                     ← ★ แหล่งกฎรายหัวข้อ (แก้ที่นี่ที่เดียว)
│   ├── 10-architecture.md  20-data.md        30-security.md   40-networking.md
│   ├── 50-ui-ux.md         55-layout.md      60-performance.md
│   └── 70-localization.md  80-testing.md     90-docs.md
├── .cursor/rules/*.mdc  .claude/rules/*.md  .agents/rules/*.md   ← สร้างอัตโนมัติจาก .ai/rules
├── scripts/sync_ai_rules.dart     ← sync กฎ (+ --check สำหรับ CI)
├── scripts/sync_mockup_tokens.dart← tokens.json → app_tokens.g.dart + tokens.css (+ --check)
├── design/tokens.json             ← design token (แหล่งเดียวของแอปและ mockup)
├── analysis_options.yaml  build.yaml  l10n.yaml  pubspec.kit.yaml
├── env/*.json.example             ← ค่า --dart-define ต่อ flavor (ไม่ใช่ความลับ)
├── lib/
│   ├── bootstrap.dart  app.dart   ← error handler, ProviderScope, MaterialApp.router
│   ├── core/config/               project.dart (prefix), app_config.dart (dart-define)
│   ├── core/formatting/           thai_date, api_date, thai_number, money
│   ├── core/pagination/           per_page (PerPage, PageQuery), page_result
│   ├── core/network/              api_client (dio + dedupe + retry + auth), api_error (sealed)
│   ├── core/auth/                 session (CurrentUser, SessionNotifier), token_store
│   ├── core/data/                 app_database (drift, ตาราง {prefix}user_preferences)
│   ├── core/preferences/          preference_store (local + remote), user_preferences
│   ├── core/diagnostics/          query_monitor, request_monitor
│   ├── core/links/ core/logging/  external_links, app_log
│   ├── navigation/                nav_config, nav_state, user_menu_config, tab_selection, app_router
│   ├── ui/theme/                  app_tokens.g.dart, app_theme.dart
│   ├── ui/icons/app_icons.dart    ← ไฟล์เดียวที่ import ไอคอน Lucide
│   ├── ui/kit/                    ring_focus, app_text_field, app_button, app_table, app_pagination,
│   │                              app_tabs, app_panel (+AppBadge), app_hint, copy_field, secret_field
│   ├── ui/shell/                  app_shell, app_sidebar, user_menu, app_gutter (AppPage)
│   └── l10n/                      app_th.arb (template), app_en.arb
├── test/
│   ├── conventions/               table_prefix_test, architecture_test (สแกนซอร์ส)
│   ├── core/                      thai_date, api_date, money, per_page, api_client, preference_store
│   ├── navigation/  ui/           nav_config, nav_state, ring_focus
│   └── support/                   fake_http_adapter, data_assertions, test_app
├── integration_test/app_flow_test.dart
└── docs/                          ← หัวข้อ 3
```

## 3. โครงสร้าง `docs/`

```
docs/
├── README.md                     สารบัญเอกสาร
├── requirements/_TEMPLATE.md     ความต้องการ 1 ไฟล์/ฟีเจอร์ (REQ-001-*.md)
├── plans/_TEMPLATE.md            ผลวิเคราะห์ของเดิม + แผนทีละขั้น (YYYY-MM-DD-*.md)
├── mockups/
│   ├── _shared/template.html     ต้นแบบ app shell + หน้ารายการ (ตาราง/การ์ดมือถือ/แบ่งหน้า + สถานะต่าง ๆ)
│   ├── _shared/settings.html     ต้นแบบหน้าตั้งค่า (แถบ + panel + hint + secret + validation)
│   ├── _shared/tokens.css        สร้างจาก design/tokens.json (ห้ามแก้เอง)
│   ├── _shared/ui-kit.css, mockup.js
│   └── _TEMPLATE/README.md       README ของ mockup แต่ละฟีเจอร์ (ขนาดจอ, สถานะ, ผู้อนุมัติ)
├── design/
│   ├── architecture.md           stack, ชั้นของโค้ด, ฟีเจอร์, การเชื่อมต่อ
│   ├── database/                 erd.md (Mermaid), data-dictionary.md (ฐานข้อมูลในเครื่อง)
│   ├── api/api-v1.md             endpoint ที่แอปเรียกใช้
│   └── ui/design-system.md       token, widget, ทำ/ห้ามทำ
├── decisions/                    _TEMPLATE.md, ADR-0001 (material_ui), ADR-0002 (ค่าตั้งต่อผู้ใช้)
├── security/                     threat-model.md, owasp-checklist.md (Mobile Top 10 + MASVS)
├── ops/                          environments.md (flavor), release.md (signing/store), runbook.md, monitoring.md
├── qa/                           test-plan.md, verification-log/_TEMPLATE.md
├── credentials/                  ⚠ เฉพาะบนเครื่อง ไม่ขึ้น git (README + .gitignore ของตัวเอง)
└── changelog.md
```

## 4. ไฟล์กฎของแต่ละเครื่องมือ

| เครื่องมือ | อ่านอะไร | หมายเหตุ |
|---|---|---|
| **Codex** | `AGENTS.md` | AGENTS.md สั่งให้เปิด `.ai/rules/<หัวข้อ>.md` ก่อนทำงานในส่วนนั้น |
| **Cursor** | `AGENTS.md` + `.cursor/rules/*.mdc` | โหลดตาม `globs` ของไฟล์ที่กำลังแก้ |
| **Claude Code** | `CLAUDE.md` (import `@AGENTS.md`) + `.claude/rules/*.md` | โหลดตาม `paths` |
| **Antigravity** | `AGENTS.md` + `.agents/rules/*.md` | `trigger: model_decision` — agent เปิดอ่านเมื่อตรงกับ description |

**การแก้กฎ:** แก้ที่ `AGENTS.md` หรือ `.ai/rules/*.md` เท่านั้น แล้วรัน

```bash
dart run scripts/sync_ai_rules.dart          # สร้าง/อัปเดตไฟล์ของ Cursor, Claude, Antigravity
dart run scripts/sync_ai_rules.dart --check  # ใช้ใน CI — fail ถ้าไฟล์ที่สร้างไม่ตรงกับต้นฉบับ
```

## 5. วิธีติดตั้งในโปรเจกต์ใหม่

```bash
flutter --version                       # ต้อง 3.47 ขึ้นไป (Dart 3.13+)
flutter create --org com.example --platforms android,ios my_app
cd my_app
cp -rn /path/to/flutter-ai-rules-kit/. .            # -n = ไม่ทับไฟล์เดิมของ flutter create
cp -f /path/to/flutter-ai-rules-kit/analysis_options.yaml .   # ไฟล์นี้ต้องทับของเดิม
cat .gitignore.kit >> .gitignore && rm .gitignore.kit
git init && git check-ignore -q docs/credentials/probe.txt && echo "credentials ignored OK"
```
> ถ้าโปรเจกต์มี `.claude/settings.json`, `.cursorignore` หรือ `.aiexclude` อยู่แล้ว (`cp -n` จะไม่ทับ) ให้รวมบรรทัดของ kit เข้าไปเอง

1. **แทนค่า placeholder** — `{{PROJECT_NAME}}`, `{{PACKAGE_NAME}}` (= `name:` ใน `pubspec.yaml`), `{{TABLE_PREFIX}}` (เช่น `crm_`),
   `{{TARGETS}}`, `{{BACKEND}}`, `{{APP_ID}}` ทั้งใน `AGENTS.md`, `lib/`, `test/`, `docs/`, `lib/l10n/*.arb`
   ```bash
   grep -rl '{{PACKAGE_NAME}}' lib test | xargs sed -i 's/{{PACKAGE_NAME}}/my_app/g'
   grep -rl '{{TABLE_PREFIX}}' lib docs | xargs sed -i 's/{{TABLE_PREFIX}}/crm_/g'
   ```
2. **แพ็กเกจ** (ให้ pub เลือกเวอร์ชันล่าสุดที่เข้ากันได้ — รายการที่ตรวจแล้วอยู่ใน `HANDOFF.md`)
   ```bash
   flutter pub add material_ui flutter_riverpod go_router drift drift_flutter dio \
     flutter_secure_storage intl url_launcher lucide_icons_flutter meta
   flutter pub add --dev build_runner drift_dev mocktail
   flutter pub add 'dev:integration_test:{"sdk":"flutter"}'
   ```
   แล้วรวมส่วน `environment`, `flutter: generate: true` และ `fonts:` จาก `pubspec.kit.yaml` เข้า `pubspec.yaml`
3. **ฟอนต์** — ดาวน์โหลด IBM Plex Sans Thai (ใบอนุญาต OFL, จาก GitHub ของ IBM/plex) ใส่ `assets/fonts/` เฉพาะ Regular, Medium, SemiBold
4. **main.dart** — แทนเนื้อหาด้วย
   ```dart
   import 'package:my_app/bootstrap.dart';
   void main() => bootstrap();
   ```
5. **สร้างโค้ดอัตโนมัติ**
   ```bash
   dart run scripts/sync_mockup_tokens.dart     # app_tokens.g.dart + tokens.css
   dart run build_runner build --delete-conflicting-outputs   # drift
   flutter gen-l10n
   dart run scripts/sync_ai_rules.dart
   dart run drift_dev make-migrations           # snapshot schema v1 + เทสต์ migration
   ```
6. **env** — `cp env/dev.json.example env/dev.json` แก้ `API_BASE_URL` แล้ว `flutter run --dart-define-from-file=env/dev.json`
7. **มี backend?** — ใน `bootstrap()` ส่ง override ให้ `preferenceStoreProvider` ใช้ `RemotePreferenceStore` (ดู `preference_store.dart`)
   และให้ backend มี `GET/PATCH me/preferences` ตาม `docs/design/api/api-v1.md`
8. **ตรวจ** — รันชุดคำสั่ง `AGENTS.md` §3 ให้ผ่านทั้งหมด (ครั้งแรกอาจต้อง `dart fix --apply` เพื่อเรียงลำดับ import หลังแทนชื่อแพ็กเกจ)
9. **CI** — ใส่ `flutter pub get --enforce-lockfile`, §3 ทั้งหมด, `sync_ai_rules.dart --check`, `sync_mockup_tokens.dart --check`, `osv-scanner scan source -L pubspec.lock`

## 6. ตัวอย่างการใช้งาน

```dart
// ตาราง drift — prefix เสมอ (ข้อความตรง ๆ)
class Orders extends Table {
  @override
  String get tableName => 'crm_orders';
  IntColumn get id => integer().autoIncrement()();
  TextColumn get publicId => text()();
  IntColumn get totalSatang => integer()();          // เงินเป็นสตางค์
}

// Repository — แบ่งหน้าตามกฎ (20/40/50/100)
Future<PageResult<Order>> list(PageQuery query) async {
  final body = await _client.get('orders', query: query.toQueryParameters());
  return PageResult.fromJson(body, (json) => OrderDto.fromJson(json).toModel());
}
```

```dart
Text(order.createdAt.toThaiDate());                  // 29 ก.ย. 2569
Text(ThaiDate.shortDateTime(order.approvedAt));      // 29 ก.ย. 2569 14:30 น.  (null → —)
Text(ThaiNumber.money(order.totalSatang));           // ฿1,250.00

AppTextField(label: 'อีเมล', isRequired: true, errorText: error?.first('email'));
AppPagination(page: result, onPageChanged: goToPage, onPerPageChanged: changeSize);
AppPanel(panelKey: 'settings.integrations.line', title: 'LINE Messaging API',
         badge: AppBadge('เชื่อมต่อแล้ว', tone: AppBadgeTone.success), child: …);
```

## 7. ค่าที่ kit เลือกให้ (ปรับได้)

- **Flutter 3.47+ กับ `material_ui`** — Material แยกออกจาก SDK ตั้งแต่ 3.47 และไลบรารีเดิมกำลังจะถูก deprecated จึงเริ่มด้วยแพ็กเกจใหม่ (ADR-0001)
- State: **Riverpod 3** แบบไม่ใช้ codegen (ลดขั้นตอน build), Routing: **go_router** (แพ็กเกจของทีม Flutter)
- ฐานข้อมูลในเครื่อง: **drift** (SQLite, รองรับ FK, index, migration test, `QueryInterceptor`) — เก็บวันที่เป็นข้อความ ISO 8601 UTC
- HTTP: **dio** (interceptor สำหรับ auth/retry/monitor, `CancelToken`) ห่อด้วย `ApiClient`
- Token: **flutter_secure_storage** (Keychain/Keystore) — ไม่มี refresh token เป็นค่าเริ่มต้น (401 = ออกจากระบบ); ถ้า backend มี refresh token ให้ทำ ADR
- ไอคอน: **Lucide** (`lucide_icons_flutter`) ให้ตรงกับ Laravel kit, import ที่ `AppIcons` ไฟล์เดียว
- ฟอนต์: **IBM Plex Sans Thai** ฝังในแอป (ไม่ใช้ `google_fonts` ที่ดาวน์โหลดตอนรัน)
- สีแบรนด์เริ่มต้น: teal เข้ม `#1f6f67` (เหมือน Laravel kit) — เปลี่ยนใน `design/tokens.json` ที่เดียว
- เวลาแสดงผลเป็น **Asia/Bangkok เสมอ** (+7 คงที่ ไม่มี DST) ไม่ขึ้นกับเขตเวลาเครื่อง จึงไม่ต้องใช้แพ็กเกจ timezone
- เงินเป็น **`int` สตางค์** ใน Dart และในฐานข้อมูล (SQLite ไม่มี DECIMAL) รับส่งกับ API เป็นสตริงทศนิยม
- ค่าตั้งต่อผู้ใช้: มี backend → เก็บที่เซิร์ฟเวอร์, ไม่มี → ตาราง `{prefix}user_preferences` ในเครื่อง; **ไม่ลบตอน logout** เพื่อคืนสถานะเมื่อ login ใหม่ (ADR-0002)
- จอเล็กกว่า 1024px ใช้ drawer และไม่จำว่าเปิดค้าง แต่ยังจำกลุ่มที่ขยาย; มือถือใช้ drawer ตามกฎกลาง (ถ้าอยากใช้ bottom navigation ให้ทำ ADR)
- หน้าตั้งค่า: แถบไม่จำต่อผู้ใช้ (ใช้ `?tab=` ใน route เพื่อ deep link ได้) ส่วน panel จำต่อผู้ใช้
- touch target ขั้นต่ำ **48 dp** (แนวทาง Material/มือถือ) แทน 40 px ของเว็บ
- Mockup ยังเป็น HTML แบบเดียวกับ Laravel kit (เปิดในเบราว์เซอร์ได้ทันที ตรวจ 3 ขนาดจอ) ใช้ JavaScript ธรรมดา ไม่ใช้ Alpine
