# Laravel AI Rules Kit

ชุดกฎและไฟล์ตั้งต้นสำหรับพัฒนาระบบ Laravel + MariaDB + Blade/Alpine ด้วย AI
(Cursor, Claude Code, Google Antigravity, OpenAI Codex) ให้ทุกเครื่องมือทำงานตามมาตรฐานเดียวกัน
นำไปใช้ซ้ำได้ทุกโปรเจกต์

> ไฟล์กฎสำหรับ AI เขียนเป็นภาษาอังกฤษ เพราะ AI ทำตามได้แม่นกว่า และตัวอักษรไทยกินพื้นที่ 3 ไบต์ต่อตัว
> (Antigravity จำกัด 12,000 ตัวอักษรต่อไฟล์) ส่วนเอกสารสำหรับคน (README นี้และ `docs/`) เขียนเป็นภาษาไทย
> และกฎกำหนดให้ AI ตอบผู้ใช้เป็นภาษาไทย

---

## 1. สรุปกฎทั้งหมด (จาก requirement เดิม → อยู่ที่ไฟล์ไหน)

| # | Requirement | กฎที่ใช้จริง | ไฟล์ |
|---|---|---|---|
| 1 | เก็บเอกสารออกแบบและ mockup | `docs/` แยกโฟลเดอร์ย่อย (หัวข้อ 3) + template ทุกประเภท | `docs/`, `90-docs` |
| 2 | Laravel + MariaDB | Laravel 13.x, PHP 8.3+, MariaDB 11.4 LTS+, `DB_CONNECTION=mariadb`, InnoDB, utf8mb4 | `AGENTS.md` §0, `20-database` |
| 3 | ไฟล์กฎสำหรับ Cursor / Claude / Antigravity / Codex | แหล่งเดียว `.ai/rules/` → สคริปต์สร้างไฟล์ให้แต่ละเครื่องมือ | หัวข้อ 4 |
| 4 | วันที่แบบไทย `29 ก.ย. 2569` | เก็บ ค.ศ. ใน DB, แสดงผ่าน `ThaiDate` เท่านั้น (+543), มี `@thaidate()` และ `->toThaiDate()` | `70-localization`, `app/Support/ThaiDate.php` |
| 5 | โค้ดสะอาด ไม่ซ้ำ ใช้ซ้ำได้ | ค้นหาของเดิมก่อนเขียน, ใช้ซ้ำครั้งที่ 2 ต้องแยกเป็น Action/Query/Component, controller บาง, strict types | `10-architecture` |
| 6 | DB ระดับมืออาชีพ | 3NF, FK จริงทุกความสัมพันธ์, index ตาม query, ห้าม N+1 / query ซ้ำ / query ช้า, EXPLAIN ทุก list, DECIMAL สำหรับเงิน, ไม่ใช้ ENUM | `20-database` |
| 7 | มาตรฐาน OWASP | OWASP Top 10:2025 ครบ A01–A10 แปลงเป็นกฎ Laravel ที่ตรวจได้ + checklist | `30-security`, `docs/security/` |
| 8 | Verify ทุกครั้งหลังเขียน | ชุดคำสั่งบังคับ (pint, phpstan, test, migrate:fresh, build, audit) + รายงาน verification | `AGENTS.md` §3, `80-testing` |
| 9 | วิเคราะห์/วางแผนก่อนทำ ดูความซ้ำซ้อน | Workflow 6 ขั้น: เข้าใจ → วิเคราะห์ของเดิม → แผนทีละ step → mockup → ลงมือทีละขั้น → เอกสาร | `AGENTS.md` §2, `docs/plans/_TEMPLATE.md` |
| 10 | API เร็วและปลอดภัย | `/api/v1`, Sanctum, Form Request + API Resource, rate limit, p95 < 300 ms, cache, queue | `40-api` |
| 11 | UX/UI ใหม่ สะอาด ไม่ดูเป็น AI | โทนเรียบ 1 สีแบรนด์, token กลาง, รายการ "ห้ามใช้" ที่ทำให้ดูเป็น AI (gradient ม่วง, glass, emoji, การ์ด KPI สำเร็จรูป ฯลฯ) | `50-ui-ux`, `docs/design/ui/` |
| 12 | รองรับทุกอุปกรณ์ ตารางดูได้ทุกจอ | คอลัมน์มี priority (primary/secondary/tertiary), จอ < 640px เปลี่ยนเป็น lite card list + drawer รายละเอียด | `50-ui-ux`, `<x-ui.table>` |
| 13 | เว็บเร็วทั้งหน้าบ้านหลังบ้าน | งบประมาณชัดเจน: TTFB < 200 ms, ≤ 15 query/หน้า, LCP < 2.5 s, JS < 100 KB | `60-performance` |
| 14 | Mockup ก่อนลงโค้ด | ห้ามเขียน Blade จนกว่า mockup จะอนุมัติ ต้องมี 3 ขนาดจอ + state ว่าง/โหลด/error | `AGENTS.md` กฎข้อ 2, `docs/mockups/` |
| 15 | Prefix ทุกตาราง | `{prefix}{ชื่อตาราง}` เช่น `crm_orders`, ตาราง Laravel คงชื่อเดิม, มี test บังคับ | `20-database`, `TablePrefixTest` |
| 16 | Alpine + Blade | Blade components + `Alpine.data()` แยกไฟล์, ไม่ใช้ jQuery | `50-ui-ux` |
| 17 | ไม่แตะ Laravel core | ห้ามแก้ `vendor/`, ขยายผ่าน provider/macro/middleware, config โปรเจกต์อยู่ `config/project.php` | `10-architecture` |
| 18 | Focus มีแค่ ring หรือ border อย่างเดียว | เลือก **ring อย่างเดียว** — สี border ไม่เปลี่ยนตอน focus (`.form-control`) | `50-ui-ux`, `ui-kit.css` |
| 19 | Pagination 20 / 40 / 50 / 100 | `PerPage` whitelist (ค่าอื่นกลับเป็น 20), `paginateFromRequest()`, `<x-ui.pagination>` ภาษาไทย | `app/Support/PerPage.php` |
| 20 | สรุปโฟลเดอร์ที่ใช้ | หัวข้อ 2 และ 3 | — |
| 21 | Sidebar: เมนูหลักคลิกขยายเมนูย่อย, ค่าเริ่มต้นปิดทั้งหมด | กำหนดเมนูที่ `config/navigation.php` ที่เดียว, กลุ่มปิดหมด ยกเว้นกลุ่มของหน้าปัจจุบัน | `55-layout` → Sidebar navigation |
| 22 | จำสถานะเมนูเฉพาะแต่ละคน login ใหม่ยังเหมือนเดิม | เก็บใน DB ตาราง `{prefix}user_preferences` ต่อผู้ใช้ (ไม่ใช้ localStorage) โหลด 1 query/request, render ฝั่ง server ไม่กระพริบ | `Navigation`, `UserPreferences`, `SidebarPreferenceTest` |
| 23 | Sidebar ไม่มี scrollbar แต่เลื่อนได้ | utility `scrollbar-none` + `overflow-y-auto` (ล้อเมาส์/ทัช/คีย์บอร์ดยังใช้ได้) | `ui-kit.css` |
| 24 | มีปุ่ม hamburger เปิด/ปิดเมนู / ย่อแล้วต้องเห็นไอคอน | จอ ≥ 1024px สลับเต็ม ↔ **แถบไอคอน** (ไม่ซ่อนหมด, จำต่อผู้ใช้): tooltip ชื่อเมนู, คลิกไอคอนกลุ่มเปิด flyout รายการย่อย · จอเล็กเป็น drawer + overlay ปิดด้วย Esc | `components/layouts/app.blade.php` |
| 25 | หน้าย่อย (เช่น ตั้งค่า) แบ่ง section เป็นแถบ | `<x-ui.tabs>` เลือกด้วย `?tab=` (whitelist), โหลดเฉพาะแถบที่เปิด, จอเล็กเลื่อนแถบได้ไม่มี scrollbar | `50-ui-ux` → Settings & multi-section pages |
| 26 | section ย่อยไม่ใช้แถบ แต่เป็นการ์ดย่อ/ขยายได้ ค่าเริ่มต้นย่อ จำสถานะล่าสุด | `<x-ui.panel>` จำต่อผู้ใช้ในตาราง `user_preferences` (key `panels`), มี error แล้วเปิดเอง, badge สถานะเห็นแม้ย่อ | `PanelState`, `PanelPreferenceTest` |
| 27 | Hint ทุกส่วนงาน + ลิงก์ไปเอา API key | `<x-ui.hint>`: ทำไม → ลิงก์ทางการ (`config/external_links.php` เช่น Google Cloud Console, LINE Developers) → ขั้นตอน → ค่าที่ต้องคัดลอกกลับ (`<x-ui.copy-field>`) | `50-ui-ux`, `hint.blade.php` |
| 28 | `docs/credentials/` เก็บ credential แต่ไม่ขึ้น git | `.gitignore` ในโฟลเดอร์ (`*`) + บรรทัดใน root `.gitignore` (`.gitignore.kit`) กัน 2 ชั้น, AI ห้ามอ่าน/คัดลอก (`.cursorignore`, `.aiexclude`, `.claude/settings.json`), มีคำสั่งตรวจก่อน commit | `90-docs`, `docs/credentials/README.md` |
| 29 | เนื้อหาหลักต้องไม่แคบ ชิดขวาตรงกับ header | `<main>` ไม่มี `mx-auto max-w-*`, header + main ใช้ `.page-gutter` เดียวกัน, จำกัดความกว้างเฉพาะช่องกรอก/ข้อความยาว | `55-layout` → App shell width, `UserMenuTest` |
| 30 | เมนูโปรไฟล์ผู้ใช้มุมขวาบน ไม่มีออกจากระบบใน sidebar | `<x-user-menu>` + `config/user_menu.php` (โปรไฟล์, เปลี่ยนรหัสผ่าน, 2FA, ออกจากระบบแบบ POST), รองรับคีย์บอร์ด | `55-layout` → User menu, `dropdown.js` |

## 2. โครงสร้างของ kit

```
.
├── AGENTS.md                      ← กฎหลัก (ทุกเครื่องมืออ่าน) — แก้ส่วน "Project facts" ต่อโปรเจกต์
├── CLAUDE.md                      ← @AGENTS.md + ข้อเฉพาะ Claude Code
├── .gitignore.kit                 ← บรรทัดที่ต้องเพิ่มใน .gitignore ของโปรเจกต์ (docs/credentials)
├── .cursorignore  .aiexclude      ← กัน AI อ่าน docs/credentials และ .env
├── .claude/settings.json          ← deny Read/Edit docs/credentials/** และ .env
├── .ai/rules/                     ← ★ แหล่งกฎรายหัวข้อ (แก้ที่นี่ที่เดียว)
│   ├── 10-architecture.md   20-database.md    30-security.md
│   ├── 40-api.md            50-ui-ux.md       55-layout.md      60-performance.md
│   └── 70-localization.md   80-testing.md     90-docs.md
├── .cursor/rules/*.mdc            ← สร้างอัตโนมัติ (Cursor)
├── .claude/rules/*.md             ← สร้างอัตโนมัติ (Claude Code)
├── .agents/rules/*.md             ← สร้างอัตโนมัติ (Antigravity)
├── scripts/sync-ai-rules.php      ← สคริปต์ sync กฎ (+ --check สำหรับ CI)
├── scripts/sync-mockup-css.php    ← คัดลอก ui-kit.css เข้า mockup (+ --check)
├── config/project.php             ← prefix, page size, query monitor
├── config/navigation.php          ← เมนู sidebar (ที่เดียว)
├── config/user_menu.php           ← รายการเมนูผู้ใช้มุมขวาบน
├── config/external_links.php      ← ลิงก์ทางการสำหรับ hint (Google Cloud, LINE Developers …)
├── database/migrations/…create_user_preferences_table.php
├── routes/preferences.php         ← PATCH /preferences/sidebar
├── app/
│   ├── Providers/ProjectServiceProvider.php   ← strict mode, macro วันที่ไทย, pagination, password policy
│   ├── Support/ThaiDate.php  PerPage.php  QueryMonitor.php
│   ├── Support/Navigation.php  UserPreferences.php   ← สร้างเมนู + จำสถานะต่อผู้ใช้
│   ├── Support/PanelState.php  TabSelection.php      ← panel ย่อ/ขยาย + แถบ
│   ├── View/Components/Ui/Panel.php
│   ├── Models/UserPreference.php
│   ├── Http/Controllers/SidebarPreferenceController.php  Http/Requests/UpdateSidebarPreferenceRequest.php
│   ├── Http/Middleware/SecurityHeaders.php    ← CSP, HSTS, nosniff ฯลฯ
│   └── View/TablePriority.php                 ← class ซ่อน/แสดงคอลัมน์ตามจอ
├── resources/
│   ├── css/ui-kit.css             ← design token + .form-control (ring อย่างเดียว) + .btn
│   ├── js/components/auto-submit.js  sidebar.js  panel.js  copy-value.js  dropdown.js
│   ├── js/lib/patch-json.js
│   └── views/components/
│       ├── layouts/app.blade.php  ← app shell: top bar + hamburger + sidebar
│       ├── sidebar.blade.php
│       ├── user-menu.blade.php    ← avatar + dropdown (โปรไฟล์ … ออกจากระบบ)
│       └── ui/                    ← input, table, th, td, pagination, per-page, icon, tabs, panel, hint, external-link, copy-field
├── tests/
│   ├── Concerns/AssertsQueries.php            ← assertNoDuplicateQueries(), assertQueryCountAtMost()
│   └── Feature/{Conventions,Support,Navigation,Ui}/  ← TablePrefixTest, ThaiDateTest, PerPageTest, SidebarPreferenceTest, NavigationConfigTest, PanelPreferenceTest
└── docs/                          ← หัวข้อ 3
```

## 3. โครงสร้าง `docs/`

```
docs/
├── README.md                     สารบัญเอกสาร
├── requirements/                 ความต้องการ 1 ไฟล์/ฟีเจอร์  (REQ-001-*.md, มี _TEMPLATE.md)
├── plans/                        ผลวิเคราะห์ของเดิม + แผนทีละขั้น (YYYY-MM-DD-*.md, มี _TEMPLATE.md)
├── mockups/
│   ├── _shared/template.html     ต้นแบบ app shell + sidebar + หน้า list (ตาราง responsive + lite list + pagination)
│   ├── _shared/settings.html     ต้นแบบหน้าตั้งค่า (แถบ + panel ย่อ/ขยาย + hint + ลิงก์)
│   └── <feature>/                mockup ของแต่ละฟีเจอร์ + README (ผู้อนุมัติ/วันที่)
├── design/
│   ├── architecture.md           stack, โมดูล, layer, integration
│   ├── database/                 erd.md (Mermaid), data-dictionary.md
│   ├── api/                      api-v1.md หรือ openapi.yaml
│   └── ui/                       design-system.md (token, component, สิ่งที่ห้ามใช้)
├── decisions/                    ADR — เหตุผลการตัดสินใจทางเทคนิค
├── security/                     threat-model.md, owasp-checklist.md
├── ops/                          environments, deployment, runbook, backup-restore, monitoring
├── qa/                           test-plan.md, verification-log/
├── credentials/                  ⚠ เฉพาะบนเครื่อง ไม่ขึ้น git — API key / secret / service account (มี README + .gitignore ของตัวเอง)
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
php scripts/sync-ai-rules.php          # สร้าง/อัปเดตไฟล์ของ Cursor, Claude, Antigravity
php scripts/sync-ai-rules.php --check  # ใช้ใน CI — fail ถ้าไฟล์ที่สร้างไม่ตรงกับต้นฉบับ
```

## 5. วิธีติดตั้งในโปรเจกต์ใหม่

Rules ของโปรเจกต์นี้อยู่ที่ root แล้ว (`AGENTS.md`, `.ai/rules/`, `.gitignore.kit`) — ไม่ต้องคัดลอกโฟลเดอร์ `laravel-ai-rules-kit` ซ้ำ

```bash
laravel new my-project        # หรือ composer create-project laravel/laravel my-project
cd my-project
# คัดลอกเฉพาะไฟล์กฎจากโปรเจกต์ต้นแบบ (AGENTS.md, .ai/, scripts/sync-ai-rules.php, docs/ skeleton ฯลฯ)
# แล้วรวมกฎ credentials เข้า .gitignore:
cat .gitignore.kit >> .gitignore && rm .gitignore.kit
git check-ignore -q docs/credentials/probe.txt && echo "credentials ignored OK"
```
> ถ้าโปรเจกต์มี `.claude/settings.json`, `.cursorignore` หรือ `.aiexclude` อยู่แล้ว ให้รวมบรรทัด deny ของ credentials เข้าไปเอง

1. **ตั้งค่าโปรเจกต์** — แทนที่ `{{PROJECT_NAME}}` และ `{{TABLE_PREFIX}}` ใน `AGENTS.md`, `docs/` แล้วเพิ่มใน `.env`
   ```dotenv
   APP_LOCALE=th
   APP_FALLBACK_LOCALE=en
   APP_TIMEZONE=Asia/Bangkok
   APP_TABLE_PREFIX=crm_
   DB_CONNECTION=mariadb
   ```
2. **ลงทะเบียน provider** — เพิ่ม `App\Providers\ProjectServiceProvider::class` ใน `bootstrap/providers.php`
3. **Security headers** — ใน `bootstrap/app.php`
   ```php
   ->withMiddleware(function (Middleware $middleware): void {
       $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);
   })
   ```
4. **CSS** — ใน `resources/css/app.css` ต่อจาก `@import "tailwindcss";` เพิ่ม `@import "./ui-kit.css";`
5. **Alpine** — `npm i @alpinejs/csp` แล้วใน `resources/js/app.js`
   ```js
   import Alpine from '@alpinejs/csp'
   import autoSubmit from './components/auto-submit'
   import sidebar from './components/sidebar'
   import panel from './components/panel'
   import copyValue from './components/copy-value'
   import dropdown from './components/dropdown'
   Alpine.data('autoSubmit', autoSubmit)
   Alpine.data('sidebar', sidebar)
   Alpine.data('panel', panel)
   Alpine.data('copyValue', copyValue)
   Alpine.data('dropdown', dropdown)
   window.Alpine = Alpine
   Alpine.start()
   ```
6. **Sidebar** — เพิ่ม `require __DIR__.'/preferences.php';` ใน `routes/web.php`, แก้เมนูใน `config/navigation.php`,
   ติดตั้งไอคอน `composer require mallardduck/blade-lucide-icons`, แล้ว `php artisan migrate`
   (อย่าลืมแทน `{{TABLE_PREFIX}}` ใน migration และ `app/Models/UserPreference.php`) — หน้าที่ login แล้วใช้ `<x-layouts.app>`
7. **ฟอนต์** — self-host `IBM Plex Sans Thai` (เช่น `npm i @fontsource/ibm-plex-sans-thai`)
8. **เครื่องมือตรวจสอบ** — `composer require --dev larastan/larastan barryvdh/laravel-debugbar` แล้วสร้าง `phpstan.neon` (level 6)
9. **ทดสอบบน MariaDB** — ตั้ง `DB_DATABASE=<ชื่อ>_testing` ใน `phpunit.xml` แล้วรัน `php artisan test`
10. **Sync กฎ** — `php scripts/sync-ai-rules.php` และ `php scripts/sync-mockup-css.php` ใส่ `--check` ทั้งคู่ใน CI

## 6. ตัวอย่างการใช้งาน

```php
// Model — ระบุตารางพร้อม prefix เสมอ
protected $table = 'crm_orders';

// Controller — pagination ตามกฎ (20/40/50/100)
$orders = Order::query()
    ->select(['id', 'public_id', 'customer_id', 'status', 'total_amount', 'created_at'])
    ->with('customer:id,name')
    ->latest()
    ->paginateFromRequest();
```

```blade
<x-ui.input name="email" label="อีเมล" type="email" required />

<td>@thaidate($order->created_at)</td>          {{-- 29 ก.ย. 2569 --}}
<td>{{ $order->approved_at?->toThaiDateTime() }}</td>   {{-- 29 ก.ย. 2569 14:30 น. --}}

<x-ui.pagination :paginator="$orders" />
```

## 7. ค่าที่ kit เลือกให้ (ปรับได้)

- Focus: เลือก **ring** (ไม่เปลี่ยน border) เพราะไม่ทำให้ layout ขยับ และเห็นชัดกว่า
- สีแบรนด์เริ่มต้น: teal เข้ม `#1f6f67` — เปลี่ยนใน `ui-kit.css` ที่เดียว
- Timezone ของแอป `Asia/Bangkok` (ไทยไม่มี daylight saving) — API ส่ง ISO 8601 พร้อม `+07:00`
- ID สาธารณะใช้ ULID (`public_id`) ไม่เปิดเผย auto-increment ID ใน URL
- Tailwind CSS v4 (Laravel skeleton มาให้แล้ว) — requirement ไม่ได้ระบุ CSS framework
- Sidebar: กลุ่มที่มีหน้าปัจจุบันเปิดให้อัตโนมัติ (เพื่อให้เห็นเมนูที่กำลังใช้) กลุ่มอื่นปิดตามค่าเริ่มต้น/ตามที่ผู้ใช้เคยเลือก
- จอเล็กกว่า 1024px ไม่จำสถานะเปิด drawer (เปิดเมื่อกดเท่านั้น) แต่ยังจำกลุ่มที่ขยาย
- ไอคอนในเมนูใช้ SVG (Lucide) แทน emoji ตามกฎ "ไม่ดูเป็น AI"
- หน้าตั้งค่า: แถบไม่ได้จำต่อผู้ใช้ (ใช้ URL `?tab=` แทน เพื่อให้แชร์ลิงก์ได้) ส่วน panel จำต่อผู้ใช้
- ค่า secret (API key, channel secret) ไม่แสดงซ้ำ แสดงเป็น "ตั้งค่าแล้ว" และเว้นว่าง = ไม่เปลี่ยน
